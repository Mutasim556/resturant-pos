<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\KitchenWaitTimeCalibrationService;
use Tests\TestCase;

class KitchenCalibrationR100Test extends TestCase
{
    private KitchenWaitTimeCalibrationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('kitchen_wait_time_observations')) {
            $this->artisan('migrate');
        }
        $this->service = app(KitchenWaitTimeCalibrationService::class);
    }

    public function test_r100_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('kitchen_wait_time_observations'));
        $this->assertTrue(Schema::hasTable('kitchen_calibration_proposals'));
        $this->assertTrue(Schema::hasTable('kitchen_calibration_audits'));

        $businessId = 9100;
        $branchId = 91001;
        $otherBranchId = 91002;

        // Fixture A: Hit & Outlier
        $hit = $this->service->recordObservation($businessId, $branchId, [
            'order_id' => 10001,
            'accepted_at' => '2026-12-21 10:00:00',
            'ready_at' => '2026-12-21 10:17:20', // 1040s
            'min_seconds' => 840,
            'max_seconds' => 1320,
        ]);
        $this->assertTrue((bool) $hit['observation']->within_range);
        $this->assertFalse((bool) $hit['observation']->is_outlier);

        $outlier = $this->service->recordObservation($businessId, $branchId, [
            'order_id' => 10002,
            'accepted_at' => '2026-12-21 10:00:00',
            'ready_at' => '2026-12-21 10:26:05', // 1565s
            'min_seconds' => 600,
            'max_seconds' => 960,
        ]);
        $this->assertFalse((bool) $outlier['observation']->within_range);
        $this->assertTrue((bool) $outlier['observation']->is_outlier);

        // Fixture B: Invalid timestamp guard
        try {
            $this->service->recordObservation($businessId, $branchId, [
                'order_id' => 10003,
                'accepted_at' => '2026-12-21 10:20:00',
                'ready_at' => '2026-12-21 10:10:00',
            ]);
            $this->fail('Expected 422 INVALID_SAMPLE');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        // Fixture C & D: Proposal, idempotent replay, self-approval block, stale fence, supervised approval
        $prop = $this->service->createProposal($businessId, $branchId, [
            'operation_ulid' => 'calp-r100-1',
            'reason_note' => 'Increase fryer cycle time by 60s',
            'proposed_params_json' => ['fryer_cycle_seconds' => 540],
        ], 10);
        $this->assertFalse($prop['idempotent_replay']);

        $replay = $this->service->createProposal($businessId, $branchId, [
            'operation_ulid' => 'calp-r100-1',
            'reason_note' => 'Increase fryer cycle time by 60s',
        ], 10);
        $this->assertTrue($replay['idempotent_replay']);

        try {
            $this->service->approveProposal($businessId, $branchId, $prop['proposal']->ulid, [], 10);
            $this->fail('Expected 403 SELF_APPROVAL_FORBIDDEN');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }

        try {
            $this->service->approveProposal($businessId, $branchId, $prop['proposal']->ulid, ['expected_version' => 99], 99);
            $this->fail('Expected 409 PROPOSAL_VERSION_CONFLICT');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        $approved = $this->service->approveProposal($businessId, $branchId, $prop['proposal']->ulid, ['expected_version' => 1], 99);
        $this->assertSame('APPROVED', $approved['proposal']->status);
        $this->assertSame(2, (int) $approved['proposal']->proposal_version);

        // Fixture E: Cross-branch isolation
        try {
            $this->service->approveProposal($businessId, $otherBranchId, $prop['proposal']->ulid, [], 99);
            $this->fail('Expected 403 cross-branch isolation');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
