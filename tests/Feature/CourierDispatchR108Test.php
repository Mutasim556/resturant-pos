<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\CourierDispatchService;
use Tests\TestCase;

class CourierDispatchR108Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('couriers')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_ready_order_dispatch_succeeds(): void
    {
        $service = app(CourierDispatchService::class);
        $state = $service->getDispatchesState(1, 1);
        $courier = $state['couriers'][0];

        $res = $service->assignDispatch(1, 1, [
            'order_number' => 'ORD-20261221-012',
            'courier_id' => $courier->id,
            'kitchen_status' => 'READY_FOR_HANDOFF',
            'operation_ulid' => 'op_cd_a',
        ]);

        $this->assertSame(201, $res['status_code']);
        $this->assertSame('ASSIGNED', $res['dispatch']->status);
        $this->assertSame(1, (int) $res['dispatch']->dispatch_version);
    }

    public function test_fixture_b_premature_dispatch_blocked_with_422(): void
    {
        $service = app(CourierDispatchService::class);
        $state = $service->getDispatchesState(1, 1);
        $courier = $state['couriers'][0];

        $res = $service->assignDispatch(1, 1, [
            'order_number' => 'ORD-20261221-013',
            'courier_id' => $courier->id,
            'kitchen_status' => 'PREPARING',
            'operation_ulid' => 'op_cd_b',
        ]);

        $this->assertSame(422, $res['status_code']);
        $this->assertSame('ORDER_NOT_READY', $res['error']);
    }

    public function test_fixture_c_stale_version_returns_409_conflict(): void
    {
        $service = app(CourierDispatchService::class);
        $state = $service->getDispatchesState(1, 1);
        $courier = $state['couriers'][0];

        $assigned = $service->assignDispatch(1, 1, [
            'courier_id' => $courier->id,
            'kitchen_status' => 'READY_FOR_HANDOFF',
            'operation_ulid' => 'op_cd_c_assign',
        ]);

        $win = $service->confirmPickup(1, 1, (int) $assigned['dispatch']->id, [
            'expected_version' => 1,
            'operation_ulid' => 'op_cd_c_win',
        ]);
        $lose = $service->confirmDelivery(1, 1, (int) $assigned['dispatch']->id, [
            'expected_version' => 1,
            'operation_ulid' => 'op_cd_c_lose',
        ]);

        $this->assertSame(200, $win['status_code']);
        $this->assertSame(409, $lose['status_code']);
        $this->assertSame('STALE_DISPATCH_VERSION', $lose['error']);
    }

    public function test_fixture_d_failed_attempt_and_reassign_to_3p_stub(): void
    {
        $service = app(CourierDispatchService::class);
        $state = $service->getDispatchesState(1, 1);
        $internal = $state['couriers'][0];
        $stub3p = $state['couriers'][1];

        $assigned = $service->assignDispatch(1, 1, [
            'courier_id' => $internal->id,
            'kitchen_status' => 'READY_FOR_HANDOFF',
            'operation_ulid' => 'op_cd_d_assign',
        ]);

        $failed = $service->recordFailedAttempt(1, 1, (int) $assigned['dispatch']->id, [
            'reason_code' => 'NO_ANSWER',
            'expected_version' => 1,
            'operation_ulid' => 'op_cd_d_fail',
        ]);
        $this->assertSame(200, $failed['status_code']);
        $this->assertSame(1, (int) $failed['dispatch']->attempt_count);

        $reassigned = $service->reassignCourier(1, 1, (int) $assigned['dispatch']->id, [
            'courier_id' => $stub3p->id,
            'reason_code' => 'COURIER_REASSIGNED',
            'expected_version' => 2,
            'operation_ulid' => 'op_cd_d_reassign',
        ]);
        $this->assertSame(200, $reassigned['status_code']);
        $this->assertSame($stub3p->id, (int) $reassigned['dispatch']->courier_id);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $service = app(CourierDispatchService::class);
        $state = $service->getDispatchesState(1, 1);
        $courier = $state['couriers'][0];

        $first = $service->assignDispatch(1, 1, [
            'courier_id' => $courier->id,
            'kitchen_status' => 'READY_FOR_HANDOFF',
            'operation_ulid' => 'op_cd_e_rep',
        ]);
        $replay = $service->assignDispatch(1, 1, [
            'courier_id' => $courier->id,
            'kitchen_status' => 'READY_FOR_HANDOFF',
            'operation_ulid' => 'op_cd_e_rep',
        ]);

        $this->assertFalse($first['idempotent_replay']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/delivery/dispatches/state?branch_id=2')
            ->assertStatus(403);
    }
}
