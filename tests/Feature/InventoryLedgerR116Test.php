<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\InventoryLedgerService;
use Tests\TestCase;

class InventoryLedgerR116Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('stock_locations')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_opening_stock_and_unit_conversion(): void
    {
        $service = app(InventoryLedgerService::class);
        $state = $service->getLedgerState(1, 1);
        $loc = $state['locations'][0];
        $ing = $state['ingredients'][0];

        $res = $service->recordEntry(1, 1, [
            'stock_location_id' => $loc->id,
            'ingredient_id' => $ing->id,
            'entry_type' => 'OPENING_DEV',
            'qty_input' => 15,
            'unit_input' => 'kg',
            'reason_code' => 'OPENING_STOCK_DEV',
            'operation_ulid' => 'op_inv_a',
        ]);

        $this->assertSame(201, $res['status_code']);
        $this->assertSame(15000, (int) $res['entry']->qty_delta_base);

        $after = $service->getLedgerState(1, 1);
        $this->assertSame(15000, $after['ingredients'][0]->balance_base);
    }

    public function test_fixture_b_transfer_delta_preserves_net_balance(): void
    {
        $service = app(InventoryLedgerService::class);
        $state = $service->getLedgerState(1, 1);
        $loc1 = $state['locations'][0];
        $loc2 = $state['locations'][1];
        $ing = $state['ingredients'][0];

        $service->recordEntry(1, 1, [
            'stock_location_id' => $loc1->id,
            'ingredient_id' => $ing->id,
            'entry_type' => 'OPENING_DEV',
            'qty_input' => 15,
            'unit_input' => 'kg',
            'reason_code' => 'OPENING',
            'operation_ulid' => 'op_inv_b0',
        ]);

        $service->recordEntry(1, 1, [
            'stock_location_id' => $loc1->id,
            'ingredient_id' => $ing->id,
            'entry_type' => 'TRANSFER_OUT',
            'qty_input' => 2.5,
            'unit_input' => 'kg',
            'reason_code' => 'TRANSFER',
            'operation_ulid' => 'op_inv_b1',
        ]);

        $service->recordEntry(1, 1, [
            'stock_location_id' => $loc2->id,
            'ingredient_id' => $ing->id,
            'entry_type' => 'TRANSFER_IN',
            'qty_input' => 2.5,
            'unit_input' => 'kg',
            'reason_code' => 'TRANSFER',
            'operation_ulid' => 'op_inv_b2',
        ]);

        $after = $service->getLedgerState(1, 1);
        $this->assertSame(15000, $after['ingredients'][0]->balance_base);
    }

    public function test_fixture_c_incompatible_unit_conversion_returns_422(): void
    {
        $service = app(InventoryLedgerService::class);
        $state = $service->getLedgerState(1, 1);
        $loc = $state['locations'][0];
        $ing = $state['ingredients'][0];

        $res = $service->recordEntry(1, 1, [
            'stock_location_id' => $loc->id,
            'ingredient_id' => $ing->id,
            'entry_type' => 'OPENING_DEV',
            'qty_input' => 100,
            'unit_input' => 'ml',
            'reason_code' => 'BAD_UNIT',
            'operation_ulid' => 'op_inv_c',
        ]);

        $this->assertSame(422, $res['status_code']);
        $this->assertSame('INCOMPATIBLE_UNIT_DIMENSION', $res['error']);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $service = app(InventoryLedgerService::class);
        $state = $service->getLedgerState(1, 1);
        $loc = $state['locations'][0];
        $ing = $state['ingredients'][0];

        $first = $service->recordEntry(1, 1, [
            'stock_location_id' => $loc->id,
            'ingredient_id' => $ing->id,
            'entry_type' => 'OPENING_DEV',
            'qty_input' => 5,
            'unit_input' => 'kg',
            'reason_code' => 'REPLAY',
            'operation_ulid' => 'op_inv_e_rep',
        ]);
        $replay = $service->recordEntry(1, 1, [
            'stock_location_id' => $loc->id,
            'ingredient_id' => $ing->id,
            'entry_type' => 'OPENING_DEV',
            'qty_input' => 5,
            'unit_input' => 'kg',
            'reason_code' => 'REPLAY',
            'operation_ulid' => 'op_inv_e_rep',
        ]);

        $this->assertSame(201, $first['status_code']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/inventory/ledger/state?branch_id=2')
            ->assertStatus(403);
    }
}
