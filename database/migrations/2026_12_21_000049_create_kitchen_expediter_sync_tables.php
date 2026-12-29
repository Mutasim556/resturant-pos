<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kitchen_order_aggregates')) {
            Schema::create('kitchen_order_aggregates', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('aggregate_status', 32)->default('NOT_STARTED');
                $table->unsignedInteger('total_tasks')->default(0);
                $table->unsignedInteger('done_tasks')->default(0);
                $table->unsignedInteger('recalled_tasks')->default(0);
                $table->unsignedInteger('aggregate_version')->default(1);
                $table->timestamp('ready_at')->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'order_id'], 'koa_branch_order_uq');
            });
        }

        if (! Schema::hasTable('kitchen_sync_audits')) {
            Schema::create('kitchen_sync_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('kitchen_task_id')->nullable()->index();
                $table->string('operation_ulid', 64)->nullable()->index();
                $table->string('event_type', 64);
                $table->unsignedInteger('expected_version')->nullable();
                $table->unsignedInteger('server_version')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_sync_audits');
        Schema::dropIfExists('kitchen_order_aggregates');
    }
};
