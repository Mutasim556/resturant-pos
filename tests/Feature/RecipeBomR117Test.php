<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\InventoryLedgerService;
use Modules\Business\Services\RecipeBomService;
use Tests\TestCase;

class RecipeBomR117Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('recipe_boms')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_bom_and_wastage_rollup(): void
    {
        $inv = app(InventoryLedgerService::class)->getLedgerState(1, 1);
        $ing = $inv['ingredients'][0];

        $bomService = app(RecipeBomService::class);
        $created = $bomService->createBom(1, 1, [
            'menu_item_id' => 1,
            'items' => [
                ['ingredient_id' => $ing->id, 'qty_base' => 450, 'wastage_bps' => 800],
            ],
            'inherited_allergens' => ['GLUTEN', 'EGG'],
            'has_unresolved_allergen' => true,
            'operation_ulid' => 'op_bom_a',
        ]);

        $this->assertSame(201, $created['status_code']);
        $dry = $bomService->dryRunBom(1, 1, (int) $created['bom']->id);
        $this->assertSame(200, $dry['status_code']);
        $this->assertGreaterThan(450, $dry['requirements'][0]['gross_qty_base']);
        $this->assertSame('UNVERIFIED_ALLERGEN', $dry['allergen_status']);
    }

    public function test_fixture_b_unresolved_bom_blocks_dry_run_with_422(): void
    {
        $bomService = app(RecipeBomService::class);
        $created = $bomService->createBom(1, 1, [
            'menu_item_id' => 2,
            'items' => [
                ['ingredient_id' => 999999, 'qty_base' => 100, 'wastage_bps' => 0],
            ],
            'operation_ulid' => 'op_bom_b',
        ]);

        $this->assertSame('BLOCKED_UNRESOLVED_BOM', $created['bom']->status);
        $dry = $bomService->dryRunBom(1, 1, (int) $created['bom']->id);
        $this->assertSame(422, $dry['status_code']);
        $this->assertSame('UNRESOLVED_BOM', $dry['error']);
    }

    public function test_fixture_d_stale_version_returns_409(): void
    {
        $inv = app(InventoryLedgerService::class)->getLedgerState(1, 1);
        $ing = $inv['ingredients'][0];

        $bomService = app(RecipeBomService::class);
        $created = $bomService->createBom(1, 1, [
            'menu_item_id' => 3,
            'items' => [['ingredient_id' => $ing->id, 'qty_base' => 200, 'wastage_bps' => 0]],
            'operation_ulid' => 'op_bom_d_create',
        ]);

        $win = $bomService->updateBom(1, 1, (int) $created['bom']->id, [
            'expected_version' => 1,
            'operation_ulid' => 'op_bom_d_win',
        ]);
        $lose = $bomService->updateBom(1, 1, (int) $created['bom']->id, [
            'expected_version' => 1,
            'operation_ulid' => 'op_bom_d_lose',
        ]);

        $this->assertSame(200, $win['status_code']);
        $this->assertSame(409, $lose['status_code']);
        $this->assertSame('STALE_BOM_VERSION', $lose['error']);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $inv = app(InventoryLedgerService::class)->getLedgerState(1, 1);
        $ing = $inv['ingredients'][0];

        $bomService = app(RecipeBomService::class);
        $first = $bomService->createBom(1, 1, [
            'menu_item_id' => 4,
            'items' => [['ingredient_id' => $ing->id, 'qty_base' => 100, 'wastage_bps' => 0]],
            'operation_ulid' => 'op_bom_e_rep',
        ]);
        $replay = $bomService->createBom(1, 1, [
            'menu_item_id' => 4,
            'items' => [['ingredient_id' => $ing->id, 'qty_base' => 100, 'wastage_bps' => 0]],
            'operation_ulid' => 'op_bom_e_rep',
        ]);

        $this->assertSame(201, $first['status_code']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/inventory/recipes/state?branch_id=2')
            ->assertStatus(403);
    }
}
