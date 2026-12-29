<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kitchen_wait_time_estimates')) {
            Schema::create('kitchen_wait_time_estimates', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('channel', 32)->default('TAKEAWAY');
                $table->unsignedInteger('backlog_task_count')->default(0);
                $table->unsignedInteger('min_seconds');
                $table->unsignedInteger('max_seconds');
                $table->unsignedInteger('critical_path_seconds')->default(0);
                $table->string('calibration_status', 48)->default('ILLUSTRATIVE_UNVERIFIED');
                $table->json('breakdown_json');
                $table->timestamp('computed_at')->useCurrent();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_wait_time_estimates');
    }
};
