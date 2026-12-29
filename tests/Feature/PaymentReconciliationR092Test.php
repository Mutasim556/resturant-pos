<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\PaymentReconciliationService;
use Tests\TestCase;

class PaymentReconciliationR092Test extends TestCase
{
    private PaymentReconciliationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('payment_reconciliation_runs')) {
            $this->artisan('migrate');
        }
        $this->service = app(PaymentReconciliationService::class);
    }

    public function test_r092_reconciliation_verify_and_idempotency(): void
    {
        $this->assertTrue(Schema::hasTable('payment_reconciliation_runs'));
        $this->assertTrue(Schema::hasTable('payment_reconciliation_audits'));

        $businessId = 9092;
        $branchId = 90921;

        $run1 = $this->service->verifyBranch($businessId, $branchId, [
            'run_key' => 'rec-r092-1',
        ]);
        $this->assertFalse($run1['idempotent_replay']);
        $this->assertSame('PASS', $run1['run']->status);
        $this->assertSame(0, (int) $run1['run']->drift_count);

        $replay = $this->service->verifyBranch($businessId, $branchId, [
            'run_key' => 'rec-r092-1',
        ]);
        $this->assertTrue($replay['idempotent_replay']);
        $this->assertSame($run1['run']->ulid, $replay['run']->ulid);
    }
}
