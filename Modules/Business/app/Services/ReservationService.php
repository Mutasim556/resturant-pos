<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ReservationService
{
    public function getReservations(int $businessId, int $branchId, ?string $date = null): array
    {
        app(FloorTableService::class)->ensureDefaultFloor($businessId, $branchId);

        $targetDate = $date ?: now('Europe/London')->toDateString();

        $tables = DB::table('dining_tables')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderBy('id')
            ->get()
            ->all();

        $totalCapacity = array_sum(array_map(fn ($t) => (int) $t->capacity, $tables));

        $reservations = DB::table('reservations as r')
            ->leftJoin('dining_tables as dt', 'dt.id', '=', 'r.dining_table_id')
            ->select('r.*', 'dt.table_code')
            ->where('r.business_id', $businessId)
            ->where('r.branch_id', $branchId)
            ->whereDate('r.slot_start_at', $targetDate)
            ->orderBy('r.slot_start_at')
            ->orderBy('r.id')
            ->get()
            ->all();

        $bookedCovers = array_sum(array_map(
            fn ($r) => in_array($r->status, ['CONFIRMED', 'SEATED'], true) ? (int) $r->party_size : 0,
            $reservations
        ));

        $audits = DB::table('reservation_audits')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(function ($row) {
                $row->metadata_json = $row->metadata_json ? json_decode($row->metadata_json, true) : null;
                return $row;
            })
            ->all();

        return [
            'date' => $targetDate,
            'reservations' => $reservations,
            'tables' => $tables,
            'audits' => $audits,
            'total_capacity' => $totalCapacity,
            'booked_covers' => $bookedCovers,
            'deposit_gate' => 'DISABLED_GATE',
            'isolated_dev_only' => true,
        ];
    }

    public function createReservation(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        if (! empty($payload['deposit_capture']) || (int) ($payload['deposit_pence'] ?? 0) > 0) {
            return [
                'status_code' => 403,
                'error' => 'DEPOSIT_GATE_CLOSED',
                'message' => 'Live deposit capture is blocked in isolated dev mode (Option B).',
            ];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('reservations')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'reservation' => $existing,
            ];
        }

        $partySize = max(1, (int) ($payload['party_size'] ?? 2));
        $slotStart = (string) ($payload['slot_start_at'] ?? now('Europe/London')->format('Y-m-d 18:00:00'));
        $slotEnd = (string) ($payload['slot_end_at'] ?? now('Europe/London')->format('Y-m-d 19:30:00'));
        $tableId = isset($payload['dining_table_id']) && $payload['dining_table_id'] !== '' ? (int) $payload['dining_table_id'] : null;
        $guestName = trim((string) ($payload['guest_display_name'] ?? 'Guest'));
        $contactMasked = trim((string) ($payload['contact_masked'] ?? '****0000'));
        $deviceId = (string) ($payload['device_id'] ?? 'pos-browser');

        return DB::transaction(function () use (
            $businessId,
            $branchId,
            $partySize,
            $slotStart,
            $slotEnd,
            $tableId,
            $guestName,
            $contactMasked,
            $operationUlid,
            $actorId,
            $deviceId
        ) {
            $tables = DB::table('dining_tables')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->get();

            $totalCapacity = $tables->sum('capacity');
            if ($totalCapacity <= 0) {
                $totalCapacity = 24;
            }

            $overlappingCovers = (int) DB::table('reservations')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->whereIn('status', ['CONFIRMED', 'SEATED'])
                ->where('slot_start_at', '<', $slotEnd)
                ->where('slot_end_at', '>', $slotStart)
                ->sum('party_size');

            if (($overlappingCovers + $partySize) > $totalCapacity) {
                return [
                    'status_code' => 422,
                    'error' => 'CAPACITY_EXCEEDED',
                    'message' => 'Party size exceeds remaining branch slot capacity.',
                ];
            }

            if ($tableId !== null) {
                $conflict = DB::table('reservations')
                    ->where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->where('dining_table_id', $tableId)
                    ->whereIn('status', ['CONFIRMED', 'SEATED'])
                    ->where('slot_start_at', '<', $slotEnd)
                    ->where('slot_end_at', '>', $slotStart)
                    ->lockForUpdate()
                    ->exists();

                if ($conflict) {
                    return [
                        'status_code' => 409,
                        'error' => 'TABLE_SLOT_CONFLICT',
                        'message' => 'Selected table already has an overlapping reservation.',
                    ];
                }
            }

            $now = now();
            $code = 'RES-' . strtoupper(substr((string) Str::ulid(), -6));
            $resId = DB::table('reservations')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'reservation_code' => $code,
                'dining_table_id' => $tableId,
                'party_size' => $partySize,
                'slot_start_at' => $slotStart,
                'slot_end_at' => $slotEnd,
                'guest_display_name' => $guestName,
                'contact_masked' => $contactMasked,
                'deposit_status' => 'DISABLED_GATE',
                'deposit_pence' => 0,
                'status' => 'CONFIRMED',
                'reservation_version' => 1,
                'operation_ulid' => $operationUlid,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('reservation_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'reservation_id' => $resId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'RESERVATION_CREATED',
                'from_status' => null,
                'to_status' => 'CONFIRMED',
                'from_version' => null,
                'to_version' => 1,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['privacy_minimised' => true, 'party_size' => $partySize]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 201,
                'idempotent_replay' => false,
                'reservation' => DB::table('reservations')->where('id', $resId)->first(),
            ];
        });
    }

    public function seatReservation(int $businessId, int $branchId, int $reservationId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('reservation_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'reservation' => DB::table('reservations')->where('id', $reservationId)->first(),
            ];
        }

        return DB::transaction(function () use ($businessId, $branchId, $reservationId, $payload, $actorId, $operationUlid) {
            $res = DB::table('reservations')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $reservationId)
                ->lockForUpdate()
                ->first();

            if (! $res) {
                return ['status_code' => 404, 'error' => 'RESERVATION_NOT_FOUND'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $res->reservation_version) {
                return ['status_code' => 409, 'error' => 'STALE_RESERVATION_VERSION'];
            }

            $tableId = (int) ($payload['dining_table_id'] ?? $res->dining_table_id ?? 0);
            if ($tableId > 0) {
                $seatRes = app(FloorTableService::class)->seatTable($businessId, $branchId, $tableId, [
                    'guest_count' => $res->party_size,
                    'operation_ulid' => $operationUlid . '_seat',
                ], $actorId);

                if (($seatRes['status_code'] ?? 200) !== 200) {
                    return $seatRes;
                }
            }

            $now = now();
            $newVer = ((int) $res->reservation_version) + 1;
            DB::table('reservations')->where('id', $reservationId)->update([
                'status' => 'SEATED',
                'dining_table_id' => $tableId > 0 ? $tableId : $res->dining_table_id,
                'reservation_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('reservation_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'reservation_id' => $reservationId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'RESERVATION_SEATED',
                'from_status' => $res->status,
                'to_status' => 'SEATED',
                'from_version' => (int) $res->reservation_version,
                'to_version' => $newVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['dining_table_id' => $tableId]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'reservation' => DB::table('reservations')->where('id', $reservationId)->first(),
            ];
        });
    }

    public function transitionWithReason(int $businessId, int $branchId, int $reservationId, string $toStatus, array $payload, ?int $actorId = null): array
    {
        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        if ($reasonCode === '') {
            return ['status_code' => 422, 'error' => 'REASON_CODE_REQUIRED'];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('reservation_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'reservation' => DB::table('reservations')->where('id', $reservationId)->first(),
            ];
        }

        return DB::transaction(function () use ($businessId, $branchId, $reservationId, $toStatus, $reasonCode, $payload, $actorId, $operationUlid) {
            $res = DB::table('reservations')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $reservationId)
                ->lockForUpdate()
                ->first();

            if (! $res) {
                return ['status_code' => 404, 'error' => 'RESERVATION_NOT_FOUND'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $res->reservation_version) {
                return ['status_code' => 409, 'error' => 'STALE_RESERVATION_VERSION'];
            }

            $now = now();
            $newVer = ((int) $res->reservation_version) + 1;
            DB::table('reservations')->where('id', $reservationId)->update([
                'status' => $toStatus,
                'reason_code' => $reasonCode,
                'reservation_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('reservation_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'reservation_id' => $reservationId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'RESERVATION_' . $toStatus,
                'from_status' => $res->status,
                'to_status' => $toStatus,
                'from_version' => (int) $res->reservation_version,
                'to_version' => $newVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['reason_code' => $reasonCode]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'reservation' => DB::table('reservations')->where('id', $reservationId)->first(),
            ];
        });
    }
}
