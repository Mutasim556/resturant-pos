<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\OrderEtaNotificationService;
use Tests\TestCase;

class OrderEtaNotificationR101Test extends TestCase
{
    private OrderEtaNotificationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('order_eta_notifications')) {
            $this->artisan('migrate');
        }
        $this->service = app(OrderEtaNotificationService::class);
    }

    public function test_r101_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('order_eta_notifications'));
        $this->assertTrue(Schema::hasTable('order_eta_notification_audits'));

        $businessId = 9101;
        $branchId = 91011;
        $otherBranchId = 91012;

        // Fixture A: Range-only display
        $this->assertSame('14–22 mins (Estimated)', $this->service->formatRange(840, 1320));

        // Fixture B: Ready alert idempotency
        $ready = $this->service->notify($businessId, $branchId, 11001, [
            'notification_key' => 'rdy-r101-1',
            'event_type' => 'READY_ALERT',
            'min_seconds' => 840,
            'max_seconds' => 1320,
        ]);
        $this->assertFalse($ready['idempotent_replay']);
        $this->assertSame('QUEUED_DEV_STUB', $ready['notification']->status);

        $replay = $this->service->notify($businessId, $branchId, 11001, [
            'notification_key' => 'rdy-r101-1',
            'event_type' => 'READY_ALERT',
        ]);
        $this->assertTrue($replay['idempotent_replay']);

        // Fixture C: Jitter/cooldown suppression
        $suppressed = $this->service->notify($businessId, $branchId, 11001, [
            'notification_key' => 'eta-r101-jitter',
            'event_type' => 'ETA_UPDATE',
            'delta_seconds' => 30,
        ]);
        $this->assertSame('SUPPRESSED_COOLDOWN', $suppressed['notification']->status);

        // Fixture D: Delay overrun
        try {
            $this->service->flagDelay($businessId, $branchId, 11001, []);
            $this->fail('Expected 422 REASON_REQUIRED');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        $delay = $this->service->flagDelay($businessId, $branchId, 11001, [
            'delay_reason_code' => 'HIGH_FRYER_BACKLOG',
            'notification_key' => 'dly-r101-1',
        ]);
        $this->assertTrue($delay['delay_warning']);
        $this->assertSame('DELAY_NOTICE', $delay['notification']->event_type);

        // Fixture E: Cross-branch isolation
        $otherBoard = $this->service->getEtaBoard($businessId, $otherBranchId);
        $this->assertCount(0, $otherBoard['notifications']);
    }
}
