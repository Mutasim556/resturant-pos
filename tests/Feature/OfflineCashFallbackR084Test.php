<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\OfflineCashFallbackService;
use Tests\TestCase;

class OfflineCashFallbackR084Test extends TestCase
{
    private OfflineCashFallbackService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('offline_cash_allowances')) {
            $this->artisan('migrate');
        }
        $this->service = app(OfflineCashFallbackService::class);
    }

    public function test_r084_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('offline_cash_allowances'));
        $this->assertTrue(Schema::hasTable('offline_cash_journals'));
        $this->assertTrue(Schema::hasTable('offline_cash_journal_audits'));

        $businessId = 9084;
        $branchId = 90841;
        $otherBranchId = 90842;
        $deviceId = 'REG-R084-01';

        // Fixture A: Within allowance + WAN down
        $rec = $this->service->recordJournal($businessId, $branchId, $deviceId, [
            'journal_ulid' => 'jrn-r084-a',
            'checkout_key' => 'chk-r084-a',
            'order_number' => 'ORD-2026-0001',
            'payable_pence' => 2196,
            'tendered_pence' => 2500,
            'storage_healthy' => true,
        ]);
        $this->assertFalse($rec['idempotent_replay']);
        $this->assertSame(304, (int) $rec['journal']->change_pence);
        $this->assertSame('MANUAL_OFFLINE_TICKET', $rec['journal']->kitchen_handoff_mode);
        $this->assertSame('PENDING_RECONCILIATION', $rec['journal']->status);
        $this->assertSame('ORD-2026-0001', $rec['journal']->order_number);

        // Fixture B: Persistence unsafe (422 PERSISTENCE_UNSAFE_BLOCKED)
        try {
            $this->service->recordJournal($businessId, $branchId, $deviceId, [
                'journal_ulid' => 'jrn-r084-b',
                'payable_pence' => 1000,
                'tendered_pence' => 1000,
                'storage_healthy' => false,
            ]);
            $this->fail('Expected 422 PERSISTENCE_UNSAFE_BLOCKED');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }
        $this->assertDatabaseHas('offline_cash_journal_audits', [
            'journal_ulid' => 'jrn-r084-b',
            'event_type' => 'PERSISTENCE_UNSAFE_BLOCKED',
        ]);

        // Fixture C: Allowance exceeded (422) & revoked device (403)
        try {
            $this->service->recordJournal($businessId, $branchId, $deviceId, [
                'journal_ulid' => 'jrn-r084-c1',
                'payable_pence' => 30000,
                'tendered_pence' => 30000,
                'storage_healthy' => true,
            ]);
            $this->fail('Expected 422 ALLOWANCE_EXCEEDED');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        DB::table('offline_cash_allowances')
            ->where('branch_id', $branchId)
            ->where('device_id', $deviceId)
            ->update(['revoked_at' => now()]);

        try {
            $this->service->recordJournal($businessId, $branchId, $deviceId, [
                'journal_ulid' => 'jrn-r084-c2',
                'payable_pence' => 500,
                'tendered_pence' => 500,
                'storage_healthy' => true,
            ]);
            $this->fail('Expected 403 DEVICE_REVOKED');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }

        // Fixture D: Reconciliation idempotency
        $reconcile1 = $this->service->reconcileJournal($businessId, $branchId, 'jrn-r084-a');
        $this->assertFalse($reconcile1['already_reconciled']);
        $this->assertSame(2196, $reconcile1['added_shift_cash_pence']);
        $this->assertSame('RECONCILED', $reconcile1['journal']->status);

        $reconcile2 = $this->service->reconcileJournal($businessId, $branchId, 'jrn-r084-a');
        $this->assertTrue($reconcile2['already_reconciled']);
        $this->assertSame(0, $reconcile2['added_shift_cash_pence']);

        // Fixture E: Cross-branch isolation (403)
        try {
            $this->service->reconcileJournal($businessId, $otherBranchId, 'jrn-r084-a');
            $this->fail('Expected 403 cross-branch isolation');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
