<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\TakeawayPickupService;
use Tests\TestCase;

class TakeawayPickupR106Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('pickup_slots')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_scheduled_slot_increments_booked_orders_and_assigns_code(): void
    {
        $service = app(TakeawayPickupService::class);
        $state = $service->getPickups(1, 1, '2026-12-21');
        $slot = $state['slots'][0];

        $res = $service->bookPickup(1, 1, [
            'guest_display_name' => 'S. Begum',
            'contact_masked' => '****7319',
            'order_number' => 'ORD-20261221-007',
            'pickup_slot_id' => $slot->id,
            'operation_ulid' => 'op_pkp_a',
        ]);

        $this->assertSame(201, $res['status_code']);
        $this->assertSame('SCHEDULED', $res['pickup']->status);
        $this->assertStringStartsWith('PKP-', $res['pickup']->pickup_code);

        $slotAfter = DB::table('pickup_slots')->where('id', $slot->id)->first();
        $this->assertSame(1, (int) $slotAfter->booked_orders);
    }

    public function test_fixture_b_slot_capacity_throttle_returns_422(): void
    {
        $service = app(TakeawayPickupService::class);
        $state = $service->getPickups(1, 1, '2026-12-21');
        $slot = $state['slots'][0];

        DB::table('pickup_slots')->where('id', $slot->id)->update(['booked_orders' => $slot->max_orders]);

        $res = $service->bookPickup(1, 1, [
            'guest_display_name' => 'Overflow',
            'pickup_slot_id' => $slot->id,
            'operation_ulid' => 'op_pkp_b',
        ]);

        $this->assertSame(422, $res['status_code']);
        $this->assertSame('SLOT_CAPACITY_FULL', $res['error']);
    }

    public function test_fixture_c_code_verification_and_double_handoff_prevention(): void
    {
        $service = app(TakeawayPickupService::class);
        $booked = $service->bookPickup(1, 1, [
            'guest_display_name' => 'Handoff Guest',
            'operation_ulid' => 'op_pkp_c_book',
        ]);

        $wrong = $service->handoffPickup(1, 1, (int) $booked['pickup']->id, [
            'pickup_code' => 'PKP-WRONG',
            'operation_ulid' => 'op_pkp_c_wrong',
        ]);
        $this->assertSame(422, $wrong['status_code']);
        $this->assertSame('INVALID_PICKUP_CODE', $wrong['error']);

        $first = $service->handoffPickup(1, 1, (int) $booked['pickup']->id, [
            'pickup_code' => $booked['pickup']->pickup_code,
            'operation_ulid' => 'op_pkp_c_ok1',
        ]);
        $second = $service->handoffPickup(1, 1, (int) $booked['pickup']->id, [
            'pickup_code' => $booked['pickup']->pickup_code,
            'operation_ulid' => 'op_pkp_c_ok2',
        ]);

        $this->assertSame(200, $first['status_code']);
        $this->assertSame('HANDED_OFF', $first['pickup']->status);
        $this->assertSame(409, $second['status_code']);
        $this->assertSame('ALREADY_HANDED_OFF', $second['error']);
    }

    public function test_fixture_d_unclaimed_requires_reason_and_never_auto_refunds(): void
    {
        $service = app(TakeawayPickupService::class);
        $booked = $service->bookPickup(1, 1, [
            'guest_display_name' => 'Unclaimed Guest',
            'operation_ulid' => 'op_pkp_d_book',
        ]);

        $res = $service->markUnclaimed(1, 1, (int) $booked['pickup']->id, [
            'status' => 'UNCLAIMED_HOLD',
            'reason_code' => 'CUSTOMER_NO_SHOW',
            'operation_ulid' => 'op_pkp_d_unclaimed',
        ]);

        $this->assertSame(200, $res['status_code']);
        $this->assertFalse($res['auto_refund']);
        $this->assertSame('UNCLAIMED_HOLD', $res['pickup']->status);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $service = app(TakeawayPickupService::class);
        $first = $service->bookPickup(1, 1, ['guest_display_name' => 'Replay', 'operation_ulid' => 'op_pkp_e_rep']);
        $replay = $service->bookPickup(1, 1, ['guest_display_name' => 'Replay', 'operation_ulid' => 'op_pkp_e_rep']);

        $this->assertFalse($first['idempotent_replay']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/takeaway/pickups/state?branch_id=2')
            ->assertStatus(403);
    }
}
