<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kitchen_wait_time_observations')) {
            Schema::create('kitchen_wait_time_observations', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('estimate_id')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('ready_at')->nullable();
                $table->unsignedInteger('actual_seconds');
                $table->unsignedInteger('min_seconds');
                $table->unsignedInteger('max_seconds');
                $table->integer('midpoint_error_seconds');
                $table->boolean('within_range')->default(false);
                $table->boolean('is_outlier')->default(false);
                $table->string('data_origin', 32)->default('DEV_SYNTHETIC');
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'order_id'], 'kwto_branch_order_uq');
            });
        }

        if (! Schema::hasTable('kitchen_calibration_proposals')) {
            Schema::create('kitchen_calibration_proposals', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('kitchen_station_id')->nullable()->index();
                $table->json('proposed_params_json');
                $table->string('reason_note', 255);
                $table->string('status', 32)->default('PENDING_APPROVAL');
                $table->unsignedBigInteger('proposed_by_id');
                $table->unsignedBigInteger('approved_by_id')->nullable();
                $table->unsignedInteger('proposal_version')->default(1);
                $table->string('operation_ulid', 64);
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'kcp_branch_op_uq');
            });
        }

        if (! Schema::hasTable('kitchen_calibration_audits')) {
            Schema::create('kitchen_calibration_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('proposal_id')->nullable()->index();
                $table->string('event_type', 64);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->unsignedBigInteger('approver_id')->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_calibration_audits');
        Schema::dropIfExists('kitchen_calibration_proposals');
        Schema::dropIfExists('kitchen_wait_time_observations');
    }
};
