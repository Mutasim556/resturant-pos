<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseOrderService
{
    public function ensureDefaults(int $businessId, int $branchId): void
    {
        app(InventoryLedgerService::class)->ensureDefaults($businessId, $branchId);

        if (DB::table('suppliers')->where('branch_id', $branchId)->exists()) {
            return;
        }

        $now = now();
        DB::table('suppliers')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'supplier_code' => 'SUP-SOTON-01',
            'name' => 'Southampton Poultry & Grill Supplies',
            'payment_terms' => 'NET_14',
            'contact_masked' => '****3301',
            'status' => 'ACTIVE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function getState(int $businessId, int $branchId): array
    {
        $this->ensureDefaults($businessId, $branchId);

        $suppliers = DB::table('suppliers')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderBy('id')
            ->get()
            ->all();

        $pos = DB::table('purchase_orders as po')
            ->leftJoin('suppliers as s', 's.id', '=', 'po.supplier_id')
            ->select('po.*', 's.name as supplier_name', 's.supplier_code')
            ->where('po.business_id', $businessId)
            ->where('po.branch_id', $branchId)
            ->orderByDesc('po.id')
            ->get()
            ->map(function ($po) {
                $po->lines = DB::table('purchase_order_lines as pol')
                    ->leftJoin('inventory_ingredients as ii', 'ii.id', '=', 'pol.ingredient_id')
                    ->select('pol.*', 'ii.sku', 'ii.name as ingredient_name')
                    ->where('pol.purchase_order_id', $po->id)
                    ->get()
                    ->all();
                return $po;
            })
            ->all();

        $ingredients = DB::table('inventory_ingredients')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('active', true)
            ->orderBy('id')
            ->get()
            ->all();

        $audits = DB::table('purchase_order_audits')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->all();

        return [
            'suppliers' => $suppliers,
            'purchase_orders' => $pos,
            'ingredients' => $ingredients,
            'audits' => $audits,
        ];
    }

    public function createPo(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('purchase_orders')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'po' => $existing];
        }

        $supplierId = (int) ($payload['supplier_id'] ?? 0);
        $lines = (array) ($payload['lines'] ?? []);
        $subtotal = 0;
        foreach ($lines as $line) {
            $subtotal += max(1, (int) ($line['qty_ordered'] ?? 1)) * max(0, (int) ($line['unit_cost_pence'] ?? 0));
        }

        $now = now();
        $poNumber = 'PO-' . now('Europe/London')->format('Ymd') . '-' . strtoupper(substr((string) Str::ulid(), -4));

        $poId = DB::table('purchase_orders')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'supplier_id' => $supplierId,
            'po_number' => $poNumber,
            'status' => 'DRAFT',
            'subtotal_pence' => $subtotal,
            'total_pence' => $subtotal,
            'po_version' => 1,
            'operation_ulid' => $operationUlid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($lines as $line) {
            $qty = max(1, (int) ($line['qty_ordered'] ?? 1));
            $cost = max(0, (int) ($line['unit_cost_pence'] ?? 0));
            DB::table('purchase_order_lines')->insert([
                'ulid' => (string) Str::ulid(),
                'purchase_order_id' => $poId,
                'ingredient_id' => (int) ($line['ingredient_id'] ?? 0),
                'unit_code' => (string) ($line['unit_code'] ?? 'kg'),
                'qty_ordered' => $qty,
                'unit_cost_pence' => $cost,
                'line_total_pence' => $qty * $cost,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('purchase_order_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'purchase_order_id' => $poId,
            'operation_ulid' => $operationUlid,
            'event_type' => 'PO_CREATED',
            'from_status' => null,
            'to_status' => 'DRAFT',
            'actor_id' => $actorId,
            'metadata_json' => json_encode(['subtotal_pence' => $subtotal]),
            'created_at' => $now,
        ]);

        return ['status_code' => 201, 'idempotent_replay' => false, 'po' => DB::table('purchase_orders')->where('id', $poId)->first()];
    }

    public function submitPo(int $businessId, int $branchId, int $poId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('purchase_order_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'po' => DB::table('purchase_orders')->where('id', $poId)->first()];
        }

        return DB::transaction(function () use ($businessId, $branchId, $poId, $actorId, $operationUlid) {
            $po = DB::table('purchase_orders')->where('business_id', $businessId)->where('branch_id', $branchId)->where('id', $poId)->lockForUpdate()->first();
            if (! $po) {
                return ['status_code' => 404, 'error' => 'PO_NOT_FOUND'];
            }

            $now = now();
            DB::table('purchase_orders')->where('id', $poId)->update([
                'status' => 'SUBMITTED',
                'submitted_by_id' => $actorId,
                'po_version' => ((int) $po->po_version) + 1,
                'updated_at' => $now,
            ]);

            DB::table('purchase_order_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'purchase_order_id' => $poId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'PO_SUBMITTED',
                'from_status' => $po->status,
                'to_status' => 'SUBMITTED',
                'actor_id' => $actorId,
                'created_at' => $now,
            ]);

            return ['status_code' => 200, 'idempotent_replay' => false, 'po' => DB::table('purchase_orders')->where('id', $poId)->first()];
        });
    }

    public function approvePo(int $businessId, int $branchId, int $poId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('purchase_order_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'po' => DB::table('purchase_orders')->where('id', $poId)->first()];
        }

        return DB::transaction(function () use ($businessId, $branchId, $poId, $payload, $actorId, $operationUlid) {
            $po = DB::table('purchase_orders')->where('business_id', $businessId)->where('branch_id', $branchId)->where('id', $poId)->lockForUpdate()->first();
            if (! $po) {
                return ['status_code' => 404, 'error' => 'PO_NOT_FOUND'];
            }

            if ($actorId !== null && $po->submitted_by_id !== null && (int) $po->submitted_by_id === $actorId) {
                return ['status_code' => 403, 'error' => 'SELF_APPROVAL_FORBIDDEN', 'message' => 'Submitter cannot approve their own PO.'];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $po->po_version) {
                return ['status_code' => 409, 'error' => 'STALE_PO_VERSION'];
            }

            $now = now();
            DB::table('purchase_orders')->where('id', $poId)->update([
                'status' => 'APPROVED',
                'approved_by_id' => $actorId,
                'po_version' => ((int) $po->po_version) + 1,
                'updated_at' => $now,
            ]);

            DB::table('purchase_order_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'purchase_order_id' => $poId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'PO_APPROVED_DEV_STUB',
                'from_status' => $po->status,
                'to_status' => 'APPROVED',
                'actor_id' => $actorId,
                'metadata_json' => json_encode(['dispatch_status' => 'QUEUED_DEV_STUB']),
                'created_at' => $now,
            ]);

            return ['status_code' => 200, 'idempotent_replay' => false, 'po' => DB::table('purchase_orders')->where('id', $poId)->first()];
        });
    }

    public function cancelPo(int $businessId, int $branchId, int $poId, array $payload, ?int $actorId = null): array
    {
        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        if ($reasonCode === '') {
            return ['status_code' => 422, 'error' => 'REASON_CODE_REQUIRED'];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        if (DB::table('purchase_order_audits')->where('branch_id', $branchId)->where('operation_ulid', $operationUlid)->exists()) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'po' => DB::table('purchase_orders')->where('id', $poId)->first()];
        }

        return DB::transaction(function () use ($businessId, $branchId, $poId, $reasonCode, $actorId, $operationUlid) {
            $po = DB::table('purchase_orders')->where('business_id', $businessId)->where('branch_id', $branchId)->where('id', $poId)->lockForUpdate()->first();
            if (! $po) {
                return ['status_code' => 404, 'error' => 'PO_NOT_FOUND'];
            }

            if ($po->status === 'RECEIVED') {
                return ['status_code' => 422, 'error' => 'CANNOT_CANCEL_RECEIVED'];
            }

            $now = now();
            DB::table('purchase_orders')->where('id', $poId)->update([
                'status' => 'CANCELLED',
                'cancel_reason_code' => $reasonCode,
                'po_version' => ((int) $po->po_version) + 1,
                'updated_at' => $now,
            ]);

            DB::table('purchase_order_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'purchase_order_id' => $poId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'PO_CANCELLED',
                'from_status' => $po->status,
                'to_status' => 'CANCELLED',
                'actor_id' => $actorId,
                'metadata_json' => json_encode(['reason_code' => $reasonCode]),
                'created_at' => $now,
            ]);

            return ['status_code' => 200, 'idempotent_replay' => false, 'po' => DB::table('purchase_orders')->where('id', $poId)->first()];
        });
    }
}
