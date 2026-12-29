<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\PurchaseOrderService;
use Tests\TestCase;

class PurchaseOrderR118Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('suppliers')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_create_and_submit_po_computes_integer_pence(): void
    {
        $service = app(PurchaseOrderService::class);
        $state = $service->getState(1, 1);
        $supplier = $state['suppliers'][0];
        $ing = $state['ingredients'][0];

        $created = $service->createPo(1, 1, [
            'supplier_id' => $supplier->id,
            'lines' => [['ingredient_id' => $ing->id, 'qty_ordered' => 15, 'unit_cost_pence' => 480]],
            'operation_ulid' => 'op_po_a',
        ], 10);

        $this->assertSame(201, $created['status_code']);
        $this->assertSame(7200, (int) $created['po']->subtotal_pence);

        $sub = $service->submitPo(1, 1, (int) $created['po']->id, ['operation_ulid' => 'op_po_a_sub'], 10);
        $this->assertSame('SUBMITTED', $sub['po']->status);
    }

    public function test_fixture_b_and_c_self_approval_blocked_and_supervisor_approves(): void
    {
        $service = app(PurchaseOrderService::class);
        $state = $service->getState(1, 1);
        $supplier = $state['suppliers'][0];
        $ing = $state['ingredients'][0];

        $created = $service->createPo(1, 1, [
            'supplier_id' => $supplier->id,
            'lines' => [['ingredient_id' => $ing->id, 'qty_ordered' => 10, 'unit_cost_pence' => 500]],
            'operation_ulid' => 'op_po_b',
        ], 10);

        $service->submitPo(1, 1, (int) $created['po']->id, ['operation_ulid' => 'op_po_b_sub'], 10);

        $selfApprove = $service->approvePo(1, 1, (int) $created['po']->id, ['expected_version' => 2, 'operation_ulid' => 'op_po_b_self'], 10);
        $this->assertSame(403, $selfApprove['status_code']);
        $this->assertSame('SELF_APPROVAL_FORBIDDEN', $selfApprove['error']);

        $supApprove = $service->approvePo(1, 1, (int) $created['po']->id, ['expected_version' => 2, 'operation_ulid' => 'op_po_b_sup'], 20);
        $this->assertSame(200, $supApprove['status_code']);
        $this->assertSame('APPROVED', $supApprove['po']->status);

        $stale = $service->approvePo(1, 1, (int) $created['po']->id, ['expected_version' => 2, 'operation_ulid' => 'op_po_b_stale'], 20);
        $this->assertSame(409, $stale['status_code']);
    }

    public function test_fixture_d_cancel_guard_blocks_received_po(): void
    {
        $service = app(PurchaseOrderService::class);
        $state = $service->getState(1, 1);
        $supplier = $state['suppliers'][0];
        $ing = $state['ingredients'][0];

        $created = $service->createPo(1, 1, [
            'supplier_id' => $supplier->id,
            'lines' => [['ingredient_id' => $ing->id, 'qty_ordered' => 5, 'unit_cost_pence' => 200]],
            'operation_ulid' => 'op_po_d',
        ], 10);

        DB::table('purchase_orders')->where('id', $created['po']->id)->update(['status' => 'RECEIVED']);
        $res = $service->cancelPo(1, 1, (int) $created['po']->id, ['reason_code' => 'TEST', 'operation_ulid' => 'op_po_d_can'], 10);
        $this->assertSame(422, $res['status_code']);
        $this->assertSame('CANNOT_CANCEL_RECEIVED', $res['error']);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $service = app(PurchaseOrderService::class);
        $state = $service->getState(1, 1);
        $supplier = $state['suppliers'][0];
        $ing = $state['ingredients'][0];

        $first = $service->createPo(1, 1, [
            'supplier_id' => $supplier->id,
            'lines' => [['ingredient_id' => $ing->id, 'qty_ordered' => 5, 'unit_cost_pence' => 200]],
            'operation_ulid' => 'op_po_e_rep',
        ]);
        $replay = $service->createPo(1, 1, [
            'supplier_id' => $supplier->id,
            'lines' => [['ingredient_id' => $ing->id, 'qty_ordered' => 5, 'unit_cost_pence' => 200]],
            'operation_ulid' => 'op_po_e_rep',
        ]);

        $this->assertSame(201, $first['status_code']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/inventory/purchase-orders/state?branch_id=2')
            ->assertStatus(403);
    }
}
