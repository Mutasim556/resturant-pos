<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\InventoryLedgerService;
use Modules\Business\Services\InventoryReconciliationService;
use Tests\TestCase;

class StockReconciliationR120Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('stocktake_sessions')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_atomic_paired_transfer_and_insufficient_stock_422(): void
    {
        $ledger = app(InventoryLedgerService::class);
        $state = $ledger->getLedgerState(1, 1);
        $loc1 = $state['locations'][0];
        $loc2 = $state['locations'][1];
        $ing = $state['ingredients'][0];

        $ledger->recordEntry(1, 1, [
            'stock_location_id' => $loc1->id,
            'ingredient_id' => $ing->id,
            'entry_type' => 'OPENING_DEV',
            'qty_input' => 10,
            'unit_input' => 'kg',
            'reason_code' => 'OPENING',
            'operation_ulid' => 'op_r120_open',
        ]);

        $recon = app(InventoryReconciliationService::class);
        $xfer = $recon->transferStock(1, 1, [
            'from_location_id' => $loc1->id,
            'to_location_id' => $loc2->id,
            'ingredient_id' => $ing->id,
            'qty_base' => 2500,
            'operation_ulid' => 'op_r120_xfer',
        ]);
        $this->assertSame(201, $xfer['status_code']);

        $tooMuch = $recon->transferStock(1, 1, [
            'from_location_id' => $loc1->id,
            'to_location_id' => $loc2->id,
            'ingredient_id' => $ing->id,
            'qty_base' => 999999,
            'operation_ulid' => 'op_r120_fail',
        ]);
        $this->assertSame(422, $tooMuch['status_code']);
        $this->assertSame('INSUFFICIENT_STOCK', $tooMuch['error']);
    }

    public function test_fixture_b_c_d_blind_stocktake_self_approval_block_and_409_fence(): void
    {
        $ledger = app(InventoryLedgerService::class);
        $state = $ledger->getLedgerState(1, 1);
        $loc1 = $state['locations'][0];
        $ing = $state['ingredients'][0];

        $ledger->recordEntry(1, 1, [
            'stock_location_id' => $loc1->id,
            'ingredient_id' => $ing->id,
            'entry_type' => 'OPENING_DEV',
            'qty_input' => 12.5,
            'unit_input' => 'kg',
            'reason_code' => 'OPENING',
            'operation_ulid' => 'op_r120_b_open',
        ]);

        $recon = app(InventoryReconciliationService::class);
        $sess = $recon->createStocktake(1, 1, [
            'stock_location_id' => $loc1->id,
            'mode' => 'BLIND',
            'operation_ulid' => 'op_r120_b_sess',
        ], 10);

        $sub = $recon->submitStocktake(1, 1, (int) $sess['session']->id, [
            'variance_threshold_bps' => 200,
            'counts' => [['ingredient_id' => $ing->id, 'counted_qty_base' => 12100]],
        ], 10);

        $this->assertSame(200, $sub['status_code']);
        $this->assertTrue($sub['threshold_breached']);

        $self = $recon->approveVariance(1, 1, (int) $sess['session']->id, [
            'expected_version' => 2,
            'operation_ulid' => 'op_r120_self',
        ], 10);
        $this->assertSame(403, $self['status_code']);

        $stale = $recon->approveVariance(1, 1, (int) $sess['session']->id, [
            'expected_version' => 1,
            'operation_ulid' => 'op_r120_stale',
        ], 20);
        $this->assertSame(409, $stale['status_code']);

        $ok = $recon->approveVariance(1, 1, (int) $sess['session']->id, [
            'expected_version' => 2,
            'operation_ulid' => 'op_r120_ok',
        ], 20);
        $this->assertSame(200, $ok['status_code']);
        $this->assertSame('RECONCILED', $ok['session']->status);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $recon = app(InventoryReconciliationService::class);
        $first = $recon->createStocktake(1, 1, ['operation_ulid' => 'op_stk_e_rep']);
        $replay = $recon->createStocktake(1, 1, ['operation_ulid' => 'op_stk_e_rep']);

        $this->assertSame(201, $first['status_code']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/inventory/stocktakes/state?branch_id=2')
            ->assertStatus(403);
    }
}
