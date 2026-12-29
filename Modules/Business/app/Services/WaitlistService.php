<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WaitlistService
{
    public function getWaitlist(int $businessId, int $branchId): array
    {
        app(FloorTableService::class)->ensureDefaultFloor($businessId, $branchId);

        $tables = DB::table('dining_tables')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderBy('id')
            ->get()
            ->all();

        $entries = DB::table('waitlist_entries')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderBy('joined_at')
            ->orderBy('ulid')
            ->get()
            ->all();

        $rank = 1;
        foreach ($entries as $entry) {
            if (in_array($entry->status, ['WAITING', 'NOTIFIED'], true)) {
                $entry->queue_rank = $rank++;
            } else {
                $entry->queue_rank = null;
            }
        }

        $audits = DB::table('waitlist_audits')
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

        $availableTables = count(array_filter($tables, fn ($t) => $t->status === 'AVAILABLE'));
        $waitingCount = count(array_filter($entries, fn ($e) => in_array($e->status, ['WAITING', 'NOTIFIED'], true)));

        return [
            'entries' => $entries,
            'tables' => $tables,
            'audits' => $audits,
            'available_tables_count' => $availableTables,
            'waiting_count' => $waitingCount,
            'isolated_dev_only' => true,
        ];
    }

    public function joinWaitlist(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('waitlist_entries')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'entry' => $existing,
            ];
        }

        $partySize = max(1, (int) ($payload['party_size'] ?? 2));
        $guestName = trim((string) ($payload['guest_display_name'] ?? 'Walk-in Guest'));
        $contactMasked = trim((string) ($payload['contact_masked'] ?? '****0000'));
        $deviceId = (string) ($payload['device_id'] ?? 'pos-browser');

        $activeAhead = DB::table('waitlist_entries')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->whereIn('status', ['WAITING', 'NOTIFIED'])
            ->count();

        $estMin = 10 + ($activeAhead * 5);
        $estMax = $estMin + 10;
        $now = now();
        $code = 'WL-' . strtoupper(substr((string) Str::ulid(), -5));

        $entryId = DB::table('waitlist_entries')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'waitlist_code' => $code,
            'party_size' => $partySize,
            'guest_display_name' => $guestName,
            'contact_masked' => $contactMasked,
            'est_min_minutes' => $estMin,
            'est_max_minutes' => $estMax,
            'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
            'status' => 'WAITING',
            'waitlist_version' => 1,
            'joined_at' => $now,
            'operation_ulid' => $operationUlid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('waitlist_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'waitlist_entry_id' => $entryId,
            'operation_ulid' => $operationUlid,
            'event_type' => 'WAITLIST_JOINED',
            'from_status' => null,
            'to_status' => 'WAITING',
            'from_version' => null,
            'to_version' => 1,
            'actor_id' => $actorId,
            'device_id' => $deviceId,
            'metadata_json' => json_encode(['party_size' => $partySize, 'est_range' => "{$estMin}-{$estMax}m"]),
            'created_at' => $now,
        ]);

        return [
            'status_code' => 201,
            'idempotent_replay' => false,
            'entry' => DB::table('waitlist_entries')->where('id', $entryId)->first(),
        ];
    }

    public function notifyEntry(int $businessId, int $branchId, int $entryId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('waitlist_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'entry' => DB::table('waitlist_entries')->where('id', $entryId)->first(),
            ];
        }

        return DB::transaction(function () use ($businessId, $branchId, $entryId, $payload, $actorId, $operationUlid) {
            $entry = DB::table('waitlist_entries')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $entryId)
                ->lockForUpdate()
                ->first();

            if (! $entry) {
                return ['status_code' => 404, 'error' => 'WAITLIST_ENTRY_NOT_FOUND'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $entry->waitlist_version) {
                return ['status_code' => 409, 'error' => 'STALE_WAITLIST_VERSION'];
            }

            $now = now();
            $newVer = ((int) $entry->waitlist_version) + 1;
            DB::table('waitlist_entries')->where('id', $entryId)->update([
                'status' => 'NOTIFIED',
                'notified_at' => $now,
                'hold_expires_at' => $now->copy()->addMinutes(10),
                'waitlist_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('waitlist_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'waitlist_entry_id' => $entryId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'WAITLIST_NOTIFIED_DEV_STUB',
                'from_status' => $entry->status,
                'to_status' => 'NOTIFIED',
                'from_version' => (int) $entry->waitlist_version,
                'to_version' => $newVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['dispatch_status' => 'QUEUED_DEV_STUB', 'external_send' => false]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'dispatch_status' => 'QUEUED_DEV_STUB',
                'entry' => DB::table('waitlist_entries')->where('id', $entryId)->first(),
            ];
        });
    }

    public function seatEntry(int $businessId, int $branchId, int $entryId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('waitlist_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'entry' => DB::table('waitlist_entries')->where('id', $entryId)->first(),
            ];
        }

        return DB::transaction(function () use ($businessId, $branchId, $entryId, $payload, $actorId, $operationUlid) {
            $entry = DB::table('waitlist_entries')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $entryId)
                ->lockForUpdate()
                ->first();

            if (! $entry) {
                return ['status_code' => 404, 'error' => 'WAITLIST_ENTRY_NOT_FOUND'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $entry->waitlist_version) {
                return ['status_code' => 409, 'error' => 'STALE_WAITLIST_VERSION'];
            }

            $tableId = (int) ($payload['dining_table_id'] ?? 0);
            if ($tableId <= 0) {
                return ['status_code' => 422, 'error' => 'DINING_TABLE_REQUIRED'];
            }

            $seatRes = app(FloorTableService::class)->seatTable($businessId, $branchId, $tableId, [
                'guest_count' => $entry->party_size,
                'operation_ulid' => $operationUlid . '_seat',
            ], $actorId);

            if (($seatRes['status_code'] ?? 200) !== 200) {
                return $seatRes;
            }

            $now = now();
            $newVer = ((int) $entry->waitlist_version) + 1;
            DB::table('waitlist_entries')->where('id', $entryId)->update([
                'status' => 'SEATED',
                'dining_table_id' => $tableId,
                'waitlist_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('waitlist_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'waitlist_entry_id' => $entryId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'WAITLIST_SEATED',
                'from_status' => $entry->status,
                'to_status' => 'SEATED',
                'from_version' => (int) $entry->waitlist_version,
                'to_version' => $newVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['dining_table_id' => $tableId]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'entry' => DB::table('waitlist_entries')->where('id', $entryId)->first(),
            ];
        });
    }

    public function transitionWithReason(int $businessId, int $branchId, int $entryId, string $toStatus, array $payload, ?int $actorId = null): array
    {
        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        if ($reasonCode === '') {
            return ['status_code' => 422, 'error' => 'REASON_CODE_REQUIRED'];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('waitlist_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'entry' => DB::table('waitlist_entries')->where('id', $entryId)->first(),
            ];
        }

        return DB::transaction(function () use ($businessId, $branchId, $entryId, $toStatus, $reasonCode, $payload, $actorId, $operationUlid) {
            $entry = DB::table('waitlist_entries')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $entryId)
                ->lockForUpdate()
                ->first();

            if (! $entry) {
                return ['status_code' => 404, 'error' => 'WAITLIST_ENTRY_NOT_FOUND'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $entry->waitlist_version) {
                return ['status_code' => 409, 'error' => 'STALE_WAITLIST_VERSION'];
            }

            $now = now();
            $newVer = ((int) $entry->waitlist_version) + 1;
            DB::table('waitlist_entries')->where('id', $entryId)->update([
                'status' => $toStatus,
                'reason_code' => $reasonCode,
                'waitlist_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('waitlist_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'waitlist_entry_id' => $entryId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'WAITLIST_' . $toStatus,
                'from_status' => $entry->status,
                'to_status' => $toStatus,
                'from_version' => (int) $entry->waitlist_version,
                'to_version' => $newVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['reason_code' => $reasonCode]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'entry' => DB::table('waitlist_entries')->where('id', $entryId)->first(),
            ];
        });
    }
}
