<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryReconciliationService
{
    public function transferStock(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $fromLocId = (int) ($payload['from_location_id'] ?? 0);
        $toLocId = (int) ($payload['to_location_id'] ?? 0);
        if ($fromLocId <= 0 || $toLocId <= 0 || $fromLocId === $toLocId) {
            return ['status_code' => 422, 'error' => 'SAME_LOCATION_TRANSFER'];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('inventory_ledger_entries')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid . '_out')->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true];
        }

        $ingredientId = (int) ($payload['ingredient_id'] ?? 0);
        $qtyBase = abs((int) ($payload['qty_base'] ?? 0));
        if ($qtyBase <= 0) {
            return ['status_code' => 422, 'error' => 'INVALID_QTY'];
        }

        return DB::transaction(function () use ($businessId, $branchId, $fromLocId, $toLocId, $ingredientId, $qtyBase, $operationUlid, $actorId) {
            $sourceBalance = (int) DB::table('inventory_ledger_entries')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('stock_location_id', $fromLocId)
                ->where('ingredient_id', $ingredientId)
                ->sum('qty_delta_base');

            if ($sourceBalance < $qtyBase) {
                return ['status_code' => 422, 'error' => 'INSUFFICIENT_STOCK'];
            }

            $now = now();
            DB::table('inventory_ledger_entries')->insert([
                [
                    'ulid' => (string) Str::ulid(),
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'stock_location_id' => $fromLocId,
                    'ingredient_id' => $ingredientId,
                    'entry_type' => 'TRANSFER_OUT',
                    'qty_delta_base' => -$qtyBase,
                    'valuation_status' => 'DRAFT_VALUATION_DEV',
                    'reason_code' => 'INTER_LOCATION_TRANSFER',
                    'operation_ulid' => $operationUlid . '_out',
                    'actor_id' => $actorId,
                    'created_at' => $now,
                ],
                [
                    'ulid' => (string) Str::ulid(),
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'stock_location_id' => $toLocId,
                    'ingredient_id' => $ingredientId,
                    'entry_type' => 'TRANSFER_IN',
                    'qty_delta_base' => $qtyBase,
                    'valuation_status' => 'DRAFT_VALUATION_DEV',
                    'reason_code' => 'INTER_LOCATION_TRANSFER',
                    'operation_ulid' => $operationUlid . '_in',
                    'actor_id' => $actorId,
                    'created_at' => $now,
                ],
            ]);

            DB::table('stock_reconciliation_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'reference_ulid' => $operationUlid,
                'event_type' => 'TRANSFER_POSTED',
                'actor_id' => $actorId,
                'metadata_json' => json_encode(['from' => $fromLocId, 'to' => $toLocId, 'qty_base' => $qtyBase]),
                'created_at' => $now,
            ]);

            return ['status_code' => 201, 'idempotent_replay' => false, 'qty_base' => $qtyBase];
        });
    }

    public function recordWastage(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        if ($reasonCode === '') {
            return ['status_code' => 422, 'error' => 'REASON_CODE_REQUIRED'];
        }

        return app(InventoryLedgerService::class)->recordEntry($businessId, $branchId, [
            ...$payload,
            'entry_type' => 'WASTE_DEV',
            'reason_code' => $reasonCode,
        ], $actorId);
    }

    public function getStocktakesState(int $businessId, int $branchId): array
    {
        app(InventoryLedgerService::class)->ensureDefaults($businessId, $branchId);

        $sessions = DB::table('stocktake_sessions')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->get()
            ->map(function ($s) {
                $lines = DB::table('stocktake_lines')->where('stocktake_session_id', $s->id)->get()->map(function ($l) use ($s) {
                    if ($s->mode === 'BLIND' && $s->status === 'OPEN') {
                        unset($l->system_qty_base);
                    }
                    return $l;
                })->all();
                $s->lines = $lines;
                return $s;
            })
            ->all();

        $locations = DB::table('stock_locations')->where('business_id', $businessId)->where('branch_id', $branchId)->get()->all();
        $ingredients = DB::table('inventory_ingredients')->where('business_id', $businessId)->where('branch_id', $branchId)->get()->all();
        $audits = DB::table('stock_reconciliation_audits')->where('business_id', $businessId)->where('branch_id', $branchId)->orderByDesc('id')->limit(30)->get()->all();

        return [
            'sessions' => $sessions,
            'locations' => $locations,
            'ingredients' => $ingredients,
            'audits' => $audits,
        ];
    }

    public function createStocktake(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('stocktake_sessions')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->first();
        if ($existing) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'session' => $existing];
        }

        $now = now();
        $id = DB::table('stocktake_sessions')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'stock_location_id' => (int) ($payload['stock_location_id'] ?? 1),
            'session_code' => 'STK-' . strtoupper(substr((string) Str::ulid(), -5)),
            'mode' => strtoupper((string) ($payload['mode'] ?? 'BLIND')),
            'status' => 'OPEN',
            'session_version' => 1,
            'operation_ulid' => $operationUlid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['status_code' => 201, 'idempotent_replay' => false, 'session' => DB::table('stocktake_sessions')->where('id', $id)->first()];
    }

    public function submitStocktake(int $businessId, int $branchId, int $sessionId, array $payload, ?int $actorId = null): array
    {
        $thresholdBps = (int) ($payload['variance_threshold_bps'] ?? 200);
        $counts = (array) ($payload['counts'] ?? []);

        return DB::transaction(function () use ($businessId, $branchId, $sessionId, $thresholdBps, $counts, $actorId) {
            $session = DB::table('stocktake_sessions')->where('business_id', $businessId)->where('branch_id', $branchId)->where('id', $sessionId)->lockForUpdate()->first();
            if (! $session) {
                return ['status_code' => 404, 'error' => 'SESSION_NOT_FOUND'];
            }

            $now = now();
            $anyBreach = false;
            foreach ($counts as $c) {
                $ingId = (int) ($c['ingredient_id'] ?? 0);
                $counted = (int) ($c['counted_qty_base'] ?? 0);
                $system = (int) DB::table('inventory_ledger_entries')
                    ->where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->where('stock_location_id', $session->stock_location_id)
                    ->where('ingredient_id', $ingId)
                    ->sum('qty_delta_base');

                $variance = $counted - $system;
                $bps = $system > 0 ? (int) round((abs($variance) * 10000) / $system) : ($variance !== 0 ? 10000 : 0);
                $breached = $bps > $thresholdBps;
                if ($breached) {
                    $anyBreach = true;
                }

                DB::table('stocktake_lines')->insert([
                    'ulid' => (string) Str::ulid(),
                    'stocktake_session_id' => $sessionId,
                    'ingredient_id' => $ingId,
                    'system_qty_base' => $system,
                    'counted_qty_base' => $counted,
                    'variance_qty_base' => $variance,
                    'variance_bps' => $bps,
                    'threshold_breached' => $breached,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('stocktake_sessions')->where('id', $sessionId)->update([
                'status' => 'SUBMITTED',
                'submitted_by_id' => $actorId,
                'session_version' => ((int) $session->session_version) + 1,
                'updated_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'threshold_breached' => $anyBreach,
                'session' => DB::table('stocktake_sessions')->where('id', $sessionId)->first(),
            ];
        });
    }

    public function approveVariance(int $businessId, int $branchId, int $sessionId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('stock_reconciliation_audits')->where('branch_id', $branchId)->where('reference_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'session' => DB::table('stocktake_sessions')->where('id', $sessionId)->first()];
        }

        return DB::transaction(function () use ($businessId, $branchId, $sessionId, $payload, $actorId, $operationUlid) {
            $session = DB::table('stocktake_sessions')->where('business_id', $businessId)->where('branch_id', $branchId)->where('id', $sessionId)->lockForUpdate()->first();
            if (! $session) {
                return ['status_code' => 404, 'error' => 'SESSION_NOT_FOUND'];
            }

            if ($actorId !== null && $session->submitted_by_id !== null && (int) $session->submitted_by_id === $actorId) {
                return ['status_code' => 403, 'error' => 'SELF_APPROVAL_FORBIDDEN'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $session->session_version) {
                return ['status_code' => 409, 'error' => 'STALE_SESSION_VERSION'];
            }

            $now = now();
            $lines = DB::table('stocktake_lines')->where('stocktake_session_id', $sessionId)->get();
            foreach ($lines as $idx => $line) {
                if ((int) $line->variance_qty_base !== 0) {
                    DB::table('inventory_ledger_entries')->insert([
                        'ulid' => (string) Str::ulid(),
                        'business_id' => $businessId,
                        'branch_id' => $branchId,
                        'stock_location_id' => $session->stock_location_id,
                        'ingredient_id' => $line->ingredient_id,
                        'entry_type' => 'VARIANCE_ADJ_DEV',
                        'qty_delta_base' => (int) $line->variance_qty_base,
                        'valuation_status' => 'DRAFT_VALUATION_DEV',
                        'reason_code' => 'STOCKTAKE_VARIANCE_APPROVED',
                        'operation_ulid' => $operationUlid . '_adj_' . $idx,
                        'actor_id' => $actorId,
                        'created_at' => $now,
                    ]);
                }
            }

            DB::table('stocktake_sessions')->where('id', $sessionId)->update([
                'status' => 'RECONCILED',
                'approved_by_id' => $actorId,
                'session_version' => ((int) $session->session_version) + 1,
                'updated_at' => $now,
            ]);

            DB::table('stock_reconciliation_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'reference_ulid' => $operationUlid,
                'event_type' => 'VARIANCE_APPROVED',
                'actor_id' => $actorId,
                'metadata_json' => json_encode(['session_id' => $sessionId]),
                'created_at' => $now,
            ]);

            return ['status_code' => 200, 'idempotent_replay' => false, 'session' => DB::table('stocktake_sessions')->where('id', $sessionId)->first()];
        });
    }
}
