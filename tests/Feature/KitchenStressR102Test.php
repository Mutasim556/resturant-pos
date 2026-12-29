<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Business\Services\KitchenStressVerificationService;
use Tests\TestCase;

class KitchenStressR102Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('kitchen_stress_runs')) {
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

    public function test_fixture_a_50_order_peak_burst_passes_all_invariants(): void
    {
        $service = app(KitchenStressVerificationService::class);
        $now = now();

        for ($i = 1; $i <= 50; $i++) {
            $orderId = DB::table('orders')->insertGetId([
                'business_id' => 1,
                'branch_id' => 1,
                'order_ulid' => 'ord_' . Str::ulid(),
                'order_number' => 'SNG-20261221-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'status' => 'ACCEPTED',
                'kitchen_status' => 'QUEUED',
                'total_pence' => 1299,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('kitchen_tasks')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => 1,
                'branch_id' => 1,
                'order_id' => $orderId,
                'kitchen_station_id' => 1,
                'task_ulid' => 'tsk_' . Str::ulid(),
                'generation_key' => 'gen_' . $i,
                'source_line_ref' => 'line_' . $i,
                'quantity' => 1,
                'status' => 'QUEUED',
                'snapshot_json' => json_encode(['item' => 'Test Item ' . $i]),
                'snapshot_hash' => hash('sha256', 'item_' . $i),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('kitchen_wait_time_estimates')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => 1,
                'branch_id' => 1,
                'order_id' => $orderId,
                'channel' => 'TAKEAWAY',
                'backlog_task_count' => 1,
                'min_seconds' => 480,
                'max_seconds' => 840,
                'critical_path_seconds' => 480,
                'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
                'breakdown_json' => json_encode(['source' => 'fixture_a']),
                'computed_at' => $now,
            ]);
        }

        $result = $service->verifyBranch(1, 1, [
            'run_key' => 'fixture_a_peak_50',
            'scenario_code' => 'PEAK_BURST_50',
        ]);

        $this->assertFalse($result['idempotent_replay']);
        $this->assertSame('PASS', $result['run']->status);
        $this->assertSame(50, (int) $result['run']->orders_checked);
        $this->assertSame(50, (int) $result['run']->tasks_checked);
        $this->assertSame(0, (int) $result['run']->lost_ticket_count);
        $this->assertSame(0, (int) $result['run']->duplicate_task_count);
        $this->assertSame(0, (int) $result['run']->corrupt_eta_count);
    }

    public function test_fixture_b_detects_lost_ticket_on_active_kitchen_order(): void
    {
        $now = now();
        DB::table('orders')->insert([
            'business_id' => 1,
            'branch_id' => 1,
            'order_ulid' => 'ord_' . Str::ulid(),
            'order_number' => 'SNG-20261221-9001',
            'status' => 'ACCEPTED',
            'kitchen_status' => 'QUEUED',
            'total_pence' => 999,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service = app(KitchenStressVerificationService::class);
        $result = $service->verifyBranch(1, 1, ['run_key' => 'fixture_b_lost']);

        $this->assertSame('DRIFT_DETECTED', $result['run']->status);
        $this->assertSame(1, (int) $result['run']->lost_ticket_count);
    }

    public function test_fixture_c_detects_ghost_voided_kitchen_task(): void
    {
        $now = now();
        $orderId = DB::table('orders')->insertGetId([
            'business_id' => 1,
            'branch_id' => 1,
            'order_ulid' => 'ord_' . Str::ulid(),
            'order_number' => 'SNG-20261221-9002',
            'status' => 'VOIDED',
            'kitchen_status' => 'CANCELLED',
            'total_pence' => 999,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('kitchen_tasks')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => 1,
            'branch_id' => 1,
            'order_id' => $orderId,
            'kitchen_station_id' => 1,
            'task_ulid' => 'tsk_' . Str::ulid(),
            'generation_key' => 'gen_9002',
            'source_line_ref' => 'line_9002',
            'quantity' => 1,
            'status' => 'PREPARING',
            'snapshot_json' => json_encode(['item' => 'Voided Item']),
            'snapshot_hash' => hash('sha256', 'voided_item'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service = app(KitchenStressVerificationService::class);
        $result = $service->verifyBranch(1, 1, ['run_key' => 'fixture_c_ghost_void']);

        $this->assertSame('DRIFT_DETECTED', $result['run']->status);
        $this->assertSame(1, (int) ($result['run']->summary_json['ghost_voided_count'] ?? 0));
    }

    public function test_fixture_d_detects_duplicate_tasks_and_enforces_run_key_idempotency(): void
    {
        $now = now();
        $orderId = DB::table('orders')->insertGetId([
            'business_id' => 1,
            'branch_id' => 1,
            'order_ulid' => 'ord_' . Str::ulid(),
            'order_number' => 'SNG-20261221-9003',
            'status' => 'ACCEPTED',
            'kitchen_status' => 'QUEUED',
            'total_pence' => 1499,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        for ($k = 0; $k < 2; $k++) {
            DB::table('kitchen_tasks')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => 1,
                'branch_id' => 1,
                'order_id' => $orderId,
                'kitchen_station_id' => 1,
                'task_ulid' => 'tsk_' . Str::ulid(),
                'generation_key' => 'gen_777_' . $k,
                'source_line_ref' => 'line_777',
                'quantity' => 1,
                'status' => 'QUEUED',
                'snapshot_json' => json_encode(['item' => 'Dup Item']),
                'snapshot_hash' => hash('sha256', 'dup_item'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $service = app(KitchenStressVerificationService::class);
        $first = $service->verifyBranch(1, 1, ['run_key' => 'fixture_d_dup_storm']);
        $replay = $service->verifyBranch(1, 1, ['run_key' => 'fixture_d_dup_storm']);

        $this->assertSame('DRIFT_DETECTED', $first['run']->status);
        $this->assertSame(1, (int) $first['run']->duplicate_task_count);
        $this->assertTrue($replay['idempotent_replay']);
        $this->assertSame($first['run']->id, $replay['run']->id);
    }

    public function test_fixture_e_enforces_cross_branch_isolation(): void
    {
        $user = User::factory()->create();
        $user->branch_id = 1;
        $user->business_id = 1;

        $this->actingAs($user)
            ->getJson('/restaurant/kitchen/stress/runs?branch_id=2')
            ->assertStatus(403);

        $this->actingAs($user)
            ->postJson('/restaurant/kitchen/stress/verify', ['branch_id' => 2, 'run_key' => 'cross_branch_attempt'])
            ->assertStatus(403);
    }
}
