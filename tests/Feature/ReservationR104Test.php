<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\FloorTableService;
use Modules\Business\Services\ReservationService;
use Tests\TestCase;

class ReservationR104Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('reservations')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_create_and_allocate_privacy_minimal_reservation(): void
    {
        $floor = app(FloorTableService::class)->getFloorState(1, 1);
        $t01 = collect($floor['tables'])->firstWhere('table_code', 'T-01');

        $service = app(ReservationService::class);
        $res = $service->createReservation(1, 1, [
            'guest_display_name' => 'A. Khan',
            'contact_masked' => '****4812',
            'party_size' => 4,
            'dining_table_id' => $t01->id,
            'slot_start_at' => '2026-12-21 18:00:00',
            'slot_end_at' => '2026-12-21 19:30:00',
            'operation_ulid' => 'op_res_fixture_a',
        ]);

        $this->assertSame(201, $res['status_code']);
        $this->assertSame('CONFIRMED', $res['reservation']->status);
        $this->assertSame('DISABLED_GATE', $res['reservation']->deposit_status);
        $this->assertSame(1, (int) $res['reservation']->reservation_version);
    }

    public function test_fixture_b_double_booking_returns_409_table_slot_conflict(): void
    {
        $floor = app(FloorTableService::class)->getFloorState(1, 1);
        $t01 = collect($floor['tables'])->firstWhere('table_code', 'T-01');

        $service = app(ReservationService::class);
        $first = $service->createReservation(1, 1, [
            'guest_display_name' => 'A. Khan',
            'party_size' => 4,
            'dining_table_id' => $t01->id,
            'slot_start_at' => '2026-12-21 18:00:00',
            'slot_end_at' => '2026-12-21 19:30:00',
            'operation_ulid' => 'op_res_fixture_b_1',
        ]);
        $second = $service->createReservation(1, 1, [
            'guest_display_name' => 'B. Patel',
            'party_size' => 2,
            'dining_table_id' => $t01->id,
            'slot_start_at' => '2026-12-21 18:30:00',
            'slot_end_at' => '2026-12-21 20:00:00',
            'operation_ulid' => 'op_res_fixture_b_2',
        ]);

        $this->assertSame(201, $first['status_code']);
        $this->assertSame(409, $second['status_code']);
        $this->assertSame('TABLE_SLOT_CONFLICT', $second['error']);
    }

    public function test_fixture_c_capacity_exceeded_returns_422(): void
    {
        $service = app(ReservationService::class);
        $res = $service->createReservation(1, 1, [
            'guest_display_name' => 'Large Group',
            'party_size' => 99,
            'slot_start_at' => '2026-12-21 18:00:00',
            'slot_end_at' => '2026-12-21 19:30:00',
            'operation_ulid' => 'op_res_fixture_c',
        ]);

        $this->assertSame(422, $res['status_code']);
        $this->assertSame('CAPACITY_EXCEEDED', $res['error']);
    }

    public function test_fixture_d_deposit_gate_blocks_live_capture(): void
    {
        $service = app(ReservationService::class);
        $res = $service->createReservation(1, 1, [
            'guest_display_name' => 'Deposit Test',
            'party_size' => 2,
            'deposit_capture' => true,
            'deposit_pence' => 1000,
            'operation_ulid' => 'op_res_fixture_d',
        ]);

        $this->assertSame(403, $res['status_code']);
        $this->assertSame('DEPOSIT_GATE_CLOSED', $res['error']);
    }

    public function test_fixture_e_seat_noshow_replay_and_cross_branch_isolation(): void
    {
        $floor = app(FloorTableService::class)->getFloorState(1, 1);
        $t02 = collect($floor['tables'])->firstWhere('table_code', 'T-02');

        $service = app(ReservationService::class);
        $created = $service->createReservation(1, 1, [
            'guest_display_name' => 'C. Smith',
            'party_size' => 2,
            'dining_table_id' => $t02->id,
            'slot_start_at' => '2026-12-21 19:00:00',
            'slot_end_at' => '2026-12-21 20:30:00',
            'operation_ulid' => 'op_res_fixture_e_create',
        ]);

        $replay = $service->createReservation(1, 1, [
            'guest_display_name' => 'C. Smith',
            'party_size' => 2,
            'dining_table_id' => $t02->id,
            'slot_start_at' => '2026-12-21 19:00:00',
            'slot_end_at' => '2026-12-21 20:30:00',
            'operation_ulid' => 'op_res_fixture_e_create',
        ]);
        $this->assertTrue($replay['idempotent_replay']);

        $seated = $service->seatReservation(1, 1, (int) $created['reservation']->id, [
            'expected_version' => 1,
            'operation_ulid' => 'op_res_fixture_e_seat',
        ]);
        $this->assertSame(200, $seated['status_code']);
        $this->assertSame('SEATED', $seated['reservation']->status);

        $tableAfter = DB::table('dining_tables')->where('id', $t02->id)->first();
        $this->assertSame('OCCUPIED', $tableAfter->status);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/dine-in/reservations/state?branch_id=2')
            ->assertStatus(403);
    }
}
