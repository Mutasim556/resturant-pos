<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Business\Services\FloorTableService;
use Tests\TestCase;

class FloorTableR103Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('floor_zones')) {
            $this->artisan('migrate');
        }

        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function ($table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('order_ulid', 64)->nullable();
                $table->string('order_number', 64)->nullable();
                $table->string('status', 32)->default('ACCEPTED');
                $table->string('kitchen_status', 32)->default('QUEUED');
                $table->integer('total_pence')->default(0);
                $table->timestamps();
            });
        }
    }

    public function test_fixture_a_seat_table_and_open_tab(): void
    {
        $service = app(FloorTableService::class);
        $state = $service->getFloorState(1, 1);
        $t02 = collect($state['tables'])->firstWhere('table_code', 'T-02');
        $this->assertNotNull($t02);

        $orderId = DB::table('orders')->insertGetId([
            'business_id' => 1,
            'branch_id' => 1,
            'order_ulid' => 'ord_' . Str::ulid(),
            'order_number' => 'ORD-20261220-004',
            'status' => 'ACCEPTED',
            'total_pence' => 2196,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $res = $service->seatTable(1, 1, (int) $t02->id, [
            'guest_count' => 2,
            'order_id' => $orderId,
            'operation_ulid' => 'op_fixture_a',
        ]);

        $this->assertSame(200, $res['status_code']);
        $this->assertSame('OCCUPIED', $res['table']->status);
        $this->assertSame(2, (int) $res['table']->table_version);
        $this->assertSame($orderId, (int) $res['table']->active_order_id);
    }

    public function test_fixture_b_double_seating_prevention_returns_409(): void
    {
        $service = app(FloorTableService::class);
        $state = $service->getFloorState(1, 1);
        $t01 = collect($state['tables'])->firstWhere('table_code', 'T-01');

        $first = $service->seatTable(1, 1, (int) $t01->id, [
            'guest_count' => 2,
            'operation_ulid' => 'op_fixture_b_1',
        ]);
        $second = $service->seatTable(1, 1, (int) $t01->id, [
            'guest_count' => 2,
            'operation_ulid' => 'op_fixture_b_2',
        ]);

        $this->assertSame(200, $first['status_code']);
        $this->assertSame(409, $second['status_code']);
        $this->assertSame('TABLE_ALREADY_OCCUPIED', $second['error']);
    }

    public function test_fixture_c_merge_and_transfer_preserve_order_identity(): void
    {
        $service = app(FloorTableService::class);
        $state = $service->getFloorState(1, 1);
        $tables = collect($state['tables'])->keyBy('table_code');

        $merge = $service->mergeTables(1, 1, [
            'primary_table_id' => (int) $tables['T-03']->id,
            'secondary_table_id' => (int) $tables['T-04']->id,
            'operation_ulid' => 'op_fixture_c_merge',
        ]);
        $this->assertSame(200, $merge['status_code']);
        $this->assertSame(6, $merge['combined_capacity']);

        $orderId = DB::table('orders')->insertGetId([
            'business_id' => 1,
            'branch_id' => 1,
            'order_ulid' => 'ord_' . Str::ulid(),
            'order_number' => 'ORD-20261220-005',
            'status' => 'ACCEPTED',
            'total_pence' => 1500,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service->seatTable(1, 1, (int) $tables['T-02']->id, [
            'order_id' => $orderId,
            'operation_ulid' => 'op_fixture_c_seat',
        ]);

        $transfer = $service->transferTable(1, 1, (int) $tables['T-02']->id, [
            'to_table_id' => (int) $tables['T-01']->id,
            'operation_ulid' => 'op_fixture_c_transfer',
        ]);
        $this->assertSame(200, $transfer['status_code']);

        $t01After = DB::table('dining_tables')->where('id', $tables['T-01']->id)->first();
        $t02After = DB::table('dining_tables')->where('id', $tables['T-02']->id)->first();
        $this->assertSame('OCCUPIED', $t01After->status);
        $this->assertSame($orderId, (int) $t01After->active_order_id);
        $this->assertSame('DIRTY', $t02After->status);
    }

    public function test_fixture_d_server_assignment_and_dirty_clean_transitions(): void
    {
        $service = app(FloorTableService::class);
        $state = $service->getFloorState(1, 1);
        $t02 = collect($state['tables'])->firstWhere('table_code', 'T-02');

        $server = User::factory()->create();

        $assign = $service->assignServer(1, 1, (int) $t02->id, [
            'assigned_server_id' => $server->id,
            'operation_ulid' => 'op_fixture_d_assign',
        ]);
        $this->assertSame(200, $assign['status_code']);

        $dirty = $service->updateStatus(1, 1, (int) $t02->id, [
            'status' => 'DIRTY',
            'operation_ulid' => 'op_fixture_d_dirty',
        ]);
        $this->assertSame(200, $dirty['status_code']);

        $clean = $service->updateStatus(1, 1, (int) $t02->id, [
            'status' => 'AVAILABLE',
            'operation_ulid' => 'op_fixture_d_clean',
        ]);
        $this->assertSame(200, $clean['status_code']);

        $t02After = DB::table('dining_tables')->where('id', $t02->id)->first();
        $this->assertSame('AVAILABLE', $t02After->status);
        $this->assertSame($server->id, (int) $t02After->assigned_server_id);
    }

    public function test_fixture_e_idempotent_replay_and_cross_branch_isolation(): void
    {
        $service = app(FloorTableService::class);
        $state = $service->getFloorState(1, 1);
        $t01 = collect($state['tables'])->firstWhere('table_code', 'T-01');

        $first = $service->seatTable(1, 1, (int) $t01->id, ['operation_ulid' => 'op_fixture_e_replay']);
        $replay = $service->seatTable(1, 1, (int) $t01->id, ['operation_ulid' => 'op_fixture_e_replay']);
        $this->assertFalse($first['idempotent_replay']);
        $this->assertTrue($replay['idempotent_replay']);

        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/dine-in/floor/state?branch_id=2')
            ->assertStatus(403);

        $this->actingAs($user)
            ->postJson("/restaurant/dine-in/tables/{$t01->id}/seat", ['branch_id' => 2])
            ->assertStatus(403);
    }
}
