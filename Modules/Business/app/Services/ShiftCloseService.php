<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShiftCloseService
{
    public function getZReport(int $businessId, int $branchId, int $shiftId): array
    {
        $shift = DB::table('cash_shifts')->where('id', $shiftId)->first();
        if (! $shift) {
            throw new HttpResponseException(response()->json([
                'message' => 'Cash shift not found.',
            ], 404));
        }

        if ((int) $shift->branch_id !== $branchId) {
            throw new HttpResponseException(response()->json([
                'message' => 'Cross-branch Z report access denied.',
            ], 403));
        }

        $zReport = DB::table('shift_z_reports')
            ->where('branch_id', $branchId)
            ->where('cash_shift_id', $shiftId)
            ->first();

        $audits = DB::table('shift_z_report_audits')
            ->where('cash_shift_id', $shiftId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'shift' => $shift,
            'z_report' => $zReport,
            'audits' => $audits,
        ];
    }

    public function lockZReport(
        int $businessId,
        int $branchId,
        int $shiftId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $closeKey = (string) ($payload['close_key'] ?? ('zclose-' . Str::ulid()));
        $countedCashPence = (int) ($payload['counted_cash_pence'] ?? 0);
        $assignedUserId = $payload['assigned_user_id'] ?? $actorId;
        $approverId = $payload['variance_approved_by_id'] ?? null;
        $reasonCode = trim((string) ($payload['variance_reason_code'] ?? ''));
        $reasonNote = trim((string) ($payload['variance_reason_note'] ?? ''));

        return DB::transaction(function () use (
            $businessId,
            $branchId,
            $shiftId,
            $closeKey,
            $countedCashPence,
            $assignedUserId,
            $approverId,
            $reasonCode,
            $reasonNote,
            $payload,
            $actorId,
            $deviceId
        ) {
            $existing = DB::table('shift_z_reports')
                ->where('branch_id', $branchId)
                ->where('close_key', $closeKey)
                ->lockForUpdate()
                ->first();

            $shift = DB::table('cash_shifts')
                ->where('id', $shiftId)
                ->lockForUpdate()
                ->first();

            if (! $shift) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Cash shift not found.',
                ], 404));
            }

            if ((int) $shift->branch_id !== $branchId) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Cross-branch shift close access denied.',
                ], 403));
            }

            if ($existing) {
                return [
                    'idempotent_replay' => true,
                    'shift' => $shift,
                    'z_report' => $existing,
                ];
            }

            if ((string) $shift->status === 'CLOSED') {
                throw new HttpResponseException(response()->json([
                    'code' => 'SHIFT_ALREADY_CLOSED',
                    'message' => 'Cash shift is already closed and Z report is locked.',
                ], 409));
            }

            if (isset($payload['expected_shift_version']) && (int) $payload['expected_shift_version'] !== (int) $shift->shift_version) {
                throw new HttpResponseException(response()->json([
                    'code' => 'SHIFT_VERSION_CONFLICT',
                    'message' => 'Stale expected_shift_version.',
                    'current_version' => (int) $shift->shift_version,
                ], 409));
            }

            $expectedCashPence = (int) $shift->expected_cash_pence;
            $variancePence = $countedCashPence - $expectedCashPence;

            if ($variancePence !== 0) {
                if (empty($approverId)) {
                    throw new HttpResponseException(response()->json([
                        'code' => 'VARIANCE_APPROVAL_REQUIRED',
                        'message' => 'Independent supervisor approval is required for non-zero cash variance.',
                    ], 403));
                }

                if ($assignedUserId !== null && (int) $approverId === (int) $assignedUserId) {
                    throw new HttpResponseException(response()->json([
                        'code' => 'SELF_APPROVAL_FORBIDDEN',
                        'message' => 'Assigned cashier cannot self-approve non-zero cash variance.',
                    ], 403));
                }

                if ($reasonCode === '' || $reasonNote === '') {
                    throw new HttpResponseException(response()->json([
                        'code' => 'VARIANCE_REASON_REQUIRED',
                        'message' => 'variance_reason_code and variance_reason_note are required for non-zero variance.',
                    ], 422));
                }
            }

            $totals = [
                'opening_float_pence' => (int) $shift->opening_float_pence,
                'expected_cash_pence' => $expectedCashPence,
                'counted_cash_pence' => $countedCashPence,
                'variance_pence' => $variancePence,
                'card_dev_pence' => (int) ($payload['card_dev_pence'] ?? 0),
                'online_dev_pence' => (int) ($payload['online_dev_pence'] ?? 0),
                'voucher_dev_pence' => (int) ($payload['voucher_dev_pence'] ?? 0),
                'store_credit_dev_pence' => (int) ($payload['store_credit_dev_pence'] ?? 0),
                'refunds_total_pence' => (int) ($payload['refunds_total_pence'] ?? 0),
            ];

            $zNumber = 'Z-' . str_replace('-', '', (string) $shift->business_date) . '-' . str_pad((string) $shift->id, 4, '0', STR_PAD_LEFT);
            $snapshotHash = hash('sha256', json_encode([
                'z_number' => $zNumber,
                'shift_id' => $shift->id,
                'totals' => $totals,
            ]));

            $zId = DB::table('shift_z_reports')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'cash_shift_id' => $shift->id,
                'business_date' => (string) $shift->business_date,
                'z_number' => $zNumber,
                'expected_cash_pence' => $expectedCashPence,
                'counted_cash_pence' => $countedCashPence,
                'variance_pence' => $variancePence,
                'totals_json' => json_encode($totals),
                'snapshot_hash' => $snapshotHash,
                'variance_approved_by_id' => $approverId ? (int) $approverId : null,
                'variance_reason_code' => $reasonCode !== '' ? $reasonCode : null,
                'variance_reason_note' => $reasonNote !== '' ? $reasonNote : null,
                'locked_by_user_id' => $actorId,
                'locked_at' => now(),
                'close_key' => $closeKey,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('cash_shifts')
                ->where('id', $shift->id)
                ->update([
                    'status' => 'CLOSED',
                    'shift_version' => (int) $shift->shift_version + 1,
                    'closed_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('shift_z_report_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'shift_z_report_id' => $zId,
                'cash_shift_id' => $shift->id,
                'event_type' => 'SHIFT_Z_LOCKED',
                'variance_pence' => $variancePence,
                'actor_id' => $actorId,
                'approver_id' => $approverId ? (int) $approverId : null,
                'device_id' => $deviceId,
                'metadata_json' => json_encode([
                    'z_number' => $zNumber,
                    'snapshot_hash' => $snapshotHash,
                    'outbox_event' => 'cash.shift_z_locked.v1',
                ]),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'outbox_event' => 'cash.shift_z_locked.v1',
                'shift' => DB::table('cash_shifts')->where('id', $shift->id)->first(),
                'z_report' => DB::table('shift_z_reports')->where('id', $zId)->first(),
            ];
        });
    }
}
