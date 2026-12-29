<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\DeliveryZoneService;
use Tests\TestCase;

class DeliveryZonesR107Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('delivery_zones')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_postcode_match_returns_fee_and_illustrative_buffer(): void
    {
        $service = app(DeliveryZoneService::class);
        $res = $service->evaluateEligibility(1, 1, [
            'postcode' => 'SO14 7AA',
            'cart_total_pence' => 1800,
        ]);

        $this->assertSame(200, $res['status_code']);
        $this->assertTrue($res['eligible']);
        $this->assertSame('ZN-SO14-CORE', $res['zone_code']);
        $this->assertSame(250, $res['delivery_fee_pence']);
        $this->assertSame('ILLUSTRATIVE_UNVERIFIED', $res['calibration_status']);
    }

    public function test_fixture_b_out_of_area_postcode_returns_422(): void
    {
        $service = app(DeliveryZoneService::class);
        $res = $service->evaluateEligibility(1, 1, [
            'postcode' => 'SO53 4ZZ',
            'cart_total_pence' => 2500,
        ]);

        $this->assertSame(422, $res['status_code']);
        $this->assertFalse($res['eligible']);
        $this->assertSame('OUT_OF_DELIVERY_AREA', $res['error']);
    }

    public function test_fixture_c_min_order_not_met_returns_422(): void
    {
        $service = app(DeliveryZoneService::class);
        $res = $service->evaluateEligibility(1, 1, [
            'postcode' => 'SO14 7AA',
            'cart_total_pence' => 1200,
        ]);

        $this->assertSame(422, $res['status_code']);
        $this->assertFalse($res['eligible']);
        $this->assertSame('MIN_ORDER_NOT_MET', $res['error']);
    }

    public function test_fixture_d_branch_pause_override_and_stale_version_fencing(): void
    {
        $service = app(DeliveryZoneService::class);
        $state = $service->getZonesState(1, 1);
        $zone = $state['zones'][0];

        $paused = $service->updateSettings(1, 1, [
            'delivery_enabled' => false,
            'expected_version' => 1,
            'operation_ulid' => 'op_dz_d_pause',
        ]);
        $this->assertSame(200, $paused['status_code']);

        $elig = $service->evaluateEligibility(1, 1, ['postcode' => 'SO14 7AA', 'cart_total_pence' => 2000]);
        $this->assertSame(422, $elig['status_code']);
        $this->assertSame('DELIVERY_PAUSED', $elig['error']);

        $stale = $service->updateZone(1, 1, (int) $zone->id, [
            'delivery_fee_pence' => 300,
            'expected_version' => 999,
            'operation_ulid' => 'op_dz_d_stale',
        ]);
        $this->assertSame(409, $stale['status_code']);
        $this->assertSame('STALE_ZONE_VERSION', $stale['error']);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $service = app(DeliveryZoneService::class);
        $first = $service->createZone(1, 1, [
            'zone_code' => 'ZN-SO16',
            'name' => 'SO16',
            'postcode_prefixes' => ['SO16'],
            'operation_ulid' => 'op_dz_e_rep',
        ]);
        $replay = $service->createZone(1, 1, [
            'zone_code' => 'ZN-SO16',
            'name' => 'SO16',
            'postcode_prefixes' => ['SO16'],
            'operation_ulid' => 'op_dz_e_rep',
        ]);

        $this->assertSame(201, $first['status_code']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/delivery/zones/state?branch_id=2')
            ->assertStatus(403);
    }
}
