<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\LoyaltyVoucherService;
use Tests\TestCase;

class LoyaltyVoucherR114Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('vouchers')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_eligible_capped_discount_and_contra_bucket(): void
    {
        $service = app(LoyaltyVoucherService::class);
        $res = $service->dryRunEligibility(1, 1, [
            'code' => 'SPICE10',
            'subtotal_pence' => 2000,
        ]);

        $this->assertSame(200, $res['status_code']);
        $this->assertTrue($res['eligible']);
        $this->assertSame(200, $res['discount_pence']);
        $this->assertSame(1800, $res['payable_pence']);
        $this->assertSame('PROMO_CONTRA_DEV', $res['accounting_bucket']);
    }

    public function test_fixture_b_min_spend_block_returns_422(): void
    {
        $service = app(LoyaltyVoucherService::class);
        $res = $service->dryRunEligibility(1, 1, [
            'code' => 'SPICE10',
            'subtotal_pence' => 1200,
        ]);

        $this->assertSame(422, $res['status_code']);
        $this->assertFalse($res['eligible']);
        $this->assertSame('VOUCHER_INELIGIBLE', $res['error']);
    }

    public function test_fixture_c_usage_cap_returns_409(): void
    {
        $service = app(LoyaltyVoucherService::class);
        $created = $service->createVoucher(1, 1, [
            'code' => 'CAP1',
            'max_total_uses' => 1,
            'min_spend_pence' => 500,
        ]);

        $first = $service->redeemVoucher(1, 1, (int) $created['voucher']->id, [
            'subtotal_pence' => 2000,
            'operation_ulid' => 'op_cap_1',
        ]);
        $second = $service->redeemVoucher(1, 1, (int) $created['voucher']->id, [
            'subtotal_pence' => 2000,
            'operation_ulid' => 'op_cap_2',
        ]);

        $this->assertSame(201, $first['status_code']);
        $this->assertSame(409, $second['status_code']);
        $this->assertSame('VOUCHER_USAGE_CAP_REACHED', $second['error']);
    }

    public function test_fixture_d_invalid_voucher_probe_records_audit(): void
    {
        $service = app(LoyaltyVoucherService::class);
        $res = $service->dryRunEligibility(1, 1, [
            'code' => 'INVALID999',
            'subtotal_pence' => 2000,
        ]);

        $this->assertSame(422, $res['status_code']);
        $audit = DB::table('voucher_audits')->where('event_type', 'VOUCHER_PROBE_FAILED')->first();
        $this->assertNotNull($audit);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $service = app(LoyaltyVoucherService::class);
        $state = $service->getVouchersState(1, 1);
        $voucher = $state['vouchers'][0];

        $first = $service->redeemVoucher(1, 1, (int) $voucher->id, [
            'subtotal_pence' => 2000,
            'operation_ulid' => 'op_vch_e_rep',
        ]);
        $replay = $service->redeemVoucher(1, 1, (int) $voucher->id, [
            'subtotal_pence' => 2000,
            'operation_ulid' => 'op_vch_e_rep',
        ]);

        $this->assertSame(201, $first['status_code']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/promotions/vouchers/state?branch_id=2')
            ->assertStatus(403);
    }
}
