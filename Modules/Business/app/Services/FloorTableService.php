<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FloorTableService
{
    public function ensureDefaultFloor(int $businessId, int $branchId): void
    {
        if (! Schema::hasTable('floor_zones') || ! Schema::hasTable('dining_tables')) {
            return;
        }

        $hasZones = DB::table('floor_zones')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->exists();

        if ($hasZones) {
            return;
        }

        $now = now();
        $mainZoneId = DB::table('floor_zones')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'zone_code' => 'MAIN',
            'name' => 'Main Dining',
            'sort_order' => 1,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $windowZoneId = DB::table('floor_zones')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'zone_code' => 'WINDOW',
            'name' => 'Window Booths',
            'sort_order' => 2,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $defaults = [
            ['zone' => $mainZoneId, 'code' => 'T-01', 'label' => 'Table 1', 'cap' => 4],
            ['zone' => $mainZoneId, 'code' => 'T-02', 'label' => 'Table 2', 'cap' => 2],
            ['zone' => $mainZoneId, 'code' => 'T-03', 'label' => 'Table 3', 'cap' => 2],
            ['zone' => $mainZoneId, 'code' => 'T-04', 'label' => 'Table 4', 'cap' => 4],
            ['zone' => $windowZoneId, 'code' => 'T-05', 'label' => 'Booth 5', 'cap' => 4],
            ['zone' => $windowZoneId, 'code' => 'T-06', 'label' => 'Booth 6', 'cap' => 6],
        ];

        foreach ($defaults as $item) {
            DB::table('dining_tables')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'floor_zone_id' => $item['zone'],
                'table_code' => $item['code'],
                'label' => $item['label'],
                'capacity' => $item['cap'],
                'status' => 'AVAILABLE',
                'table_version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function getFloorState(int $businessId, int $branchId): array
    {
        $this->ensureDefaultFloor($businessId, $branchId);

        $zones = DB::table('floor_zones')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->all();

        $hasOrders = Schema::hasTable('orders');
        $query = DB::table('dining_tables as dt')
            ->leftJoin('users as u', 'u.id', '=', 'dt.assigned_server_id');

        if ($hasOrders) {
            $query->leftJoin('orders as o', 'o.id', '=', 'dt.active_order_id')
                ->select(
                    'dt.*',
                    'o.order_number as active_order_number',
                    'o.order_ulid as active_order_ulid',
                    'o.total_pence as active_order_total_pence',
                    'u.name as assigned_server_name'
                );
        } else {
            $query->select(
                'dt.*',
                DB::raw('NULL as active_order_number'),
                DB::raw('NULL as active_order_ulid'),
                DB::raw('NULL as active_order_total_pence'),
                'u.name as assigned_server_name'
            );
        }

        $tables = $query
            ->where('dt.business_id', $businessId)
            ->where('dt.branch_id', $branchId)
            ->orderBy('dt.id')
            ->get()
            ->all();

        $audits = DB::table('floor_table_audits')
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
            'zones' => $zones,
            'tables' => $tables,
            'audits' => $audits,
            'isolated_dev_only' => true,
        ];
    }

    public function seatTable(int $businessId, int $branchId, int $tableId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? ''));
        if ($operationUlid === '') {
            $operationUlid = 'op_' . Str::ulid();
        }

        $existingAudit = DB::table('floor_table_audits')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existingAudit) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'table' => DB::table('dining_tables')->where('id', $tableId)->first(),
            ];
        }

        return DB::transaction(function () use ($businessId, $branchId, $tableId, $payload, $actorId, $operationUlid) {
            $table = DB::table('dining_tables')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $tableId)
                ->lockForUpdate()
                ->first();

            if (! $table) {
                return ['status_code' => 404, 'error' => 'TABLE_NOT_FOUND'];
            }

            if ($table->status !== 'AVAILABLE' || $table->active_seat_lock_key !== null) {
                return [
                    'status_code' => 409,
                    'error' => 'TABLE_ALREADY_OCCUPIED',
                    'message' => "Table {$table->table_code} is already {$table->status}.",
                    'table' => $table,
                ];
            }

            $guestCount = max(1, (int) ($payload['guest_count'] ?? 2));
            $orderId = isset($payload['order_id']) ? (int) $payload['order_id'] : null;
            $serverId = isset($payload['assigned_server_id']) ? (int) $payload['assigned_server_id'] : $actorId;
            $deviceId = isset($payload['device_id']) ? (string) $payload['device_id'] : 'pos-browser';

            $newVersion = ((int) $table->table_version) + 1;
            $seatLockKey = "seat_{$branchId}_{$tableId}";
            $now = now();

            DB::table('dining_tables')
                ->where('id', $tableId)
                ->update([
                    'status' => 'OCCUPIED',
                    'active_order_id' => $orderId,
                    'assigned_server_id' => $serverId,
                    'active_seat_lock_key' => $seatLockKey,
                    'table_version' => $newVersion,
                    'updated_at' => $now,
                ]);

            DB::table('floor_table_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'dining_table_id' => $tableId,
                'order_id' => $orderId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'TABLE_SEATED',
                'from_status' => $table->status,
                'to_status' => 'OCCUPIED',
                'from_version' => (int) $table->table_version,
                'to_version' => $newVersion,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['guest_count' => $guestCount]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'table' => DB::table('dining_tables')->where('id', $tableId)->first(),
            ];
        });
    }

    public function mergeTables(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $primaryId = (int) ($payload['primary_table_id'] ?? 0);
        $secondaryId = (int) ($payload['secondary_table_id'] ?? 0);
        if ($primaryId <= 0 || $secondaryId <= 0 || $primaryId === $secondaryId) {
            return ['status_code' => 422, 'error' => 'INVALID_MERGE_TABLES'];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('floor_table_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true];
        }

        $sortedIds = [$primaryId, $secondaryId];
        sort($sortedIds);

        return DB::transaction(function () use ($businessId, $branchId, $primaryId, $secondaryId, $sortedIds, $payload, $actorId, $operationUlid) {
            $tables = DB::table('dining_tables')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->whereIn('id', $sortedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($tables->count() !== 2) {
                return ['status_code' => 404, 'error' => 'TABLE_NOT_FOUND'];
            }

            $primary = $tables[$primaryId];
            $secondary = $tables[$secondaryId];
            $now = now();
            $secNewVer = ((int) $secondary->table_version) + 1;

            DB::table('dining_tables')
                ->where('id', $secondaryId)
                ->update([
                    'merged_into_table_id' => $primaryId,
                    'table_version' => $secNewVer,
                    'updated_at' => $now,
                ]);

            DB::table('floor_table_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'dining_table_id' => $secondaryId,
                'order_id' => $primary->active_order_id,
                'operation_ulid' => $operationUlid,
                'event_type' => 'TABLE_MERGED',
                'from_status' => $secondary->status,
                'to_status' => $secondary->status,
                'from_version' => (int) $secondary->table_version,
                'to_version' => $secNewVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode([
                    'primary_table_id' => $primaryId,
                    'combined_capacity' => ((int) $primary->capacity) + ((int) $secondary->capacity),
                ]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'combined_capacity' => ((int) $primary->capacity) + ((int) $secondary->capacity),
            ];
        });
    }

    public function transferTable(int $businessId, int $branchId, int $fromTableId, array $payload, ?int $actorId = null): array
    {
        $toTableId = (int) ($payload['to_table_id'] ?? 0);
        if ($toTableId <= 0 || $toTableId === $fromTableId) {
            return ['status_code' => 422, 'error' => 'INVALID_TARGET_TABLE'];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('floor_table_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true];
        }

        $sortedIds = [$fromTableId, $toTableId];
        sort($sortedIds);

        return DB::transaction(function () use ($businessId, $branchId, $fromTableId, $toTableId, $sortedIds, $payload, $actorId, $operationUlid) {
            $tables = DB::table('dining_tables')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->whereIn('id', $sortedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($tables->count() !== 2) {
                return ['status_code' => 404, 'error' => 'TABLE_NOT_FOUND'];
            }

            $from = $tables[$fromTableId];
            $to = $tables[$toTableId];

            if ($to->status !== 'AVAILABLE' || $to->active_seat_lock_key !== null) {
                return ['status_code' => 409, 'error' => 'TARGET_TABLE_OCCUPIED'];
            }

            $now = now();
            $fromNewVer = ((int) $from->table_version) + 1;
            $toNewVer = ((int) $to->table_version) + 1;

            DB::table('dining_tables')->where('id', $fromTableId)->update([
                'status' => 'DIRTY',
                'active_order_id' => null,
                'active_seat_lock_key' => null,
                'table_version' => $fromNewVer,
                'updated_at' => $now,
            ]);

            DB::table('dining_tables')->where('id', $toTableId)->update([
                'status' => 'OCCUPIED',
                'active_order_id' => $from->active_order_id,
                'assigned_server_id' => $from->assigned_server_id ?? $actorId,
                'active_seat_lock_key' => "seat_{$branchId}_{$toTableId}",
                'table_version' => $toNewVer,
                'updated_at' => $now,
            ]);

            DB::table('floor_table_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'dining_table_id' => $toTableId,
                'order_id' => $from->active_order_id,
                'operation_ulid' => $operationUlid,
                'event_type' => 'TABLE_TRANSFERRED',
                'from_status' => $to->status,
                'to_status' => 'OCCUPIED',
                'from_version' => (int) $to->table_version,
                'to_version' => $toNewVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['from_table_id' => $fromTableId, 'to_table_id' => $toTableId]),
                'created_at' => $now,
            ]);

            return ['status_code' => 200, 'idempotent_replay' => false];
        });
    }

    public function assignServer(int $businessId, int $branchId, int $tableId, array $payload, ?int $actorId = null): array
    {
        $serverId = isset($payload['assigned_server_id']) ? (int) $payload['assigned_server_id'] : null;
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());

        if (DB::table('floor_table_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true];
        }

        return DB::transaction(function () use ($businessId, $branchId, $tableId, $serverId, $payload, $actorId, $operationUlid) {
            $table = DB::table('dining_tables')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $tableId)
                ->lockForUpdate()
                ->first();

            if (! $table) {
                return ['status_code' => 404, 'error' => 'TABLE_NOT_FOUND'];
            }

            $now = now();
            $newVer = ((int) $table->table_version) + 1;

            DB::table('dining_tables')->where('id', $tableId)->update([
                'assigned_server_id' => $serverId,
                'table_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('floor_table_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'dining_table_id' => $tableId,
                'order_id' => $table->active_order_id,
                'operation_ulid' => $operationUlid,
                'event_type' => 'SERVER_ASSIGNED',
                'from_status' => $table->status,
                'to_status' => $table->status,
                'from_version' => (int) $table->table_version,
                'to_version' => $newVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['assigned_server_id' => $serverId]),
                'created_at' => $now,
            ]);

            return ['status_code' => 200, 'idempotent_replay' => false];
        });
    }

    public function updateStatus(int $businessId, int $branchId, int $tableId, array $payload, ?int $actorId = null): array
    {
        $toStatus = strtoupper(trim((string) ($payload['status'] ?? 'AVAILABLE')));
        $allowed = ['AVAILABLE', 'OCCUPIED', 'RESERVED_DEV', 'DIRTY', 'OUT_OF_SERVICE'];
        if (! in_array($toStatus, $allowed, true)) {
            return ['status_code' => 422, 'error' => 'INVALID_TABLE_STATUS'];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('floor_table_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true];
        }

        return DB::transaction(function () use ($businessId, $branchId, $tableId, $toStatus, $payload, $actorId, $operationUlid) {
            $table = DB::table('dining_tables')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $tableId)
                ->lockForUpdate()
                ->first();

            if (! $table) {
                return ['status_code' => 404, 'error' => 'TABLE_NOT_FOUND'];
            }

            $now = now();
            $newVer = ((int) $table->table_version) + 1;
            $updates = [
                'status' => $toStatus,
                'table_version' => $newVer,
                'updated_at' => $now,
            ];

            if (in_array($toStatus, ['AVAILABLE', 'DIRTY', 'OUT_OF_SERVICE'], true)) {
                $updates['active_seat_lock_key'] = null;
                $updates['active_order_id'] = null;
                $updates['merged_into_table_id'] = null;
            }

            DB::table('dining_tables')->where('id', $tableId)->update($updates);

            DB::table('floor_table_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'dining_table_id' => $tableId,
                'order_id' => $table->active_order_id,
                'operation_ulid' => $operationUlid,
                'event_type' => 'STATUS_CHANGED',
                'from_status' => $table->status,
                'to_status' => $toStatus,
                'from_version' => (int) $table->table_version,
                'to_version' => $newVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => null,
                'created_at' => $now,
            ]);

            return ['status_code' => 200, 'idempotent_replay' => false];
        });
    }
}
