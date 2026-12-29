<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KitchenWaitTimeCalibrationService
{
    public function summary(int $businessId, int $branchId): array
    {
        $observations = DB::table('kitchen_wait_time_observations')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $sampleCount = $observations->count();
        $hitCount = $observations->where('within_range', true)->count();
        $outlierCount = $observations->where('is_outlier', true)->count();
        $mae = $sampleCount > 0 ? (int) round($observations->avg(fn ($o) => abs((int) $o->midpoint_error_seconds))) : 0;
        $signedBias = $sampleCount > 0 ? (int) round($observations->avg(fn ($o) => (int) $o->midpoint_error_seconds)) : 0;
        $hitRate = $sampleCount > 0 ? round(($hitCount / $sampleCount) * 100, 1) : 0.0;

        $proposals = DB::table('kitchen_calibration_proposals')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $audits = DB::table('kitchen_calibration_audits')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'metrics' => [
                'sample_count' => $sampleCount,
                'range_hit_rate' => $hitRate,
                'mae_seconds' => $mae,
                'signed_bias_seconds' => $signedBias,
                'outlier_count' => $outlierCount,
                'calibration_status' => 'DRAFT_CALIBRATED_DEV',
            ],
            'observations' => $observations,
            'proposals' => $proposals,
            'audits' => $audits,
        ];
    }

    public function recordObservation(int $businessId, int $branchId, array $payload): array
    {
        $acceptedTs = strtotime((string) ($payload['accepted_at'] ?? ''));
        $readyTs = strtotime((string) ($payload['ready_at'] ?? ''));

        if (! $acceptedTs || ! $readyTs || $readyTs < $acceptedTs) {
            throw new HttpResponseException(response()->json([
                'code' => 'INVALID_SAMPLE',
                'message' => 'ready_at must be greater than or equal to accepted_at.',
            ], 422));
        }

        $actualSeconds = $readyTs - $acceptedTs;
        $minSeconds = (int) ($payload['min_seconds'] ?? 600);
        $maxSeconds = (int) ($payload['max_seconds'] ?? 960);
        $midpoint = (int) round(($minSeconds + $maxSeconds) / 2);
        $midpointError = $actualSeconds - $midpoint;
        $withinRange = $actualSeconds >= $minSeconds && $actualSeconds <= $maxSeconds;
        $isOutlier = $actualSeconds > (int) round($maxSeconds * 1.5);

        $id = DB::table('kitchen_wait_time_observations')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'order_id' => (int) ($payload['order_id'] ?? 0),
            'estimate_id' => $payload['estimate_id'] ?? null,
            'accepted_at' => date('Y-m-d H:i:s', $acceptedTs),
            'ready_at' => date('Y-m-d H:i:s', $readyTs),
            'actual_seconds' => $actualSeconds,
            'min_seconds' => $minSeconds,
            'max_seconds' => $maxSeconds,
            'midpoint_error_seconds' => $midpointError,
            'within_range' => $withinRange,
            'is_outlier' => $isOutlier,
            'data_origin' => $payload['data_origin'] ?? 'DEV_SYNTHETIC',
            'created_at' => now(),
        ]);

        return [
            'observation' => DB::table('kitchen_wait_time_observations')->where('id', $id)->first(),
        ];
    }

    public function createProposal(int $businessId, int $branchId, array $payload, int $proposerId): array
    {
        $operationUlid = (string) ($payload['operation_ulid'] ?? ('calp-' . Str::ulid()));
        $reasonNote = trim((string) ($payload['reason_note'] ?? ''));

        if ($reasonNote === '') {
            throw new HttpResponseException(response()->json([
                'code' => 'REASON_REQUIRED',
                'message' => 'reason_note is required.',
            ], 422));
        }

        return DB::transaction(function () use ($businessId, $branchId, $operationUlid, $reasonNote, $payload, $proposerId) {
            $existing = DB::table('kitchen_calibration_proposals')
                ->where('branch_id', $branchId)
                ->where('operation_ulid', $operationUlid)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return ['idempotent_replay' => true, 'proposal' => $existing];
            }

            $id = DB::table('kitchen_calibration_proposals')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'kitchen_station_id' => $payload['kitchen_station_id'] ?? null,
                'proposed_params_json' => json_encode($payload['proposed_params_json'] ?? []),
                'reason_note' => $reasonNote,
                'status' => 'PENDING_APPROVAL',
                'proposed_by_id' => $proposerId,
                'approved_by_id' => null,
                'proposal_version' => 1,
                'operation_ulid' => $operationUlid,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('kitchen_calibration_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'proposal_id' => $id,
                'event_type' => 'PROPOSAL_CREATED',
                'actor_id' => $proposerId,
                'approver_id' => null,
                'metadata_json' => json_encode(['reason_note' => $reasonNote]),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'proposal' => DB::table('kitchen_calibration_proposals')->where('id', $id)->first(),
            ];
        });
    }

    public function approveProposal(
        int $businessId,
        int $branchId,
        string $proposalIdentifier,
        array $payload,
        int $approverId
    ): array {
        return DB::transaction(function () use ($branchId, $proposalIdentifier, $payload, $approverId) {
            $query = DB::table('kitchen_calibration_proposals');
            if (is_numeric($proposalIdentifier)) {
                $query->where('id', (int) $proposalIdentifier);
            } else {
                $query->where('ulid', $proposalIdentifier);
            }

            $proposal = $query->lockForUpdate()->first();
            if (! $proposal) {
                throw new HttpResponseException(response()->json(['message' => 'Calibration proposal not found.'], 404));
            }
            if ((int) $proposal->branch_id !== $branchId) {
                throw new HttpResponseException(response()->json(['message' => 'Cross-branch calibration access denied.'], 403));
            }

            if ((int) $proposal->proposed_by_id === $approverId) {
                throw new HttpResponseException(response()->json([
                    'code' => 'SELF_APPROVAL_FORBIDDEN',
                    'message' => 'Proposer cannot self-approve calibration updates.',
                ], 403));
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $proposal->proposal_version) {
                throw new HttpResponseException(response()->json([
                    'code' => 'PROPOSAL_VERSION_CONFLICT',
                    'message' => 'Stale expected_version.',
                    'current_version' => (int) $proposal->proposal_version,
                ], 409));
            }

            $newVersion = (int) $proposal->proposal_version + 1;
            DB::table('kitchen_calibration_proposals')->where('id', $proposal->id)->update([
                'status' => 'APPROVED',
                'approved_by_id' => $approverId,
                'proposal_version' => $newVersion,
                'updated_at' => now(),
            ]);

            DB::table('kitchen_calibration_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'proposal_id' => $proposal->id,
                'event_type' => 'PROPOSAL_APPROVED',
                'actor_id' => $proposal->proposed_by_id,
                'approver_id' => $approverId,
                'metadata_json' => json_encode(['calibration_status' => 'DRAFT_CALIBRATED_DEV']),
                'created_at' => now(),
            ]);

            return [
                'proposal' => DB::table('kitchen_calibration_proposals')->where('id', $proposal->id)->first(),
            ];
        });
    }
}
