<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OfflineCardPolicyService
{
    private const SENSITIVE_KEYS = [
        'pan',
        'card_number',
        'cardnumber',
        'pin',
        'cvv',
        'cvc',
        'track1',
        'track2',
        'track_data',
    ];

    public function getQueueAndPolicy(int $businessId, int $branchId): array
    {
        $profile = DB::table('card_provider_profiles')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->first();

        $capability = $profile?->offline_capability ?? 'DISABLED';

        $records = DB::table('deferred_card_records')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $audits = DB::table('offline_card_policy_audits')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'policy' => [
                'offline_capability' => $capability,
                'permitted' => $capability === 'PROVIDER_MANAGED_ONLY',
                'pci_notice' => 'Zero raw PAN/PIN/CVV/track storage enforced.',
            ],
            'records' => $records,
            'audits' => $audits,
        ];
    }

    public function defer(
        int $businessId,
        int $branchId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $this->assertNoSensitiveKeys($payload);

        $profile = DB::table('card_provider_profiles')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->first();

        $capability = $profile?->offline_capability ?? 'DISABLED';
        if ($capability !== 'PROVIDER_MANAGED_ONLY') {
            DB::table('offline_card_policy_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'deferred_card_record_id' => null,
                'event_type' => 'OFFLINE_CARD_DENIED',
                'from_status' => null,
                'to_status' => 'DENIED',
                'from_version' => null,
                'to_version' => null,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['offline_capability' => $capability]),
                'created_at' => now(),
            ]);

            throw new HttpResponseException(response()->json([
                'code' => 'OFFLINE_CARD_DENIED',
                'message' => "Offline card capture is denied when capability is '{$capability}'.",
            ], 422));
        }

        $reconciliationKey = (string) ($payload['reconciliation_key'] ?? ('def-' . Str::ulid()));
        $deferredUlid = (string) ($payload['deferred_ulid'] ?? Str::ulid());
        $providerRef = (string) ($payload['provider_ref_masked'] ?? ('sb_def_' . substr(md5($reconciliationKey), 0, 6)));
        $amountPence = (int) ($payload['amount_pence'] ?? 0);

        if ($amountPence <= 0) {
            throw new HttpResponseException(response()->json([
                'message' => 'Amount in pence must be greater than zero.',
            ], 422));
        }

        return DB::transaction(function () use (
            $businessId,
            $branchId,
            $reconciliationKey,
            $deferredUlid,
            $providerRef,
            $amountPence,
            $payload,
            $actorId,
            $deviceId
        ) {
            $existing = DB::table('deferred_card_records')
                ->where('branch_id', $branchId)
                ->where('reconciliation_key', $reconciliationKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [
                    'idempotent_replay' => true,
                    'record' => $existing,
                ];
            }

            $id = DB::table('deferred_card_records')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'order_id' => $payload['order_id'] ?? null,
                'payment_attempt_id' => $payload['payment_attempt_id'] ?? null,
                'deferred_ulid' => $deferredUlid,
                'reconciliation_key' => $reconciliationKey,
                'provider_ref_masked' => $providerRef,
                'amount_pence' => $amountPence,
                'status' => 'PENDING_DEFERRED_SETTLEMENT',
                'version' => 1,
                'recovery_reason' => null,
                'resolved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('offline_card_policy_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'deferred_card_record_id' => $id,
                'event_type' => 'DEFERRED_CREATED',
                'from_status' => null,
                'to_status' => 'PENDING_DEFERRED_SETTLEMENT',
                'from_version' => 0,
                'to_version' => 1,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode([
                    'provider_ref_masked' => $providerRef,
                    'amount_pence' => $amountPence,
                ]),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'record' => DB::table('deferred_card_records')->where('id', $id)->first(),
            ];
        });
    }

    public function resolve(
        int $businessId,
        int $branchId,
        string $recordIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $this->assertNoSensitiveKeys($payload);

        $action = strtoupper(trim((string) ($payload['action'] ?? 'SETTLE')));
        $targetStatus = match ($action) {
            'SETTLE', 'SETTLED' => 'SETTLED_DEFERRED_DEV',
            'DECLINE', 'DECLINED' => 'DECLINED_POST_DEFER',
            'MANUAL_RECOVERY' => 'MANUAL_RECOVERY_REQUIRED',
            default => throw new HttpResponseException(response()->json([
                'message' => "Unsupported resolve action '{$action}'.",
            ], 422)),
        };

        $reason = trim((string) ($payload['recovery_reason'] ?? ''));
        if ($targetStatus === 'MANUAL_RECOVERY_REQUIRED' && $reason === '') {
            throw new HttpResponseException(response()->json([
                'message' => 'A recovery_reason is required for MANUAL_RECOVERY.',
            ], 422));
        }

        return DB::transaction(function () use ($businessId, $branchId, $recordIdentifier, $targetStatus, $reason, $payload, $actorId, $deviceId) {
            $query = DB::table('deferred_card_records');
            if (is_numeric($recordIdentifier)) {
                $query->where('id', (int) $recordIdentifier);
            } else {
                $query->where('deferred_ulid', $recordIdentifier);
            }

            $record = $query->lockForUpdate()->first();
            if (! $record) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Deferred card record not found.',
                ], 404));
            }

            if ((int) $record->business_id !== $businessId || (int) $record->branch_id !== $branchId) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Cross-branch deferred card access denied.',
                ], 403));
            }

            if ((string) $record->status === $targetStatus) {
                return [
                    'idempotent_replay' => true,
                    'added_credit_pence' => 0,
                    'record' => $record,
                ];
            }

            if (isset($payload['version']) && (int) $payload['version'] !== (int) $record->version) {
                throw new HttpResponseException(response()->json([
                    'code' => 'VERSION_CONFLICT',
                    'message' => 'Stale deferred card record version.',
                ], 409));
            }

            $fromStatus = (string) $record->status;
            $fromVersion = (int) $record->version;
            $toVersion = $fromVersion + 1;

            DB::table('deferred_card_records')
                ->where('id', $record->id)
                ->update([
                    'status' => $targetStatus,
                    'version' => $toVersion,
                    'recovery_reason' => $reason !== '' ? $reason : $record->recovery_reason,
                    'resolved_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('offline_card_policy_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'deferred_card_record_id' => $record->id,
                'event_type' => 'DEFERRED_RESOLVED',
                'from_status' => $fromStatus,
                'to_status' => $targetStatus,
                'from_version' => $fromVersion,
                'to_version' => $toVersion,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode([
                    'provider_ref_masked' => $record->provider_ref_masked,
                    'recovery_reason' => $reason !== '' ? $reason : null,
                ]),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'added_credit_pence' => $targetStatus === 'SETTLED_DEFERRED_DEV' ? (int) $record->amount_pence : 0,
                'record' => DB::table('deferred_card_records')->where('id', $record->id)->first(),
            ];
        });
    }

    private function assertNoSensitiveKeys(array $payload): void
    {
        foreach ($payload as $key => $value) {
            $normalized = strtolower((string) $key);
            if (in_array($normalized, self::SENSITIVE_KEYS, true)) {
                throw new HttpResponseException(response()->json([
                    'code' => 'PCI_SENSITIVE_REJECTED',
                    'message' => "Sensitive card field '{$key}' (PAN/PIN/CVV/track) is strictly prohibited.",
                ], 422));
            }
            if (is_array($value)) {
                $this->assertNoSensitiveKeys($value);
            }
        }
    }
}
