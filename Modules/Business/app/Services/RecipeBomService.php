<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecipeBomService
{
    public function getRecipesState(int $businessId, int $branchId): array
    {
        app(InventoryLedgerService::class)->ensureDefaults($businessId, $branchId);

        $boms = DB::table('recipe_boms')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->get()
            ->map(function ($bom) {
                $bom->inherited_allergens_json = $bom->inherited_allergens_json ? json_decode($bom->inherited_allergens_json, true) : [];
                $bom->items = DB::table('recipe_bom_items as rbi')
                    ->leftJoin('inventory_ingredients as ii', 'ii.id', '=', 'rbi.ingredient_id')
                    ->select('rbi.*', 'ii.sku', 'ii.name as ingredient_name', 'ii.base_unit')
                    ->where('rbi.recipe_bom_id', $bom->id)
                    ->get()
                    ->all();
                return $bom;
            })
            ->all();

        $ingredients = DB::table('inventory_ingredients')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('active', true)
            ->orderBy('id')
            ->get()
            ->all();

        $audits = DB::table('recipe_bom_audits')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->all();

        return [
            'boms' => $boms,
            'ingredients' => $ingredients,
            'audits' => $audits,
        ];
    }

    public function createBom(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('recipe_boms')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'bom' => $existing];
        }

        $items = (array) ($payload['items'] ?? []);
        foreach ($items as $item) {
            if ((int) ($item['wastage_bps'] ?? 0) >= 10000) {
                return ['status_code' => 422, 'error' => 'INVALID_WASTAGE_BPS'];
            }
        }

        $menuItemId = (int) ($payload['menu_item_id'] ?? 1);
        $variantId = isset($payload['variant_id']) ? (int) $payload['variant_id'] : null;
        $modifierId = isset($payload['modifier_option_id']) ? (int) $payload['modifier_option_id'] : null;
        $scopeKey = trim((string) ($payload['scope_key'] ?? "item_{$menuItemId}_v" . ($variantId ?? 0) . '_m' . ($modifierId ?? 0) . '_' . substr((string) Str::ulid(), -4)));

        $unresolved = false;
        foreach ($items as $item) {
            $exists = DB::table('inventory_ingredients')
                ->where('branch_id', $branchId)
                ->where('id', (int) ($item['ingredient_id'] ?? 0))
                ->where('active', true)
                ->exists();
            if (! $exists) {
                $unresolved = true;
                break;
            }
        }

        $status = $unresolved ? 'BLOCKED_UNRESOLVED_BOM' : 'READY_DEV';
        $allergens = array_values(array_unique((array) ($payload['inherited_allergens'] ?? [])));
        $hasUnresolvedAllergen = (bool) ($payload['has_unresolved_allergen'] ?? true);
        $now = now();

        $bomId = DB::table('recipe_boms')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'scope_key' => $scopeKey,
            'menu_item_id' => $menuItemId,
            'variant_id' => $variantId,
            'modifier_option_id' => $modifierId,
            'bom_version' => 1,
            'status' => $status,
            'inherited_allergens_json' => json_encode($allergens),
            'has_unresolved_allergen' => $hasUnresolvedAllergen,
            'operation_ulid' => $operationUlid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($items as $item) {
            DB::table('recipe_bom_items')->insert([
                'ulid' => (string) Str::ulid(),
                'recipe_bom_id' => $bomId,
                'ingredient_id' => (int) ($item['ingredient_id'] ?? 0),
                'qty_base' => max(1, (int) ($item['qty_base'] ?? 1)),
                'wastage_bps' => max(0, (int) ($item['wastage_bps'] ?? 0)),
                'optional_flag' => (bool) ($item['optional_flag'] ?? false),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('recipe_bom_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'recipe_bom_id' => $bomId,
            'operation_ulid' => $operationUlid,
            'event_type' => 'BOM_CREATED',
            'from_version' => null,
            'to_version' => 1,
            'actor_id' => $actorId,
            'metadata_json' => json_encode(['status' => $status]),
            'created_at' => $now,
        ]);

        return ['status_code' => 201, 'idempotent_replay' => false, 'bom' => DB::table('recipe_boms')->where('id', $bomId)->first()];
    }

    public function updateBom(int $businessId, int $branchId, int $bomId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('recipe_bom_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'bom' => DB::table('recipe_boms')->where('id', $bomId)->first()];
        }

        return DB::transaction(function () use ($businessId, $branchId, $bomId, $payload, $actorId, $operationUlid) {
            $bom = DB::table('recipe_boms')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $bomId)
                ->lockForUpdate()
                ->first();

            if (! $bom) {
                return ['status_code' => 404, 'error' => 'BOM_NOT_FOUND'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $bom->bom_version) {
                return ['status_code' => 409, 'error' => 'STALE_BOM_VERSION'];
            }

            $newVer = ((int) $bom->bom_version) + 1;
            $now = now();
            DB::table('recipe_boms')->where('id', $bomId)->update([
                'bom_version' => $newVer,
                'updated_at' => $now,
            ]);

            DB::table('recipe_bom_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'recipe_bom_id' => $bomId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'BOM_UPDATED',
                'from_version' => (int) $bom->bom_version,
                'to_version' => $newVer,
                'actor_id' => $actorId,
                'metadata_json' => null,
                'created_at' => $now,
            ]);

            return ['status_code' => 200, 'idempotent_replay' => false, 'bom' => DB::table('recipe_boms')->where('id', $bomId)->first()];
        });
    }

    public function dryRunBom(int $businessId, int $branchId, int $bomId): array
    {
        $bom = DB::table('recipe_boms')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('id', $bomId)
            ->first();

        if (! $bom) {
            return ['status_code' => 404, 'error' => 'BOM_NOT_FOUND'];
        }

        if ($bom->status === 'BLOCKED_UNRESOLVED_BOM') {
            return ['status_code' => 422, 'error' => 'UNRESOLVED_BOM'];
        }

        $items = DB::table('recipe_bom_items')->where('recipe_bom_id', $bomId)->get();
        $requirements = [];
        foreach ($items as $item) {
            $gross = (int) ceil(((int) $item->qty_base * 10000) / max(1, 10000 - (int) $item->wastage_bps));
            $requirements[] = [
                'ingredient_id' => (int) $item->ingredient_id,
                'net_qty_base' => (int) $item->qty_base,
                'wastage_bps' => (int) $item->wastage_bps,
                'gross_qty_base' => $gross,
            ];
        }

        return [
            'status_code' => 200,
            'bom_id' => $bom->id,
            'requirements' => $requirements,
            'inherited_allergens' => $bom->inherited_allergens_json ? json_decode($bom->inherited_allergens_json, true) : [],
            'allergen_status' => $bom->has_unresolved_allergen ? 'UNVERIFIED_ALLERGEN' : 'VERIFIED_DEV',
            'valuation_status' => 'DRAFT_VALUATION_DEV',
        ];
    }
}
