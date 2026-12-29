<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\SplitTenderService;
use Tests\TestCase;

class SplitTenderR086Test extends TestCase
{
    private SplitTenderService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('order_payment_allocations')) {
            $this->artisan('migrate');
        }
        $this->service = app(SplitTenderService::class);
    }

    public function test_r086_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('order_payment_allocations'));
        $this->assertTrue(Schema::hasTable('split_tender_audits'));

        $businessId = 9086;
        $branchId = 90861;

        // Fixture A + B: Partial payment then Cash + Card split
        $leg1 = $this->service->addLeg($businessId, $branchId, 1001, [
            'operation_ulid' => 'op-r086-a1',
            'tender_code' => 'CASH',
            'allocated_pence' => 1000,
            'tendered_pence' => 1000,
            'payable_pence' => 2196,
        ]);
        $this->assertSame('PARTIAL_UNPAID', $leg1['payment_status']);
        $this->assertSame(1196, $leg1['remaining_pence']);

        try {
            $this->service->finalize($businessId, $branchId, 1001, ['payable_pence' => 2196]);
            $this->fail('Expected 422 TENDER_SUM_MISMATCH on partial finalize');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        $leg2 = $this->service->addLeg($businessId, $branchId, 1001, [
            'operation_ulid' => 'op-r086-a2',
            'tender_code' => 'CARD',
            'allocated_pence' => 1196,
            'tendered_pence' => 1196,
            'payable_pence' => 2196,
        ]);
        $this->assertSame('SETTLED_DEV', $leg2['payment_status']);
        $this->assertSame(2196, $leg2['settled_sum_pence']);

        $fin = $this->service->finalize($businessId, $branchId, 1001, ['payable_pence' => 2196]);
        $this->assertSame('order.payment_settled.v1', $fin['outbox_event']);

        // Fixture C: Failure & retry
        $failed = $this->service->addLeg($businessId, $branchId, 1002, [
            'operation_ulid' => 'op-r086-c-fail',
            'tender_code' => 'CARD',
            'allocated_pence' => 1196,
            'tendered_pence' => 1196,
            'payable_pence' => 1196,
            'status' => 'FAILED',
        ]);
        $this->assertSame(0, $failed['settled_sum_pence']);

        $retried = $this->service->retryLeg($businessId, $branchId, 1002, $failed['leg']->ulid, [
            'operation_ulid' => 'op-r086-c-retry',
            'payable_pence' => 1196,
        ]);
        $this->assertSame(1196, $retried['settled_sum_pence']);
        $this->assertSame('SETTLED_DEV', $retried['payment_status']);

        // Fixture D: Cash overflow change
        $cashOverflow = $this->service->addLeg($businessId, $branchId, 1003, [
            'operation_ulid' => 'op-r086-d',
            'tender_code' => 'CASH',
            'allocated_pence' => 1196,
            'tendered_pence' => 1500,
            'payable_pence' => 1196,
        ]);
        $this->assertSame(304, (int) $cashOverflow['leg']->change_pence);

        // Fixture E: Idempotent operation_ulid replay
        $replay = $this->service->addLeg($businessId, $branchId, 1003, [
            'operation_ulid' => 'op-r086-d',
            'tender_code' => 'CASH',
            'allocated_pence' => 1196,
            'tendered_pence' => 1500,
            'payable_pence' => 1196,
        ]);
        $this->assertTrue($replay['idempotent_replay']);
    }
}
