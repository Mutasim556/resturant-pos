<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('channel_isolation_runs')) {
            Schema::create('channel_isolation_runs', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('run_key', 100);
                $table->unsignedInteger('scenario_count')->default(0);
                $table->unsignedInteger('leak_count')->default(0);
                $table->unsignedInteger('conflict_mismatch_count')->default(0);
                $table->json('summary_json')->nullable();
                $table->string('status', 32)->default('PASS'); // PASS|DRIFT_DETECTED|BLOCKED
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'run_key'], 'channel_isolation_runs_branch_key_uq');
                $table->index(['business_id', 'branch_id', 'created_at'], 'channel_isolation_runs_scope_idx');
            });
        }

        if (! Schema::hasTable('channel_isolation_audits')) {
            Schema::create('channel_isolation_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('channel_isolation_run_id');
                $table->string('scenario_code', 64);
                $table->unsignedInteger('expected_code');
                $table->unsignedInteger('observed_code');
                $table->string('invariant_status', 32)->default('PASS');
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['channel_isolation_run_id', 'created_at'], 'channel_isolation_audits_run_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_isolation_audits');
        Schema::dropIfExists('channel_isolation_runs');
    }
};
