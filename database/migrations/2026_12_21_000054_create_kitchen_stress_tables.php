<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kitchen_stress_runs')) {
            Schema::create('kitchen_stress_runs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('run_key', 100);
                $table->string('scenario_code', 64)->default('FULL_INVARIANTS');
                $table->string('status', 32)->default('PASS'); // PASS | DRIFT_DETECTED
                $table->unsignedInteger('orders_checked')->default(0);
                $table->unsignedInteger('tasks_checked')->default(0);
                $table->unsignedInteger('lost_ticket_count')->default(0);
                $table->unsignedInteger('duplicate_task_count')->default(0);
                $table->unsignedInteger('corrupt_eta_count')->default(0);
                $table->json('summary_json')->nullable();
                $table->unsignedBigInteger('triggered_by')->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'run_key'], 'kitchen_stress_runs_branch_key_uq');
                $table->index(['business_id', 'branch_id', 'created_at'], 'kitchen_stress_runs_scope_idx');
            });
        }

        if (! Schema::hasTable('kitchen_stress_audits')) {
            Schema::create('kitchen_stress_audits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('run_id')->nullable();
                $table->string('event_type', 64);
                $table->string('severity', 16)->default('INFO'); // INFO | WARN | ERROR
                $table->json('details_json')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['branch_id', 'run_id'], 'kitchen_stress_audits_run_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_stress_audits');
        Schema::dropIfExists('kitchen_stress_runs');
    }
};
