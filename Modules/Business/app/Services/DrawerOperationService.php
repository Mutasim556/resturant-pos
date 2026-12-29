<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DrawerOperationService
{
    public function getOperations(int $businessId, int $branchId, int $shiftId): array
    {
        $shift = DB::table('cash_shifts')
            ->where('id', $shiftId)
            ->where('branch_id', $branchId)
            ->first();

        if (! $shift) {
            throw new HttpResponseException(response()->json([
                'message' => 'Cash shift not found.',
            ], 404));
        }

        $operations = DB::table('cash_drawer_operations')
            ->where('branch_id', $branchId)
            ->where('cash_shift_id', $shiftId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $audits = DB::table('cash_drawer_operation_audits')
            ->where('cash_shift_id', $shiftId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'shift' => $shift,
            'operations' => $operations,
            'audits' => $audits,
        ];
    }

    public function recordOperation(
        int $businessId,
        int $branchId,
        int $shiftId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $movementType = strtoupper(trim((string) ($payload['movement_type'] ?? '')));
        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        $reasonNote = trim((string) ($payload['reason_note'] ?? ''));
        $operationUlid = (string) ($payload['operation_ulid'] ?? Str::ulid());
        $amountPence = (int) ($payload['amount_pence'] ?? 0);
        $supervisorId = $payload['supervisor_id'] ?? null;

        if (! in_array($movementType, ['PAID_IN', 'PAID_OUT', 'NO_SALE_OPEN', 'CASH_REFUND_OUT', 'CHANGE_GIVEN', 'VARIANCE_ADJUSTMENT'], true)) {
            throw new HttpResponseException(response()->json([
                'message' => "Unsupported movement_type '{$movementType}'.",
            ], 422));
        }

        if ($reasonCode === '' || $reasonNote === '') {
            throw new HttpResponseException(response()->json([
                'code' => 'REASON_REQUIRED',
                'message' => 'Both reason_code and reason_note are required.',
            ], 422));
        }

        if ($movementType !== 'NO_SALE_OPEN' && $amountPence <= 0) {
            throw new HttpResponseException(response()->json([
                'message' => 'amount_pence must be positive for monetary drawer movements.',
            ], 422));
        }

        if ($movementType === 'VARIANCE_ADJUSTMENT' && empty($supervisorId)) {
            throw new HttpResponseException(response()->json([
                'code' => 'SUPERVISOR_REQUIRED',
                'message' => 'Supervisor authorisation is required for VARIANCE_ADJUSTMENT.',
            ], 403));
        }

        $signedDelta = match ($movementType) {
            'PAID_IN' => $amountPence,
            'PAID_OUT', 'CASH_REFUND_OUT', 'CHANGE_GIVEN' => -$amountPence,
            'NO_SALE_OPEN' => 0,
            'VARIANCE_ADJUSTMENT' => (int) ($payload['signed_delta_pence'] ?? $amountPence),
        };

        return DB::transaction(function () use (
            $businessId,
            $branchId,
            $shiftId,
            $operationUlid,
            $movementType,
            $amountPence,
            $signedDelta,
            $reasonCode,
            $reasonNote,
            $supervisorId,
            $payload,
            $actorId,
            $deviceId
        ) {
            $existing = DB::table('cash_drawer_operations')
                ->where('branch_id', $branchId)
                ->where('operation_ulid', $operationUlid)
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
                    'message' => 'Cross-branch cash shift access denied.',
                ], 403));
            }

            if ($existing) {
                return [
                    'idempotent_replay' => true,
                    'shift' => $shift,
                    'operation' => $existing,
                ];
            }

            if ((string) $shift->status !== 'OPEN') {
                throw new HttpResponseException(response()->json([
                    'code' => 'SHIFT_NOT_OPEN',
                    'message' => "Cannot record drawer operation on shift in status '{$shift->status}'.",
                ], 409));
            }

            if (isset($payload['expected_shift_version']) && (int) $payload['expected_shift_version'] !== (int) $shift->shift_version) {
                throw new HttpResponseException(response()->json([
                    'code' => 'SHIFT_VERSION_CONFLICT',
                    'message' => 'Stale expected_shift_version.',
                    'current_version' => (int) $shift->shift_version,
                ], 409));
            }

            $beforeExpected = (int) $shift->expected_cash_pence;
            $afterExpected = $beforeExpected + $signedDelta;
            $newVersion = (int) $shift->shift_version + 1;

            DB::table('cash_shifts')
                ->where('id', $shift->id)
                ->update([
                    'expected_cash_pence' => $afterExpected,
                    'shift_version' => $newVersion,
                    'updated_at' => now(),
                ]);

            $opId = DB::table('cash_drawer_operations')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'cash_shift_id' => $shift->id,
                'operation_ulid' => $operationUlid,
                'movement_type' => $movementType,
                'amount_pence' => $amountPence,
                'signed_delta_pence' => $signedDelta,
                'reason_code' => $reasonCode,
                'reason_note' => $reasonNote,
                'supervisor_id' => $supervisorId ? (int) $supervisorId : null,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'created_at' => now(),
            ]);

            $excludedNonCashPence = (int) ($payload['excluded_non_cash_pence'] ?? 0);

            DB::table('cash_drawer_operation_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'cash_drawer_operation_id' => $opId,
                'cash_shift_id' => $shift->id,
                'operation_ulid' => $operationUlid,
                'event_type' => 'DRAWER_' . $movementType,
                'before_expected_cash_pence' => $beforeExpected,
                'after_expected_cash_pence' => $afterExpected,
                'excluded_non_cash_pence' => $excludedNonCashPence,
                'actor_id' => $actorId,
                'supervisor_id' => $supervisorId ? (int) $supervisorId : null,
                'metadata_json' => json_encode(['outbox_event' => 'cash.drawer_operation_recorded.v1']),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'outbox_event' => 'cash.drawer_operation_recorded.v1',
                'shift' => DB::table('cash_shifts')->where('id', $shift->id)->first(),
                'operation' => DB::table('cash_drawer_operations')->where('id', $opId)->first(),
            ];
        });
    }
}
