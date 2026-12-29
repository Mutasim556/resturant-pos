<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\FloorTableService;
use Modules\Business\Services\WaitlistService;
use Tests\TestCase;

class WaitlistR105Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('waitlist_entries')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_join_and_deterministic_queue_rank(): void
    {
        $service = app(WaitlistService::class);
        $p1 = $service->joinWaitlist(1, 1, [
            'guest_display_name' => 'Party One',
            'contact_masked' => '****1111',
            'party_size' => 2,
            'operation_ulid' => 'op_wl_a1',
        ]);
        $p2 = $service->joinWaitlist(1, 1, [
            'guest_display_name' => 'Party Two',
            'contact_masked' => '****2222',
            'party_size' => 4,
            'operation_ulid' => 'op_wl_a2',
        ]);

        $this->assertSame(201, $p1['status_code']);
        $this->assertSame(201, $p2['status_code']);
        $this->assertSame('ILLUSTRATIVE_UNVERIFIED', $p1['entry']->calibration_status);

        $state = $service->getWaitlist(1, 1);
        $this->assertSame(1, $state['entries'][0]->queue_rank);
        $this->assertSame(2, $state['entries'][1]->queue_rank);
    }

    public function test_fixture_b_notify_dev_stub_records_queued_dev_stub(): void
    {
        $service = app(WaitlistService::class);
        $p1 = $service->joinWaitlist(1, 1, [
            'guest_display_name' => 'Notify Guest',
            'party_size' => 2,
            'operation_ulid' => 'op_wl_b_join',
        ]);

        $notified = $service->notifyEntry(1, 1, (int) $p1['entry']->id, [
            'expected_version' => 1,
            'operation_ulid' => 'op_wl_b_notify',
        ]);

        $this->assertSame(200, $notified['status_code']);
        $this->assertSame('QUEUED_DEV_STUB', $notified['dispatch_status']);
        $this->assertSame('NOTIFIED', $notified['entry']->status);
    }

    public function test_fixture_c_double_seating_prevention_returns_409(): void
    {
        $floor = app(FloorTableService::class)->getFloorState(1, 1);
        $t01 = collect($floor['tables'])->firstWhere('table_code', 'T-01');

        $service = app(WaitlistService::class);
        $p1 = $service->joinWaitlist(1, 1, ['guest_display_name' => 'P1', 'operation_ulid' => 'op_wl_c_j1']);
        $p2 = $service->joinWaitlist(1, 1, ['guest_display_name' => 'P2', 'operation_ulid' => 'op_wl_c_j2']);

        $seat1 = $service->seatEntry(1, 1, (int) $p1['entry']->id, [
            'dining_table_id' => $t01->id,
            'operation_ulid' => 'op_wl_c_s1',
        ]);
        $seat2 = $service->seatEntry(1, 1, (int) $p2['entry']->id, [
            'dining_table_id' => $t01->id,
            'operation_ulid' => 'op_wl_c_s2',
        ]);

        $this->assertSame(200, $seat1['status_code']);
        $this->assertSame('SEATED', $seat1['entry']->status);
        $this->assertSame(409, $seat2['status_code']);
        $this->assertSame('TABLE_ALREADY_OCCUPIED', $seat2['error']);
    }

    public function test_fixture_d_expire_with_reason_advances_queue_rank(): void
    {
        $service = app(WaitlistService::class);
        $p1 = $service->joinWaitlist(1, 1, ['guest_display_name' => 'P1', 'operation_ulid' => 'op_wl_d_j1']);
        $p2 = $service->joinWaitlist(1, 1, ['guest_display_name' => 'P2', 'operation_ulid' => 'op_wl_d_j2']);

        $expired = $service->transitionWithReason(1, 1, (int) $p1['entry']->id, 'EXPIRED', [
            'reason_code' => 'HOLD_EXPIRED',
            'operation_ulid' => 'op_wl_d_exp',
        ]);
        $this->assertSame(200, $expired['status_code']);
        $this->assertSame('EXPIRED', $expired['entry']->status);

        $state = $service->getWaitlist(1, 1);
        $p2After = collect($state['entries'])->firstWhere('id', $p2['entry']->id);
        $this->assertSame(1, $p2After->queue_rank);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $service = app(WaitlistService::class);
        $first = $service->joinWaitlist(1, 1, ['guest_display_name' => 'Replay', 'operation_ulid' => 'op_wl_e_rep']);
        $replay = $service->joinWaitlist(1, 1, ['guest_display_name' => 'Replay', 'operation_ulid' => 'op_wl_e_rep']);

        $this->assertFalse($first['idempotent_replay']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/dine-in/waitlist/state?branch_id=2')
            ->assertStatus(403);
    }
}
