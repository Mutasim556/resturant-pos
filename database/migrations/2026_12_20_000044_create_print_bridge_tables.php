<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('printer_assignments')) {
            Schema::create('printer_assignments', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->string('printer_code', 64);
                $table->string('label', 120);
                $table->string('role', 32)->default('RECEIPT');
                $table->string('paper_width', 16)->default('80mm');
                $table->string('transport_mode', 32)->default('DEV_SIM_BRIDGE');
                $table->boolean('drawer_kick_enabled')->default(false);
                $table->string('assigned_register_id', 64)->nullable();
                $table->boolean('active')->default(true);
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();

                $table->unique(['branch_id', 'printer_code']);
            });
        }

        if (! Schema::hasTable('print_jobs')) {
            Schema::create('print_jobs', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('printer_assignment_id')->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('job_ulid', 64)->unique();
                $table->string('idempotency_key', 128);
                $table->string('job_kind', 32)->default('INITIAL_PRINT');
                $table->string('status', 32)->default('DISPATCHED_DEV');
                $table->unsignedInteger('attempt_count')->default(1);
                $table->unsignedInteger('max_attempts')->default(3);
                $table->string('payload_hash', 64);
                $table->string('outcome_reason', 255)->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();

                $table->unique(['branch_id', 'idempotency_key']);
            });
        }

        if (! Schema::hasTable('print_bridge_audits')) {
            Schema::create('print_bridge_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('print_job_id')->nullable()->index();
                $table->unsignedBigInteger('printer_assignment_id')->nullable()->index();
                $table->string('event_type', 64);
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('print_bridge_audits');
        Schema::dropIfExists('print_jobs');
        Schema::dropIfExists('printer_assignments');
    }
};
