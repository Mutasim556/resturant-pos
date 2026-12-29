<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KitchenStationConfigService
{
    public function listStations(int $businessId, int $branchId): array
    {
        $stations = DB::table('kitchen_stations')
            ->where('branch_id', $branchId)
            ->orderBy('station_code')
            ->get();

        $routes = DB::table('kitchen_station_routes')
            ->where('branch_id', $branchId)
            ->orderBy('priority')
            ->get();

        $audits = DB::table('kitchen_station_audits')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'stations' => $stations,
            'routes' => $routes,
            'audits' => $audits,
        ];
    }

    public function createStation(
        int $businessId,
        int $branchId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $stationCode = strtoupper(trim((string) ($payload['station_code'] ?? '')));
        $name = trim((string) ($payload['name'] ?? ''));
        $capacityUnits = (int) ($payload['capacity_units'] ?? 10);
        $batchSize = (int) ($payload['batch_size'] ?? 4);
        $parallelSlots = (int) ($payload['parallel_slots'] ?? 2);
        $operationUlid = (string) ($payload['operation_ulid'] ?? Str::ulid());

        if ($stationCode === '' || $name === '' || $capacityUnits < 1 || $batchSize < 1 || $parallelSlots < 1) {
            throw new HttpResponseException(response()->json([
                'message' => 'station_code, name, and positive capacities (>= 1) are required.',
            ], 422));
        }

        return DB::transaction(function () use (
            $businessId,
            $branchId,
            $stationCode,
            $name,
            $capacityUnits,
            $batchSize,
            $parallelSlots,
            $operationUlid,
            $payload,
            $actorId,
            $deviceId
        ) {
            $existingOp = DB::table('kitchen_station_audits')
                ->where('operation_ulid', $operationUlid)
                ->where('event_type', 'STATION_CREATED')
                ->first();

            if ($existingOp) {
                $station = DB::table('kitchen_stations')->where('id', $existingOp->kitchen_station_id)->first();
                return ['idempotent_replay' => true, 'station' => $station];
            }

            $stationId = DB::table('kitchen_stations')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'station_code' => $stationCode,
                'name' => $name,
                'role' => strtoupper(trim((string) ($payload['role'] ?? 'PREP'))),
                'capacity_units' => $capacityUnits,
                'batch_size' => $batchSize,
                'parallel_slots' => $parallelSlots,
                'opening_hours_json' => json_encode($payload['opening_hours_json'] ?? ['timezone' => 'Europe/London', 'open' => '11:00', 'close' => '23:00']),
                'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
                'active' => true,
                'station_version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach (($payload['routes'] ?? []) as $route) {
                DB::table('kitchen_station_routes')->insert([
                    'ulid' => (string) Str::ulid(),
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'kitchen_station_id' => $stationId,
                    'target_type' => strtoupper((string) ($route['target_type'] ?? 'PRODUCT')),
                    'target_ref' => (string) ($route['target_ref'] ?? ''),
                    'priority' => (int) ($route['priority'] ?? 10),
                    'active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('kitchen_station_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'kitchen_station_id' => $stationId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'STATION_CREATED',
                'from_version' => 0,
                'to_version' => 1,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['calibration_status' => 'ILLUSTRATIVE_UNVERIFIED']),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'station' => DB::table('kitchen_stations')->where('id', $stationId)->first(),
            ];
        });
    }

    public function updateStation(
        int $businessId,
        int $branchId,
        string $stationIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        return DB::transaction(function () use ($branchId, $stationIdentifier, $payload, $actorId, $deviceId) {
            $station = $this->lockStation($branchId, $stationIdentifier);

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $station->station_version) {
                throw new HttpResponseException(response()->json([
                    'code' => 'STATION_VERSION_CONFLICT',
                    'message' => 'Stale expected_version.',
                    'current_version' => (int) $station->station_version,
                ], 409));
            }

            $fromVersion = (int) $station->station_version;
            $toVersion = $fromVersion + 1;

            DB::table('kitchen_stations')->where('id', $station->id)->update([
                'name' => $payload['name'] ?? $station->name,
                'role' => isset($payload['role']) ? strtoupper((string) $payload['role']) : $station->role,
                'capacity_units' => (int) ($payload['capacity_units'] ?? $station->capacity_units),
                'batch_size' => (int) ($payload['batch_size'] ?? $station->batch_size),
                'parallel_slots' => (int) ($payload['parallel_slots'] ?? $station->parallel_slots),
                'station_version' => $toVersion,
                'updated_at' => now(),
            ]);

            DB::table('kitchen_station_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'kitchen_station_id' => $station->id,
                'operation_ulid' => $payload['operation_ulid'] ?? null,
                'event_type' => 'STATION_UPDATED',
                'from_version' => $fromVersion,
                'to_version' => $toVersion,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['calibration_status' => 'ILLUSTRATIVE_UNVERIFIED']),
                'created_at' => now(),
            ]);

            return [
                'station' => DB::table('kitchen_stations')->where('id', $station->id)->first(),
            ];
        });
    }

    public function archiveStation(
        int $businessId,
        int $branchId,
        string $stationIdentifier,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        return DB::transaction(function () use ($branchId, $stationIdentifier, $actorId, $deviceId) {
            $station = $this->lockStation($branchId, $stationIdentifier);
            $fromVersion = (int) $station->station_version;
            $toVersion = $fromVersion + 1;

            DB::table('kitchen_stations')->where('id', $station->id)->update([
                'active' => false,
                'station_version' => $toVersion,
                'updated_at' => now(),
            ]);

            DB::table('kitchen_station_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'kitchen_station_id' => $station->id,
                'operation_ulid' => null,
                'event_type' => 'STATION_ARCHIVED',
                'from_version' => $fromVersion,
                'to_version' => $toVersion,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['active' => false]),
                'created_at' => now(),
            ]);

            return [
                'station' => DB::table('kitchen_stations')->where('id', $station->id)->first(),
            ];
        });
    }

    public function dryRunRoute(int $businessId, int $branchId, array $lines): array
    {
        $routes = DB::table('kitchen_station_routes')
            ->join('kitchen_stations', 'kitchen_stations.id', '=', 'kitchen_station_routes.kitchen_station_id')
            ->where('kitchen_station_routes.branch_id', $branchId)
            ->where('kitchen_station_routes.active', true)
            ->where('kitchen_stations.active', true)
            ->orderBy('kitchen_station_routes.priority')
            ->select('kitchen_station_routes.*', 'kitchen_stations.station_code', 'kitchen_stations.name as station_name')
            ->get();

        $matched = [];
        $unrouted = [];

        foreach ($lines as $line) {
            $productRef = (string) ($line['product_id'] ?? $line['product_name'] ?? '');
            $found = $routes->first(fn ($r) => $r->target_ref === $productRef);
            if ($found) {
                $matched[] = [
                    'product_ref' => $productRef,
                    'station_code' => $found->station_code,
                    'station_name' => $found->station_name,
                ];
            } else {
                $unrouted[] = [
                    'product_ref' => $productRef,
                    'warning' => 'UNROUTED_ITEM',
                ];
            }
        }

        return [
            'dry_run' => true,
            'kds_tasks_created' => 0,
            'matched' => $matched,
            'unrouted_warnings' => $unrouted,
        ];
    }

    private function lockStation(int $branchId, string $stationIdentifier): object
    {
        $query = DB::table('kitchen_stations');
        if (is_numeric($stationIdentifier)) {
            $query->where('id', (int) $stationIdentifier);
        } else {
            $query->where('ulid', $stationIdentifier);
        }

        $station = $query->lockForUpdate()->first();
        if (! $station) {
            throw new HttpResponseException(response()->json([
                'message' => 'Kitchen station not found.',
            ], 404));
        }

        if ((int) $station->branch_id !== $branchId) {
            throw new HttpResponseException(response()->json([
                'message' => 'Cross-branch kitchen station access denied.',
            ], 403));
        }

        return $station;
    }
}
