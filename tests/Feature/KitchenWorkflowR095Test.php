<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\KitchenTaskGenerationService;
use Modules\Business\Services\KitchenWorkflowService;
use Tests\TestCase;

class KitchenWorkflowR095Test extends TestCase
{
    private KitchenTaskGenerationService $gen;
    private KitchenWorkflowService $workflow;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('kitchen_task_workflow_audits')) {
            $this->artisan('migrate');
        }
        $this->gen = app(KitchenTaskGenerationService::class);
        $this->workflow = app(KitchenWorkflowService::class);
    }

    public function test_r095_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('kitchen_task_workflow_audits'));

        $businessId = 9095;
        $branchId = 90951;
        $otherBranchId = 90952;

        $generated = $this->gen->generateForOrder($businessId, $branchId, 5001, [
            'order_status' => 'ACCEPTED',
            'generation_key' => 'kgen-r095-1',
            'lines' => [
                ['line_ref' => 'l1', 'product_name' => 'Burger', 'quantity' => 4],
                ['line_ref' => 'l2', 'product_name' => 'Pack', 'quantity' => 1],
            ],
        ]);
        $prepId = (string) $generated['task_ids'][0];
        $packId = (string) $generated['task_ids'][1];

        // Fixture C (part 1): Illegal transition NEW -> READY
        try {
            $this->workflow->transition($businessId, $branchId, $prepId, [
                'to_status' => 'READY',
                'operation_ulid' => 'kwf-illegal',
            ]);
            $this->fail('Expected 422 ILLEGAL_KDS_TRANSITION');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        // Fixture C (part 2): Quantity overflow
        try {
            $this->workflow->updateItemCompletion($businessId, $branchId, $prepId, 5);
            $this->fail('Expected 422 QUANTITY_OVERFLOW');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        // Advance prepId: NEW -> ACCEPTED -> PREPARING
        $this->workflow->transition($businessId, $branchId, $prepId, ['to_status' => 'ACCEPTED', 'operation_ulid' => 'kwf-1']);
        $this->workflow->transition($businessId, $branchId, $prepId, ['to_status' => 'PREPARING', 'operation_ulid' => 'kwf-2']);

        // Advance packId: NEW -> ACCEPTED -> PREPARING -> DONE
        $this->workflow->transition($businessId, $branchId, $packId, ['to_status' => 'ACCEPTED', 'operation_ulid' => 'kwf-p1']);
        $this->workflow->transition($businessId, $branchId, $packId, ['to_status' => 'PREPARING', 'operation_ulid' => 'kwf-p2']);
        $this->workflow->transition($businessId, $branchId, $packId, ['to_status' => 'DONE', 'operation_ulid' => 'kwf-p3']);

        // Fixture B: Dependency lock (packId -> READY blocked while prepId is PREPARING)
        try {
            $this->workflow->transition($businessId, $branchId, $packId, ['to_status' => 'READY', 'operation_ulid' => 'kwf-p4-blocked']);
            $this->fail('Expected 422 DEPENDENCY_NOT_DONE');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        // Fixture A: Complete prepId -> DONE, then packId -> READY -> PACKED_COMPLETE
        $this->workflow->updateItemCompletion($businessId, $branchId, $prepId, 4);
        $this->workflow->transition($businessId, $branchId, $prepId, ['to_status' => 'DONE', 'operation_ulid' => 'kwf-3']);

        $ready = $this->workflow->transition($businessId, $branchId, $packId, ['to_status' => 'READY', 'operation_ulid' => 'kwf-p4']);
        $this->assertSame('READY', $ready['task']->workflow_status);

        $packed = $this->workflow->transition($businessId, $branchId, $packId, ['to_status' => 'PACKED_COMPLETE', 'operation_ulid' => 'kwf-p5']);
        $this->assertSame('PACKED_COMPLETE', $packed['task']->workflow_status);

        // Fixture D: Recall & stale version fence
        $recalled = $this->workflow->recall($businessId, $branchId, $prepId, [
            'reason_code' => 'REMAKE',
            'reason_note' => 'Customer requested extra sauce',
            'expected_version' => 4,
            'operation_ulid' => 'kwf-recall-1',
        ]);
        $this->assertSame('RECALLED', $recalled['task']->workflow_status);
        $this->assertSame(1, (int) $recalled['task']->recall_count);

        try {
            $this->workflow->transition($businessId, $branchId, $prepId, [
                'to_status' => 'DONE',
                'expected_version' => 1,
                'operation_ulid' => 'kwf-stale',
            ]);
            $this->fail('Expected 409 TASK_VERSION_CONFLICT');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        // Fixture E: Idempotent replay & cross-branch
        $replay = $this->workflow->transition($businessId, $branchId, $prepId, [
            'to_status' => 'DONE',
            'operation_ulid' => 'kwf-3',
        ]);
        $this->assertTrue($replay['idempotent_replay']);

        try {
            $this->workflow->transition($businessId, $otherBranchId, $prepId, ['to_status' => 'DONE']);
            $this->fail('Expected 403 cross-branch isolation');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
