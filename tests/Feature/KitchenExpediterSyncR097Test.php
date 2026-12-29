<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\KitchenExpediterSyncService;
use Modules\Business\Services\KitchenTaskGenerationService;
use Modules\Business\Services\KitchenWorkflowService;
use Tests\TestCase;

class KitchenExpediterSyncR097Test extends TestCase
{
    private KitchenTaskGenerationService $gen;
    private KitchenWorkflowService $workflow;
    private KitchenExpediterSyncService $expediter;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('kitchen_order_aggregates')) {
            $this->artisan('migrate');
        }
        $this->gen = app(KitchenTaskGenerationService::class);
        $this->workflow = app(KitchenWorkflowService::class);
        $this->expediter = app(KitchenExpediterSyncService::class);
    }

    public function test_r097_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('kitchen_order_aggregates'));
        $this->assertTrue(Schema::hasTable('kitchen_sync_audits'));

        $businessId = 9097;
        $branchId = 90971;
        $otherBranchId = 90972;
        $orderId = 7001;

        $generated = $this->gen->generateForOrder($businessId, $branchId, $orderId, [
            'order_status' => 'ACCEPTED',
            'generation_key' => 'kgen-r097-1',
            'lines' => [
                ['line_ref' => 'l1', 'product_name' => 'Fryer', 'quantity' => 1],
                ['line_ref' => 'l2', 'product_name' => 'Grill', 'quantity' => 1],
                ['line_ref' => 'l3', 'product_name' => 'Pack', 'quantity' => 1],
            ],
        ]);
        $t1 = (string) $generated['task_ids'][0];
        $t2 = (string) $generated['task_ids'][1];
        $t3 = (string) $generated['task_ids'][2];

        // Complete t1 only -> PARTIAL_READY
        $this->workflow->transition($businessId, $branchId, $t1, ['to_status' => 'ACCEPTED', 'operation_ulid' => 't1-1']);
        $this->workflow->transition($businessId, $branchId, $t1, ['to_status' => 'PREPARING', 'operation_ulid' => 't1-2']);
        $this->workflow->transition($businessId, $branchId, $t1, ['to_status' => 'DONE', 'operation_ulid' => 't1-3']);

        $board1 = $this->expediter->getExpediterBoard($businessId, $branchId);
        $this->assertSame('PARTIAL_READY', $board1['orders'][0]['aggregate_status']);

        // Fixture A: Premature mark-ready blocked (422)
        try {
            $this->expediter->markOrderReady($businessId, $branchId, $orderId, ['operation_ulid' => 'exp-premature']);
            $this->fail('Expected 422 STATIONS_INCOMPLETE');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        // Complete t2 and t3
        foreach ([[$t2, 't2'], [$t3, 't3']] as [$tid, $prefix]) {
            $this->workflow->transition($businessId, $branchId, $tid, ['to_status' => 'ACCEPTED', 'operation_ulid' => "{$prefix}-1"]);
            $this->workflow->transition($businessId, $branchId, $tid, ['to_status' => 'PREPARING', 'operation_ulid' => "{$prefix}-2"]);
            $this->workflow->transition($businessId, $branchId, $tid, ['to_status' => 'DONE', 'operation_ulid' => "{$prefix}-3"]);
        }

        // Fixture B: Stale expected_version (409)
        try {
            $this->expediter->markOrderReady($businessId, $branchId, $orderId, [
                'expected_version' => 99,
                'operation_ulid' => 'exp-stale',
            ]);
            $this->fail('Expected 409 AGGREGATE_VERSION_CONFLICT');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        // Fixture C: All stations done -> mark-ready -> READY_FOR_HANDOFF
        $ready = $this->expediter->markOrderReady($businessId, $branchId, $orderId, [
            'expected_version' => 1,
            'operation_ulid' => 'exp-ready-1',
        ]);
        $this->assertFalse($ready['idempotent_replay']);
        $this->assertSame('READY_FOR_HANDOFF', $ready['aggregate']->aggregate_status);
        $this->assertSame('kitchen.order_ready_aggregated.v1', $ready['outbox_event']);

        // Fixture E (part 1): Idempotent replay
        $replay = $this->expediter->markOrderReady($businessId, $branchId, $orderId, [
            'operation_ulid' => 'exp-ready-1',
        ]);
        $this->assertTrue($replay['idempotent_replay']);

        // Fixture D: Recall demotion
        $this->workflow->recall($businessId, $branchId, $t1, [
            'reason_code' => 'REMAKE',
            'reason_note' => 'Cold fries',
            'operation_ulid' => 't1-recall',
        ]);
        $boardAfterRecall = $this->expediter->getExpediterBoard($businessId, $branchId);
        $this->assertSame('RECALLED_REWORK', $boardAfterRecall['orders'][0]['aggregate_status']);

        // Fixture E (part 2): Cross-branch isolation
        try {
            $this->expediter->markOrderReady($businessId, $otherBranchId, $orderId, ['operation_ulid' => 'exp-cross']);
            $this->fail('Expected 403 cross-branch isolation');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
