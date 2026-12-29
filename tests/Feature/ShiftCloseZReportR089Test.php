<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Business\Services\ShiftCloseService;
use Tests\TestCase;

class ShiftCloseZReportR089Test extends TestCase
{
    private ShiftCloseService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('shift_z_reports')) {
            $this->artisan('migrate');
        }
        $this->service = app(ShiftCloseService::class);
    }

    public function test_r089_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('shift_z_reports'));
        $this->assertTrue(Schema::hasTable('shift_z_report_audits'));

        $businessId = 9089;
        $branchId = 90891;
        $otherBranchId = 90892;

        $shift1Id = DB::table('cash_shifts')->insertGetId([
            'shift_ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'register_id' => 'REG-R089-1',
            'business_date' => '2026-12-20',
            'status' => 'OPEN',
            'opening_float_pence' => 10000,
            'expected_cash_pence' => 12696,
            'shift_version' => 1,
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Fixture A: Non-zero variance requires independent approval
        try {
            $this->service->lockZReport($businessId, $branchId, $shift1Id, [
                'close_key' => 'zclose-a-self',
                'counted_cash_pence' => 12596,
                'assigned_user_id' => 5,
                'variance_approved_by_id' => 5,
                'variance_reason_code' => 'SHORT',
                'variance_reason_note' => 'Self approval attempt',
            ], 5);
            $this->fail('Expected 403 SELF_APPROVAL_FORBIDDEN');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }

        $locked1 = $this->service->lockZReport($businessId, $branchId, $shift1Id, [
            'close_key' => 'zclose-a-sup',
            'counted_cash_pence' => 12596,
            'assigned_user_id' => 5,
            'variance_approved_by_id' => 99,
            'variance_reason_code' => 'SHORT',
            'variance_reason_note' => 'Verified £1.00 short by supervisor',
            'expected_shift_version' => 1,
        ], 5);
        $this->assertFalse($locked1['idempotent_replay']);
        $this->assertSame('CLOSED', $locked1['shift']->status);
        $this->assertSame(-100, (int) $locked1['z_report']->variance_pence);
        $this->assertSame('cash.shift_z_locked.v1', $locked1['outbox_event']);

        // Fixture C: Duplicate close_key replay
        $replay = $this->service->lockZReport($businessId, $branchId, $shift1Id, [
            'close_key' => 'zclose-a-sup',
            'counted_cash_pence' => 12596,
        ], 5);
        $this->assertTrue($replay['idempotent_replay']);
        $this->assertSame($locked1['z_report']->z_number, $replay['z_report']->z_number);
        $this->assertSame($locked1['z_report']->snapshot_hash, $replay['z_report']->snapshot_hash);

        // Fixture D: Post-lock immutability (409)
        try {
            $this->service->lockZReport($businessId, $branchId, $shift1Id, [
                'close_key' => 'zclose-d-relock',
                'counted_cash_pence' => 12596,
            ], 5);
            $this->fail('Expected 409 SHIFT_ALREADY_CLOSED');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        // Fixture B: Zero-variance close
        $shift2Id = DB::table('cash_shifts')->insertGetId([
            'shift_ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'register_id' => 'REG-R089-2',
            'business_date' => '2026-12-20',
            'status' => 'OPEN',
            'opening_float_pence' => 10000,
            'expected_cash_pence' => 12696,
            'shift_version' => 1,
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $locked2 = $this->service->lockZReport($businessId, $branchId, $shift2Id, [
            'close_key' => 'zclose-b-zero',
            'counted_cash_pence' => 12696,
            'card_dev_pence' => 1196,
            'online_dev_pence' => 500,
        ], 5);
        $this->assertSame(0, (int) $locked2['z_report']->variance_pence);
        $this->assertSame('CLOSED', $locked2['shift']->status);

        // Fixture E: Cross-branch isolation (403)
        try {
            $this->service->getZReport($businessId, $otherBranchId, $shift1Id);
            $this->fail('Expected 403 cross-branch isolation');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }
}
