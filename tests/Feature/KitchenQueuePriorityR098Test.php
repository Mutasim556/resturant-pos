<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\KitchenQueuePriorityService;
use Modules\Business\Services\KitchenTaskGenerationService;
use Tests\TestCase;

class KitchenQueuePriorityR098Test extends TestCase
{
    private KitchenTaskGenerationService $gen;
    private KitchenQueuePriorityService $priority;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('kitchen_queue_priority_audits')) {
            $this->artisan('migrate');
        }
        $this->gen = app(KitchenTaskGenerationService::class);
        $this->priority = app(KitchenQueuePriorityService::class);
    }

    public function test_r098_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('kitchen_queue_priority_audits'));

        $businessId = 9098;
        $branchId = 90981;
        $otherBranchId = 90982;

        $g1 = $this->gen->generateForOrder($businessId, $branchId, 8001, [
            'order_status' => 'ACCEPTED',
            'generation_key' => 'kgen-r098-1',
            'lines' => [
                ['line_ref' => 'l1', 'product_name' => 'Ticket 1', 'channel' => 'TAKEAWAY', 'quantity' => 1],
                ['line_ref' => 'l2', 'product_name' => 'Ticket 2', 'channel' => 'TAKEAWAY', 'quantity' => 1],
                ['line_ref' => 'l3', 'product_name' => 'Ticket 3', 'channel' => 'DELIVERY', 'quantity' => 1],
            ],
        ]);
        $t1 = (int) $g1['task_ids'][0];
        $t2 = (int) $g1['task_ids'][1];
        $t3 = (int) $g1['task_ids'][2];

        // Fixture B: Starvation boost on t3
        DB::table('kitchen_tasks')->where('id', $t3)->update(['created_at' => now()->subMinutes(15)]);
        $qStarve = $this->priority->getOrderedQueue($businessId, $branchId, null, 600);
        $this->assertSame($t3, $qStarve['queue'][0]['id']);
        $this->assertContains('STARVATION_BOOST', $qStarve['queue'][0]['flags']);

        // Fixture D: Permission, reason & stale fence
        try {
            $this->priority->priorityOverride($businessId, $branchId, (string) $t2, [
                'reason_code' => 'RUSH',
                'reason_note' => 'No supervisor',
            ]);
            $this->fail('Expected 403 SUPERVISOR_REQUIRED');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }

        try {
            $this->priority->priorityOverride($businessId, $branchId, (string) $t2, [
                'supervisor_id' => 10,
            ]);
            $this->fail('Expected 422 REASON_REQUIRED');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        // Fixture C: Manual expedite + visible deprioritisation
        $ov = $this->priority->priorityOverride($businessId, $branchId, (string) $t2, [
            'supervisor_id' => 10,
            'manual_priority_offset' => 2000,
            'reason_code' => 'ALLERGY_REMAKE',
            'reason_note' => 'Allergy remake priority',
            'expected_version' => 1,
            'operation_ulid' => 'prio-r098-c',
        ]);
        $this->assertFalse($ov['idempotent_replay']);

        $qAfter = $this->priority->getOrderedQueue($businessId, $branchId, null, 600);
        $this->assertSame($t2, $qAfter['queue'][0]['id']);
        $this->assertContains('MANUAL_EXPEDITE', $qAfter['queue'][0]['flags']);
        $this->assertContains('DEPRIORITISED_BY_OVERRIDE', $qAfter['queue'][1]['flags']);

        // Stale fence (409)
        try {
            $this->priority->priorityOverride($businessId, $branchId, (string) $t2, [
                'supervisor_id' => 10,
                'reason_code' => 'RUSH',
                'reason_note' => 'Stale',
                'expected_version' => 1,
                'operation_ulid' => 'prio-r098-stale',
            ]);
            $this->fail('Expected 409 PRIORITY_VERSION_CONFLICT');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        // Fixture E: Idempotent replay & cross-branch
        $replay = $this->priority->priorityOverride($businessId, $branchId, (string) $t2, [
            'supervisor_id' => 10,
            'reason_code' => 'ALLERGY_REMAKE',
            'reason_note' => 'Allergy remake priority',
            'operation_ulid' => 'prio-r098-c',
        ]);
        $this->assertTrue($replay['idempotent_replay']);

        try {
            $this->priority->priorityOverride($businessId, $otherBranchId, (string) $t1, [
                'supervisor_id' => 10,
                'reason_code' => 'RUSH',
                'reason_note' => 'Cross branch',
            ]);
            $this->fail('Expected 403 cross-branch isolation');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
