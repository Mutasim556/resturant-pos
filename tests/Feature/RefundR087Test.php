<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\RefundService;
use Tests\TestCase;

class RefundR087Test extends TestCase
{
    private RefundService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('order_refunds')) {
            $this->artisan('migrate');
        }
        $this->service = app(RefundService::class);
    }

    public function test_r087_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('order_refunds'));
        $this->assertTrue(Schema::hasTable('order_refund_audits'));

        $businessId = 9087;
        $branchId = 90871;
        $orderId = 2001;

        // Fixture A: Partial refund
        $ref1 = $this->service->recordRefund($businessId, $branchId, $orderId, [
            'refund_key' => 'ref-r087-a',
            'refund_type' => 'PARTIAL_REFUND',
            'amount_pence' => 500,
            'settled_order_pence' => 2196,
            'supervisor_id' => 10,
            'reason_code' => 'CUSTOMER_REQUEST',
            'reason_note' => 'Missing side item',
            'expected_refund_version' => 0,
        ]);
        $this->assertFalse($ref1['idempotent_replay']);
        $this->assertSame(1696, $ref1['remaining_refundable_pence']);
        $this->assertSame('order.refund_recorded.v1', $ref1['outbox_event']);

        // Fixture B: Over-refund blocked
        try {
            $this->service->recordRefund($businessId, $branchId, $orderId, [
                'refund_key' => 'ref-r087-b',
                'amount_pence' => 1700,
                'settled_order_pence' => 2196,
                'supervisor_id' => 10,
                'reason_code' => 'CUSTOMER_REQUEST',
                'reason_note' => 'Over refund attempt',
                'expected_refund_version' => 1,
            ]);
            $this->fail('Expected 422 OVER_REFUND_BLOCKED');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        // Fixture C: Idempotent replay
        $replay = $this->service->recordRefund($businessId, $branchId, $orderId, [
            'refund_key' => 'ref-r087-a',
            'amount_pence' => 500,
            'settled_order_pence' => 2196,
            'supervisor_id' => 10,
            'reason_code' => 'CUSTOMER_REQUEST',
            'reason_note' => 'Missing side item',
        ]);
        $this->assertTrue($replay['idempotent_replay']);
        $this->assertSame(1696, $replay['remaining_refundable_pence']);

        // Fixture D: Permission & reason check
        try {
            $this->service->recordRefund($businessId, $branchId, $orderId, [
                'refund_key' => 'ref-r087-d1',
                'amount_pence' => 100,
                'settled_order_pence' => 2196,
                'reason_code' => 'CUSTOMER_REQUEST',
                'reason_note' => 'No supervisor',
            ]);
            $this->fail('Expected 403 SUPERVISOR_REQUIRED');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }

        try {
            $this->service->recordRefund($businessId, $branchId, $orderId, [
                'refund_key' => 'ref-r087-d2',
                'amount_pence' => 100,
                'settled_order_pence' => 2196,
                'supervisor_id' => 10,
            ]);
            $this->fail('Expected 422 REASON_REQUIRED');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        // Fixture E: Chargeback & stale version
        try {
            $this->service->recordRefund($businessId, $branchId, $orderId, [
                'refund_key' => 'ref-r087-e-stale',
                'refund_type' => 'CHARGEBACK_RECORD',
                'amount_pence' => 500,
                'settled_order_pence' => 2196,
                'supervisor_id' => 10,
                'reason_code' => 'DISPUTE',
                'reason_note' => 'Chargeback',
                'expected_refund_version' => 0,
            ]);
            $this->fail('Expected 409 REFUND_VERSION_CONFLICT');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        $cb = $this->service->recordRefund($businessId, $branchId, $orderId, [
            'refund_key' => 'ref-r087-e-cb',
            'refund_type' => 'CHARGEBACK_RECORD',
            'amount_pence' => 500,
            'settled_order_pence' => 2196,
            'supervisor_id' => 10,
            'reason_code' => 'DISPUTE',
            'reason_note' => 'Issuer chargeback',
            'expected_refund_version' => 1,
        ]);
        $this->assertSame(1196, $cb['remaining_refundable_pence']);
        $this->assertDatabaseHas('order_refund_audits', [
            'refund_key' => 'ref-r087-e-cb',
            'event_type' => 'CHARGEBACK_RECORD',
        ]);
    }
}
