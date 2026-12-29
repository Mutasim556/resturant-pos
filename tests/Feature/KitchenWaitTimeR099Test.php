<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\KitchenTaskGenerationService;
use Modules\Business\Services\KitchenWaitTimeService;
use Tests\TestCase;

class KitchenWaitTimeR099Test extends TestCase
{
    private KitchenWaitTimeService $waitTime;
    private KitchenTaskGenerationService $gen;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('kitchen_wait_time_estimates')) {
            $this->artisan('migrate');
        }
        $this->waitTime = app(KitchenWaitTimeService::class);
        $this->gen = app(KitchenTaskGenerationService::class);
    }

    public function test_r099_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('kitchen_wait_time_estimates'));

        $businessId = 9099;
        $branchId = 90991;
        $otherBranchId = 90992;

        // Fixture A: Range + critical path
        $est1 = $this->waitTime->estimate($businessId, $branchId, [
            'channel' => 'TAKEAWAY',
            'critical_path_seconds' => 600,
            'batch_size' => 4,
            'parallel_slots' => 2,
        ]);
        $this->assertSame('ILLUSTRATIVE_UNVERIFIED', $est1['calibration_status']);
        $this->assertFalse($est1['precision_claim_allowed']);
        $this->assertLessThanOrEqual($est1['max_seconds'], $est1['min_seconds']);

        // Fixture B: Higher backlog increases wait
        $this->gen->generateForOrder($businessId, $branchId, 9001, [
            'order_status' => 'ACCEPTED',
            'generation_key' => 'kgen-r099-1',
            'lines' => [
                ['line_ref' => 'l1', 'quantity' => 1],
                ['line_ref' => 'l2', 'quantity' => 1],
                ['line_ref' => 'l3', 'quantity' => 1],
                ['line_ref' => 'l4', 'quantity' => 1],
            ],
        ]);
        $est2 = $this->waitTime->estimate($businessId, $branchId, [
            'channel' => 'TAKEAWAY',
            'critical_path_seconds' => 600,
            'batch_size' => 4,
            'parallel_slots' => 2,
        ]);
        $this->assertGreaterThan($est1['min_seconds'], $est2['min_seconds']);

        // Fixture D: Zero-capacity guard
        $zeroCap = $this->waitTime->estimate($businessId, $branchId, [
            'channel' => 'TAKEAWAY',
            'batch_size' => 0,
            'parallel_slots' => 0,
        ]);
        $this->assertTrue($zeroCap['breakdown']['zero_capacity_warning']);

        // Fixture E: Cross-branch isolation in history
        $otherHistory = $this->waitTime->history($businessId, $otherBranchId);
        $this->assertCount(0, $otherHistory['estimates']);
    }
}
