<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Business\Services\DrawerOperationService;
use Tests\TestCase;

class DrawerOperationR088Test extends TestCase
{
    private DrawerOperationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('cash_drawer_operations')) {
            $this->artisan('migrate');
        }
        $this->service = app(DrawerOperationService::class);
    }

    public function test_r088_fixtures_a_to_e(): void
    {
        $this->assertTrue(Schema::hasTable('cash_drawer_operations'));
        $this->assertTrue(Schema::hasTable('cash_drawer_operation_audits'));

        $businessId = 9088;
        $branchId = 90881;

        $shiftId = DB::table('cash_shifts')->insertGetId([
            'shift_ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'register_id' => 'REG-R088',
            'business_date' => '2026-12-20',
            'status' => 'OPEN',
            'opening_float_pence' => 12196,
            'expected_cash_pence' => 12196,
            'shift_version' => 1,
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Fixture A: Paid-in & Paid-out
        $in = $this->service->recordOperation($businessId, $branchId, $shiftId, [
            'operation_ulid' => 'op-r088-in',
            'movement_type' => 'PAID_IN',
            'amount_pence' => 2000,
            'reason_code' => 'FLOAT_TOPUP',
            'reason_note' => 'Added £20 change float',
            'expected_shift_version' => 1,
        ]);
        $this->assertSame(14196, (int) $in['shift']->expected_cash_pence);

        $out = $this->service->recordOperation($businessId, $branchId, $shiftId, [
            'operation_ulid' => 'op-r088-out',
            'movement_type' => 'PAID_OUT',
            'amount_pence' => 1000,
            'reason_code' => 'PETTY_CASH',
            'reason_note' => 'Milk purchase',
            'expected_shift_version' => 2,
        ]);
        $this->assertSame(13196, (int) $out['shift']->expected_cash_pence);

        // Fixture B + C: No-sale open & card exclusion
        $noSale = $this->service->recordOperation($businessId, $branchId, $shiftId, [
            'operation_ulid' => 'op-r088-nosale',
            'movement_type' => 'NO_SALE_OPEN',
            'amount_pence' => 0,
            'reason_code' => 'CHANGE_FOR_CUSTOMER',
            'reason_note' => 'Opened drawer for change',
            'excluded_non_cash_pence' => 1196,
            'expected_shift_version' => 3,
        ]);
        $this->assertSame(13196, (int) $noSale['shift']->expected_cash_pence);

        // Fixture D (part 1): Unauthorized VARIANCE_ADJUSTMENT (403)
        try {
            $this->service->recordOperation($businessId, $branchId, $shiftId, [
                'operation_ulid' => 'op-r088-var-unauth',
                'movement_type' => 'VARIANCE_ADJUSTMENT',
                'amount_pence' => 500,
                'reason_code' => 'COUNT_DIFF',
                'reason_note' => 'Missing supervisor',
            ]);
            $this->fail('Expected 403 SUPERVISOR_REQUIRED');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }

        // Fixture E: Stale fence (409) & duplicate replay
        try {
            $this->service->recordOperation($businessId, $branchId, $shiftId, [
                'operation_ulid' => 'op-r088-stale',
                'movement_type' => 'PAID_IN',
                'amount_pence' => 100,
                'reason_code' => 'TEST',
                'reason_note' => 'Stale version',
                'expected_shift_version' => 1,
            ]);
            $this->fail('Expected 409 SHIFT_VERSION_CONFLICT');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }

        $replay = $this->service->recordOperation($businessId, $branchId, $shiftId, [
            'operation_ulid' => 'op-r088-in',
            'movement_type' => 'PAID_IN',
            'amount_pence' => 2000,
            'reason_code' => 'FLOAT_TOPUP',
            'reason_note' => 'Added £20 change float',
        ]);
        $this->assertTrue($replay['idempotent_replay']);
        $this->assertSame(13196, (int) $replay['shift']->expected_cash_pence);

        // Fixture D (part 2): Closed shift guard (409)
        DB::table('cash_shifts')->where('id', $shiftId)->update(['status' => 'CLOSED']);
        try {
            $this->service->recordOperation($businessId, $branchId, $shiftId, [
                'operation_ulid' => 'op-r088-closed',
                'movement_type' => 'PAID_OUT',
                'amount_pence' => 500,
                'reason_code' => 'PETTY_CASH',
                'reason_note' => 'Closed shift',
            ]);
            $this->fail('Expected 409 SHIFT_NOT_OPEN');
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
        }
    }
}
