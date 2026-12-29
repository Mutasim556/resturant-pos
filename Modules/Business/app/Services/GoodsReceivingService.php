<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GoodsReceivingService
{
    public function getGrnsState(int $businessId, int $branchId): array
    {
        app(InventoryLedgerService::class)->ensureDefaults($businessId, $branchId);

        $grns = DB::table('goods_received_notes as g')
            ->leftJoin('purchase_orders as po', 'po.id', '=', 'g.purchase_order_id')
            ->select('g.*', 'po.po_number')
            ->where('g.business_id', $businessId)
            ->where('g.branch_id', $branchId)
            ->orderByDesc('g.id')
            ->get()
            ->all();

        $approvedPos = DB::table('purchase_orders')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->whereIn('status', ['APPROVED', 'PARTIALLY_RECEIVED'])
            ->orderByDesc('id')
            ->get()
            ->map(function ($po) {
                $po->lines = DB::table('purchase_order_lines')->where('purchase_order_id', $po->id)->get()->all();
                return $po;
            })
            ->all();

        $locations = DB::table('stock_locations')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('active', true)
            ->get()
            ->all();

        $audits = DB::table('grn_audits')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->all();

        return [
            'grns' => $grns,
            'approved_pos' => $approvedPos,
            'locations' => $locations,
            'audits' => $audits,
        ];
    }

    public function receivePo(int $businessId, int $branchId, int $poId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('goods_received_notes')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'grn' => $existing];
        }

        $today = now('Europe/London')->toDateString();
        $lines = (array) ($payload['lines'] ?? []);
        foreach ($lines as $line) {
            $expiry = $line['expiry_date'] ?? null;
            if ($expiry && $expiry < $today && (int) ($line['qty_accepted'] ?? 0) > 0) {
                return ['status_code' => 422, 'error' => 'EXPIRED_BATCH_REJECTED', 'message' => 'Cannot accept expired batch.'];
            }
        }

        return DB::transaction(function () use ($businessId, $branchId, $poId, $payload, $lines, $actorId, $operationUlid) {
            $po = DB::table('purchase_orders')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $poId)
                ->lockForUpdate()
                ->first();

            if (! $po) {
                return ['status_code' => 404, 'error' => 'PO_NOT_FOUND'];
            }

            if (! in_array($po->status, ['APPROVED', 'PARTIALLY_RECEIVED'], true)) {
                return ['status_code' => 422, 'error' => 'PO_NOT_RECEIVABLE', 'message' => "Cannot receive PO in status {$po->status}."];
            }

            if (isset($payload['expected_po_version']) && (int) $payload['expected_po_version'] !== (int) $po->po_version) {
                return ['status_code' => 409, 'error' => 'STALE_PO_VERSION'];
            }

            $locationId = (int) ($payload['stock_location_id'] ?? 1);
            $now = now();
            $grnNumber = 'GRN-' . now('Europe/London')->format('Ymd') . '-' . strtoupper(substr((string) Str::ulid(), -4));
            $hasDiscrepancy = false;

            $grnId = DB::table('goods_received_notes')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'purchase_order_id' => $poId,
                'stock_location_id' => $locationId,
                'grn_number' => $grnNumber,
                'status' => 'POSTED_DEV',
                'discrepancy_flag' => false,
                'received_by_id' => $actorId,
                'received_at' => $now,
                'operation_ulid' => $operationUlid,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $ledgerService = app(InventoryLedgerService::class);
            foreach ($lines as $idx => $line) {
                $accepted = max(0, (int) ($line['qty_accepted'] ?? 0));
                $damaged = max(0, (int) ($line['qty_damaged'] ?? 0));
                $short = max(0, (int) ($line['qty_short'] ?? 0));
                $over = max(0, (int) ($line['qty_over'] ?? 0));
                if ($damaged > 0 || $short > 0 || $over > 0) {
                    $hasDiscrepancy = true;
                }

                DB::table('grn_lines')->insert([
                    'ulid' => (string) Str::ulid(),
                    'grn_id' => $grnId,
                    'purchase_order_line_id' => (int) ($line['purchase_order_line_id'] ?? 0),
                    'ingredient_id' => (int) ($line['ingredient_id'] ?? 0),
                    'unit_code' => (string) ($line['unit_code'] ?? 'kg'),
                    'qty_accepted' => $accepted,
                    'qty_damaged' => $damaged,
                    'qty_short' => $short,
                    'qty_over' => $over,
                    'batch_code' => $line['batch_code'] ?? null,
                    'expiry_date' => $line['expiry_date'] ?? null,
                    'unit_cost_pence' => (int) ($line['unit_cost_pence'] ?? 0),
                    'discrepancy_reason_code' => $line['discrepancy_reason_code'] ?? null,
                    'discrepancy_note' => $line['discrepancy_note'] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($accepted > 0) {
                    $ledgerService->recordEntry($businessId, $branchId, [
                        'stock_location_id' => $locationId,
                        'ingredient_id' => (int) ($line['ingredient_id'] ?? 0),
                        'entry_type' => 'RECEIPT_IN_DEV',
                        'qty_input' => $accepted,
                        'unit_input' => (string) ($line['unit_code'] ?? 'kg'),
                        'unit_cost_pence' => (int) ($line['unit_cost_pence'] ?? 0),
                        'reason_code' => 'GRN_' . $grnNumber,
                        'operation_ulid' => $operationUlid . '_line_' . $idx,
                    ], $actorId);
                }
            }

            if ($hasDiscrepancy) {
                DB::table('goods_received_notes')->where('id', $grnId)->update(['discrepancy_flag' => true]);
            }

            $newPoStatus = ! empty($payload['mark_fully_received']) ? 'RECEIVED' : ($hasDiscrepancy ? 'PARTIALLY_RECEIVED' : 'RECEIVED');
            DB::table('purchase_orders')->where('id', $poId)->update([
                'status' => $newPoStatus,
                'po_version' => ((int) $po->po_version) + 1,
                'updated_at' => $now,
            ]);

            DB::table('grn_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'grn_id' => $grnId,
                'purchase_order_id' => $poId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'GRN_POSTED_DEV',
                'actor_id' => $actorId,
                'metadata_json' => json_encode(['po_status' => $newPoStatus, 'discrepancy' => $hasDiscrepancy]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 201,
                'idempotent_replay' => false,
                'grn' => DB::table('goods_received_notes')->where('id', $grnId)->first(),
                'po_status' => $newPoStatus,
            ];
        });
    }
}
