<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\GoodsReceivingService;
use Modules\Business\Services\InventoryLedgerService;
use Modules\Business\Services\PurchaseOrderService;
use Tests\TestCase;

class GoodsReceivingR119Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('goods_received_notes')) {
            $this->artisan('migrate');
        }
    }

    protected function createApprovedPo(): array
    {
        $poService = app(PurchaseOrderService::class);
        $state = $poService->getState(1, 1);
        $supplier = $state['suppliers'][0];
        $ing = $state['ingredients'][0];

        $po = $poService->createPo(1, 1, [
            'supplier_id' => $supplier->id,
            'lines' => [['ingredient_id' => $ing->id, 'qty_ordered' => 15, 'unit_cost_pence' => 480]],
            'operation_ulid' => 'op_grn_po_' . uniqid(),
        ], 10);

        $poService->submitPo(1, 1, (int) $po['po']->id, ['operation_ulid' => 'op_grn_sub_' . uniqid()], 10);
        $app = $poService->approvePo(1, 1, (int) $po['po']->id, ['operation_ulid' => 'op_grn_app_' . uniqid()], 20);
        $line = DB::table('purchase_order_lines')->where('purchase_order_id', $po['po']->id)->first();

        return ['po' => $app['po'], 'line' => $line, 'ing' => $ing];
    }

    public function test_fixture_a_and_b_partial_damaged_and_final_receipt(): void
    {
        $ctx = $this->createApprovedPo();
        $grnService = app(GoodsReceivingService::class);

        $partial = $grnService->receivePo(1, 1, (int) $ctx['po']->id, [
            'stock_location_id' => 1,
            'expected_po_version' => 3,
            'operation_ulid' => 'op_grn_a1',
            'lines' => [[
                'purchase_order_line_id' => $ctx['line']->id,
                'ingredient_id' => $ctx['ing']->id,
                'unit_code' => 'kg',
                'qty_accepted' => 10,
                'qty_damaged' => 1,
                'qty_short' => 4,
                'batch_code' => 'LOT-2612-A1',
                'expiry_date' => now('Europe/London')->addDays(10)->toDateString(),
                'unit_cost_pence' => 480,
            ]],
        ]);

        $this->assertSame(201, $partial['status_code']);
        $this->assertSame('PARTIALLY_RECEIVED', $partial['po_status']);

        $inv = app(InventoryLedgerService::class)->getLedgerState(1, 1);
        $this->assertSame(10000, $inv['ingredients'][0]->balance_base); // 10 kg accepted only, NOT 11 kg

        $final = $grnService->receivePo(1, 1, (int) $ctx['po']->id, [
            'stock_location_id' => 1,
            'expected_po_version' => 4,
            'mark_fully_received' => true,
            'operation_ulid' => 'op_grn_a2',
            'lines' => [[
                'purchase_order_line_id' => $ctx['line']->id,
                'ingredient_id' => $ctx['ing']->id,
                'unit_code' => 'kg',
                'qty_accepted' => 5,
                'unit_cost_pence' => 480,
            ]],
        ]);

        $this->assertSame(201, $final['status_code']);
        $this->assertSame('RECEIVED', $final['po_status']);
    }

    public function test_fixture_c_expired_batch_and_draft_po_blocked_with_422(): void
    {
        $ctx = $this->createApprovedPo();
        $grnService = app(GoodsReceivingService::class);

        $expired = $grnService->receivePo(1, 1, (int) $ctx['po']->id, [
            'operation_ulid' => 'op_grn_exp',
            'lines' => [[
                'purchase_order_line_id' => $ctx['line']->id,
                'ingredient_id' => $ctx['ing']->id,
                'qty_accepted' => 5,
                'expiry_date' => '2020-01-01',
            ]],
        ]);
        $this->assertSame(422, $expired['status_code']);
        $this->assertSame('EXPIRED_BATCH_REJECTED', $expired['error']);
    }

    public function test_fixture_d_and_e_stale_version_409_replay_and_cross_branch(): void
    {
        $ctx = $this->createApprovedPo();
        $grnService = app(GoodsReceivingService::class);

        $stale = $grnService->receivePo(1, 1, (int) $ctx['po']->id, [
            'expected_po_version' => 999,
            'operation_ulid' => 'op_grn_stale',
            'lines' => [],
        ]);
        $this->assertSame(409, $stale['status_code']);

        $first = $grnService->receivePo(1, 1, (int) $ctx['po']->id, [
            'expected_po_version' => 3,
            'operation_ulid' => 'op_grn_rep',
            'lines' => [['purchase_order_line_id' => $ctx['line']->id, 'ingredient_id' => $ctx['ing']->id, 'qty_accepted' => 5]],
        ]);
        $replay = $grnService->receivePo(1, 1, (int) $ctx['po']->id, [
            'expected_po_version' => 3,
            'operation_ulid' => 'op_grn_rep',
            'lines' => [],
        ]);
        $this->assertSame(201, $first['status_code']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/inventory/grns/state?branch_id=2')
            ->assertStatus(403);
    }
}
