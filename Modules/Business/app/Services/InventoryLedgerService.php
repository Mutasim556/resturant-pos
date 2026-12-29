<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryLedgerService
{
    public function ensureDefaults(int $businessId, int $branchId): void
    {
        $now = now();

        if (! DB::table('stock_locations')->where('branch_id', $branchId)->exists()) {
            DB::table('stock_locations')->insert([
                [
                    'ulid' => (string) Str::ulid(),
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'location_code' => 'LOC-CHILLER-01',
                    'name' => 'Main Chiller',
                    'location_type' => 'CHILLER',
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'ulid' => (string) Str::ulid(),
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'location_code' => 'LOC-STORE-01',
                    'name' => 'Dry Store',
                    'location_type' => 'STORE',
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (! DB::table('inventory_ingredients')->where('branch_id', $branchId)->exists()) {
            DB::table('inventory_ingredients')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'sku' => 'ING-CHK-BRST',
                'name' => 'Chicken Breast',
                'dimension' => 'MASS',
                'base_unit' => 'g',
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function getLedgerState(int $businessId, int $branchId): array
    {
        $this->ensureDefaults($businessId, $branchId);

        $locations = DB::table('stock_locations')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('active', true)
            ->orderBy('id')
            ->get()
            ->all();

        $balances = DB::table('inventory_ledger_entries')
            ->select('ingredient_id', DB::raw('SUM(qty_delta_base) as balance_base'))
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->groupBy('ingredient_id')
            ->pluck('balance_base', 'ingredient_id');

        $ingredients = DB::table('inventory_ingredients')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('active', true)
            ->orderBy('id')
            ->get()
            ->map(function ($ing) use ($balances) {
                $ing->balance_base = (int) ($balances[$ing->id] ?? 0);
                return $ing;
            })
            ->all();

        $entries = DB::table('inventory_ledger_entries as ile')
            ->leftJoin('stock_locations as sl', 'sl.id', '=', 'ile.stock_location_id')
            ->leftJoin('inventory_ingredients as ii', 'ii.id', '=', 'ile.ingredient_id')
            ->select('ile.*', 'sl.location_code', 'ii.sku', 'ii.name as ingredient_name', 'ii.base_unit')
            ->where('ile.business_id', $businessId)
            ->where('ile.branch_id', $branchId)
            ->orderByDesc('ile.id')
            ->limit(40)
            ->get()
            ->all();

        return [
            'locations' => $locations,
            'ingredients' => $ingredients,
            'entries' => $entries,
            'valuation_status' => 'DRAFT_VALUATION_DEV',
        ];
    }

    public function createIngredient(int $businessId, int $branchId, array $payload): array
    {
        $sku = strtoupper(trim((string) ($payload['sku'] ?? '')));
        $name = trim((string) ($payload['name'] ?? ''));
        if ($sku === '' || $name === '') {
            return ['status_code' => 422, 'error' => 'SKU_AND_NAME_REQUIRED'];
        }

        $now = now();
        $id = DB::table('inventory_ingredients')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'sku' => $sku,
            'name' => $name,
            'dimension' => strtoupper((string) ($payload['dimension'] ?? 'MASS')),
            'base_unit' => strtolower((string) ($payload['base_unit'] ?? 'g')),
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['status_code' => 201, 'ingredient' => DB::table('inventory_ingredients')->where('id', $id)->first()];
    }

    public function convertToBase(float $qty, string $fromUnit, string $toUnit, string $dimension): array
    {
        $from = strtolower(trim($fromUnit));
        $to = strtolower(trim($toUnit));
        $dim = strtoupper(trim($dimension));

        $unitMap = [
            'MASS' => ['g' => 1, 'kg' => 1000],
            'VOLUME' => ['ml' => 1, 'l' => 1000],
            'COUNT' => ['each' => 1],
        ];

        if (! isset($unitMap[$dim][$from]) || ! isset($unitMap[$dim][$to])) {
            return ['ok' => false, 'status_code' => 422, 'error' => 'INCOMPATIBLE_UNIT_DIMENSION'];
        }

        $baseQty = (int) round(($qty * $unitMap[$dim][$from]) / $unitMap[$dim][$to]);

        return ['ok' => true, 'qty_base' => $baseQty];
    }

    public function recordEntry(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('inventory_ledger_entries')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'entry' => $existing];
        }

        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        if ($reasonCode === '') {
            return ['status_code' => 422, 'error' => 'REASON_CODE_REQUIRED'];
        }

        $ingredientId = (int) ($payload['ingredient_id'] ?? 0);
        $locationId = (int) ($payload['stock_location_id'] ?? 0);
        $ingredient = DB::table('inventory_ingredients')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('id', $ingredientId)
            ->first();

        if (! $ingredient) {
            return ['status_code' => 404, 'error' => 'INGREDIENT_NOT_FOUND'];
        }

        $entryType = strtoupper(trim((string) ($payload['entry_type'] ?? 'OPENING_DEV')));
        $qtyInput = (float) ($payload['qty_input'] ?? 0);
        $unitInput = (string) ($payload['unit_input'] ?? $ingredient->base_unit);

        $conv = $this->convertToBase(abs($qtyInput), $unitInput, $ingredient->base_unit, $ingredient->dimension);
        if (! $conv['ok']) {
            return $conv;
        }

        $delta = $conv['qty_base'];
        if (in_array($entryType, ['ADJUSTMENT_OUT', 'TRANSFER_OUT', 'WASTE_DEV'], true) || $qtyInput < 0) {
            $delta = -abs($delta);
        }

        $now = now();
        $id = DB::table('inventory_ledger_entries')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'stock_location_id' => $locationId,
            'ingredient_id' => $ingredientId,
            'entry_type' => $entryType,
            'qty_delta_base' => $delta,
            'unit_cost_pence' => isset($payload['unit_cost_pence']) ? (int) $payload['unit_cost_pence'] : null,
            'valuation_status' => 'DRAFT_VALUATION_DEV',
            'reason_code' => $reasonCode,
            'operation_ulid' => $operationUlid,
            'actor_id' => $actorId,
            'device_id' => (string) ($payload['device_id'] ?? 'pos-browser'),
            'created_at' => $now,
        ]);

        return [
            'status_code' => 201,
            'idempotent_replay' => false,
            'entry' => DB::table('inventory_ledger_entries')->where('id', $id)->first(),
        ];
    }
}
