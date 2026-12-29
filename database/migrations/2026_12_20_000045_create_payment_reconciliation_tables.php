<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_reconciliation_runs')) {
            Schema::create('payment_reconciliation_runs', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->string('run_key', 128);
                $table->string('scope_type', 32)->default('BRANCH');
                $table->string('scope_ref', 64)->nullable();
                $table->unsignedInteger('drift_count')->default(0);
                $table->json('summary_json');
                $table->string('status', 32)->default('PASS');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'run_key']);
            });
        }

        if (! Schema::hasTable('payment_reconciliation_audits')) {
            Schema::create('payment_reconciliation_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('payment_reconciliation_run_id');
                $table->index('payment_reconciliation_run_id', 'pr_audits_run_id_idx');
                $table->string('scenario_code', 64);
                $table->string('invariant_status', 32);
                $table->bigInteger('delta_pence')->default(0);
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_reconciliation_audits');
        Schema::dropIfExists('payment_reconciliation_runs');
    }
};
