<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\ChannelIsolationVerificationService;
use Modules\Business\Services\CourierDispatchService;
use Modules\Business\Services\DeliveryZoneService;
use Modules\Business\Services\FloorTableService;
use Modules\Business\Services\ReservationService;
use Modules\Business\Services\TakeawayPickupService;
use Tests\TestCase;

class ChannelIsolationR109Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('channel_isolation_runs')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_three_channel_burst_commits_with_zero_bleed(): void
    {
        $floor = app(FloorTableService::class);
        $state = $floor->getFloorState(1, 1);
        $t01 = collect($state['tables'])->firstWhere('table_code', 'T-01');
        $seat = $floor->seatTable(1, 1, (int) $t01->id, ['operation_ulid' => 'op_r109_a_seat']);
        $this->assertSame(200, $seat['status_code']);

        $pickup = app(TakeawayPickupService::class)->bookPickup(1, 1, [
            'guest_display_name' => 'Takeaway Guest',
            'operation_ulid' => 'op_r109_a_pkp',
        ]);
        $this->assertSame(201, $pickup['status_code']);

        $elig = app(DeliveryZoneService::class)->evaluateEligibility(1, 1, [
            'postcode' => 'SO14 7AA',
            'cart_total_pence' => 1800,
        ]);
        $this->assertTrue($elig['eligible']);
        $this->assertSame(250, $elig['delivery_fee_pence']);

        $verify = app(ChannelIsolationVerificationService::class)->verifyBranch(1, 1, [
            'run_key' => 'r109_fixture_a',
        ]);
        $this->assertSame('PASS', $verify['run']->status);
        $this->assertSame(0, (int) $verify['run']->leak_count);
    }

    public function test_fixture_b_table_and_reservation_collisions_return_409(): void
    {
        $floor = app(FloorTableService::class);
        $state = $floor->getFloorState(1, 1);
        $t02 = collect($state['tables'])->firstWhere('table_code', 'T-02');

        $s1 = $floor->seatTable(1, 1, (int) $t02->id, ['operation_ulid' => 'op_r109_b_s1']);
        $s2 = $floor->seatTable(1, 1, (int) $t02->id, ['operation_ulid' => 'op_r109_b_s2']);
        $this->assertSame(200, $s1['status_code']);
        $this->assertSame(409, $s2['status_code']);

        $resService = app(ReservationService::class);
        $r1 = $resService->createReservation(1, 1, [
            'dining_table_id' => $t02->id,
            'slot_start_at' => '2026-12-21 18:00:00',
            'slot_end_at' => '2026-12-21 19:30:00',
            'operation_ulid' => 'op_r109_b_r1',
        ]);
        $r2 = $resService->createReservation(1, 1, [
            'dining_table_id' => $t02->id,
            'slot_start_at' => '2026-12-21 18:30:00',
            'slot_end_at' => '2026-12-21 20:00:00',
            'operation_ulid' => 'op_r109_b_r2',
        ]);
        $this->assertSame(201, $r1['status_code']);
        $this->assertSame(409, $r2['status_code']);
    }

    public function test_fixture_c_pickup_throttle_422_and_handoff_race_409(): void
    {
        $pkpService = app(TakeawayPickupService::class);
        $state = $pkpService->getPickups(1, 1, '2026-12-21');
        $slot = $state['slots'][0];
        DB::table('pickup_slots')->where('id', $slot->id)->update(['booked_orders' => $slot->max_orders]);

        $full = $pkpService->bookPickup(1, 1, [
            'pickup_slot_id' => $slot->id,
            'operation_ulid' => 'op_r109_c_full',
        ]);
        $this->assertSame(422, $full['status_code']);

        $booked = $pkpService->bookPickup(1, 1, ['operation_ulid' => 'op_r109_c_book']);
        $h1 = $pkpService->handoffPickup(1, 1, (int) $booked['pickup']->id, [
            'pickup_code' => $booked['pickup']->pickup_code,
            'operation_ulid' => 'op_r109_c_h1',
        ]);
        $h2 = $pkpService->handoffPickup(1, 1, (int) $booked['pickup']->id, [
            'pickup_code' => $booked['pickup']->pickup_code,
            'operation_ulid' => 'op_r109_c_h2',
        ]);
        $this->assertSame(200, $h1['status_code']);
        $this->assertSame(409, $h2['status_code']);
    }

    public function test_fixture_d_out_of_area_422_and_courier_race_409(): void
    {
        $elig = app(DeliveryZoneService::class)->evaluateEligibility(1, 1, [
            'postcode' => 'SO53 4ZZ',
            'cart_total_pence' => 2500,
        ]);
        $this->assertSame(422, $elig['status_code']);

        $cdService = app(CourierDispatchService::class);
        $cdState = $cdService->getDispatchesState(1, 1);
        $courier = $cdState['couriers'][0];

        $d1 = $cdService->assignDispatch(1, 1, [
            'order_id' => 9001,
            'courier_id' => $courier->id,
            'kitchen_status' => 'READY_FOR_HANDOFF',
            'operation_ulid' => 'op_r109_d_1',
        ]);
        $d2 = $cdService->assignDispatch(1, 1, [
            'order_id' => 9001,
            'courier_id' => $courier->id,
            'kitchen_status' => 'READY_FOR_HANDOFF',
            'operation_ulid' => 'op_r109_d_2',
        ]);
        $this->assertSame(201, $d1['status_code']);
        $this->assertSame(409, $d2['status_code']);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $service = app(ChannelIsolationVerificationService::class);
        $first = $service->verifyBranch(1, 1, ['run_key' => 'r109_e_rep']);
        $replay = $service->verifyBranch(1, 1, ['run_key' => 'r109_e_rep']);

        $this->assertFalse($first['idempotent_replay']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/channels/isolation/runs?branch_id=2')
            ->assertStatus(403);
    }
}
