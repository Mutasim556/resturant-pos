<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\KitchenTaskGenerationService;
use Tests\TestCase;

class KitchenTaskGenerationR094Test extends TestCase
{
    private KitchenTaskGenerationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('kitchen_tasks')) {
            $this->artisan('migrate');
        }
        $this->service = app(KitchenTaskGenerationService::class);
    }

    public function test_r094_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('kitchen_tasks'));
        $this->assertTrue(Schema::hasTable('kitchen_task_dependencies'));
        $this->assertTrue(Schema::hasTable('kitchen_task_generations'));
        $this->assertTrue(Schema::hasTable('kitchen_task_generation_audits'));

        $businessId = 9094;
        $branchId = 90941;
        $otherBranchId = 90942;

        // Fixture B: Held cart excluded
        try {
            $this->service->generateForOrder($businessId, $branchId, 4001, [
                'order_status' => 'HELD_DRAFT',
                'generation_key' => 'kgen-r094-held',
                'lines' => [['line_ref' => 'l1', 'quantity' => 1]],
            ]);
            $this->fail('Expected 422 HELD_CART_EXCLUDED');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        // Fixture A: Accepted order generation
        $gen = $this->service->generateForOrder($businessId, $branchId, 4002, [
            'order_status' => 'ACCEPTED',
            'generation_key' => 'kgen-r094-a',
            'lines' => [
                ['line_ref' => 'l1', 'product_name' => 'Chicken Burger', 'quantity' => 2],
                ['line_ref' => 'l2', 'product_name' => 'Fries', 'quantity' => 1],
                ['line_ref' => 'l3', 'product_name' => 'Drink', 'quantity' => 1],
            ],
        ]);
        $this->assertFalse($gen['idempotent_replay']);
        $this->assertSame(3, $gen['task_count']);
        $this->assertSame('ILLUSTRATIVE_UNVERIFIED', $gen['calibration_status']);
        $this->assertSame('kitchen.tasks_generated.v1', $gen['outbox_event']);

        // Fixture C: Idempotent replay
        $replay = $this->service->generateForOrder($businessId, $branchId, 4002, [
            'order_status' => 'ACCEPTED',
            'generation_key' => 'kgen-r094-a',
            'lines' => [
                ['line_ref' => 'l1', 'product_name' => 'Chicken Burger', 'quantity' => 2],
            ],
        ]);
        $this->assertTrue($replay['idempotent_replay']);
        $this->assertSame($gen['task_ids'], $replay['task_ids']);

        // Fixture E: Cross-branch isolation
        try {
            $this->service->getTasksForOrder($businessId, $otherBranchId, 4002);
            $this->fail('Expected 403 cross-branch isolation');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
