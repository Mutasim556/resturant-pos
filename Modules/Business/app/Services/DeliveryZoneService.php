<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeliveryZoneService
{
    public function ensureDefaults(int $businessId, int $branchId): void
    {
        $now = now();

        if (! DB::table('delivery_branch_settings')->where('branch_id', $branchId)->exists()) {
            DB::table('delivery_branch_settings')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'delivery_enabled' => true,
                'settings_version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (! DB::table('delivery_zones')->where('branch_id', $branchId)->exists()) {
            DB::table('delivery_zones')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'zone_code' => 'ZN-SO14-CORE',
                'name' => 'Southampton Core (SO14/SO15)',
                'match_type' => 'POSTCODE_PREFIX',
                'postcode_prefixes_json' => json_encode(['SO14', 'SO15']),
                'delivery_fee_pence' => 250,
                'min_order_pence' => 1500,
                'eta_buffer_min_minutes' => 10,
                'eta_buffer_max_minutes' => 15,
                'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
                'priority' => 1,
                'active' => true,
                'zone_version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function getZonesState(int $businessId, int $branchId): array
    {
        $this->ensureDefaults($businessId, $branchId);

        $zones = DB::table('delivery_zones')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderBy('priority')
            ->orderBy('id')
            ->get()
            ->map(function ($z) {
                $z->postcode_prefixes_json = $z->postcode_prefixes_json ? json_decode($z->postcode_prefixes_json, true) : [];
                return $z;
            })
            ->all();

        $settings = DB::table('delivery_branch_settings')
            ->where('branch_id', $branchId)
            ->first();

        $audits = DB::table('delivery_zone_audits')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(function ($a) {
                $a->metadata_json = $a->metadata_json ? json_decode($a->metadata_json, true) : null;
                return $a;
            })
            ->all();

        return [
            'zones' => $zones,
            'settings' => $settings,
            'audits' => $audits,
            'isolated_dev_only' => true,
        ];
    }

    public function createZone(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('delivery_zone_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true];
        }

        $fee = (int) ($payload['delivery_fee_pence'] ?? 250);
        $minOrder = (int) ($payload['min_order_pence'] ?? 1500);
        if ($fee < 0 || $minOrder < 0) {
            return ['status_code' => 422, 'error' => 'INVALID_INTEGER_PENCE'];
        }

        $prefixes = array_values(array_filter(array_map(
            fn ($p) => strtoupper(trim((string) $p)),
            (array) ($payload['postcode_prefixes'] ?? [])
        )));

        $now = now();
        $zoneId = DB::table('delivery_zones')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'zone_code' => strtoupper(trim((string) ($payload['zone_code'] ?? ('ZN-' . substr((string) Str::ulid(), -5))))),
            'name' => trim((string) ($payload['name'] ?? 'New Delivery Zone')),
            'match_type' => strtoupper((string) ($payload['match_type'] ?? 'POSTCODE_PREFIX')),
            'postcode_prefixes_json' => json_encode($prefixes),
            'delivery_fee_pence' => $fee,
            'min_order_pence' => $minOrder,
            'eta_buffer_min_minutes' => max(0, (int) ($payload['eta_buffer_min_minutes'] ?? 10)),
            'eta_buffer_max_minutes' => max(0, (int) ($payload['eta_buffer_max_minutes'] ?? 15)),
            'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
            'priority' => (int) ($payload['priority'] ?? 10),
            'active' => true,
            'zone_version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('delivery_zone_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'delivery_zone_id' => $zoneId,
            'operation_ulid' => $operationUlid,
            'event_type' => 'ZONE_CREATED',
            'from_version' => null,
            'to_version' => 1,
            'actor_id' => $actorId,
            'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
            'metadata_json' => json_encode(['prefixes' => $prefixes, 'fee_pence' => $fee]),
            'created_at' => $now,
        ]);

        return [
            'status_code' => 201,
            'idempotent_replay' => false,
            'zone' => DB::table('delivery_zones')->where('id', $zoneId)->first(),
        ];
    }

    public function updateZone(int $businessId, int $branchId, int $zoneId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('delivery_zone_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true];
        }

        return DB::transaction(function () use ($businessId, $branchId, $zoneId, $payload, $actorId, $operationUlid) {
            $zone = DB::table('delivery_zones')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $zoneId)
                ->lockForUpdate()
                ->first();

            if (! $zone) {
                return ['status_code' => 404, 'error' => 'ZONE_NOT_FOUND'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $zone->zone_version) {
                return ['status_code' => 409, 'error' => 'STALE_ZONE_VERSION', 'message' => 'Zone was updated elsewhere.'];
            }

            $newVer = ((int) $zone->zone_version) + 1;
            $now = now();

            DB::table('delivery_zones')->where('id', $zoneId)->update([
                'delivery_fee_pence' => isset($payload['delivery_fee_pence']) ? max(0, (int) $payload['delivery_fee_pence']) : $zone->delivery_fee_pence,
                'min_order_pence' => isset($payload['min_order_pence']) ? max(0, (int) $payload['min_order_pence']) : $zone->min_order_pence,
                'active' => isset($payload['active']) ? (bool) $payload['active'] : $zone->active,
                'zone_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('delivery_zone_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'delivery_zone_id' => $zoneId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'ZONE_UPDATED',
                'from_version' => (int) $zone->zone_version,
                'to_version' => $newVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => null,
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'zone' => DB::table('delivery_zones')->where('id', $zoneId)->first(),
            ];
        });
    }

    public function updateSettings(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $this->ensureDefaults($businessId, $branchId);
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('delivery_zone_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true];
        }

        return DB::transaction(function () use ($businessId, $branchId, $payload, $actorId, $operationUlid) {
            $settings = DB::table('delivery_branch_settings')
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->first();

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $settings->settings_version) {
                return ['status_code' => 409, 'error' => 'STALE_SETTINGS_VERSION'];
            }

            $newVer = ((int) $settings->settings_version) + 1;
            $now = now();
            $enabled = isset($payload['delivery_enabled']) ? (bool) $payload['delivery_enabled'] : (bool) $settings->delivery_enabled;

            DB::table('delivery_branch_settings')->where('id', $settings->id)->update([
                'delivery_enabled' => $enabled,
                'pause_reason_code' => $enabled ? null : ($payload['pause_reason_code'] ?? 'OPERATOR_PAUSED'),
                'settings_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('delivery_zone_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'delivery_zone_id' => null,
                'operation_ulid' => $operationUlid,
                'event_type' => $enabled ? 'DELIVERY_RESUMED' : 'DELIVERY_PAUSED',
                'from_version' => (int) $settings->settings_version,
                'to_version' => $newVer,
                'actor_id' => $actorId,
                'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
                'metadata_json' => json_encode(['delivery_enabled' => $enabled]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'idempotent_replay' => false,
                'settings' => DB::table('delivery_branch_settings')->where('id', $settings->id)->first(),
            ];
        });
    }

    public function evaluateEligibility(int $businessId, int $branchId, array $payload): array
    {
        $this->ensureDefaults($businessId, $branchId);

        $settings = DB::table('delivery_branch_settings')->where('branch_id', $branchId)->first();
        if ($settings && ! $settings->delivery_enabled) {
            return [
                'status_code' => 422,
                'eligible' => false,
                'error' => 'DELIVERY_PAUSED',
                'message' => 'Delivery is currently paused for this branch.',
            ];
        }

        $postcode = strtoupper(preg_replace('/\s+/', ' ', trim((string) ($payload['postcode'] ?? ''))));
        $cartTotalPence = max(0, (int) ($payload['cart_total_pence'] ?? 0));

        $zones = DB::table('delivery_zones')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('active', true)
            ->orderBy('priority')
            ->get();

        $matched = null;
        foreach ($zones as $zone) {
            $prefixes = $zone->postcode_prefixes_json ? json_decode($zone->postcode_prefixes_json, true) : [];
            foreach ($prefixes as $prefix) {
                $normPrefix = strtoupper(trim((string) $prefix));
                if ($normPrefix !== '' && str_starts_with($postcode, $normPrefix)) {
                    $matched = $zone;
                    break 2;
                }
            }
        }

        if (! $matched) {
            return [
                'status_code' => 422,
                'eligible' => false,
                'error' => 'OUT_OF_DELIVERY_AREA',
                'message' => "Postcode {$postcode} is outside all active delivery zones.",
            ];
        }

        $minOrder = (int) ($settings->override_min_order_pence ?? $matched->min_order_pence);
        $fee = (int) ($settings->override_fee_pence ?? $matched->delivery_fee_pence);

        if ($cartTotalPence < $minOrder) {
            return [
                'status_code' => 422,
                'eligible' => false,
                'error' => 'MIN_ORDER_NOT_MET',
                'message' => "Minimum order is £" . number_format($minOrder / 100, 2) . '.',
                'min_order_pence' => $minOrder,
            ];
        }

        return [
            'status_code' => 200,
            'eligible' => true,
            'zone_code' => $matched->zone_code,
            'zone_name' => $matched->name,
            'delivery_fee_pence' => $fee,
            'min_order_pence' => $minOrder,
            'eta_buffer_min_minutes' => (int) $matched->eta_buffer_min_minutes,
            'eta_buffer_max_minutes' => (int) $matched->eta_buffer_max_minutes,
            'calibration_status' => $matched->calibration_status,
        ];
    }
}
