<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kitchen_tasks')) {
            Schema::create('kitchen_tasks', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('kitchen_station_id')->index();
                $table->string('task_ulid', 64);
                $table->string('generation_key', 128);
                $table->string('source_line_ref', 64);
                $table->unsignedInteger('quantity')->default(1);
                $table->string('status', 32)->default('QUEUED_DEV');
                $table->json('snapshot_json');
                $table->string('snapshot_hash', 64);
                $table->string('calibration_status', 48)->default('ILLUSTRATIVE_UNVERIFIED');
                $table->timestamps();

                $table->unique(['branch_id', 'task_ulid'], 'kt_branch_task_ulid_uq');
            });
        }

        if (! Schema::hasTable('kitchen_task_dependencies')) {
            Schema::create('kitchen_task_dependencies', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('kitchen_task_id');
                $table->unsignedBigInteger('depends_on_task_id');
                $table->string('dependency_type', 32)->default('PREP_BEFORE_PACK');

                $table->unique(['kitchen_task_id', 'depends_on_task_id'], 'ktd_task_dep_uq');
            });
        }

        if (! Schema::hasTable('kitchen_task_generations')) {
            Schema::create('kitchen_task_generations', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('generation_key', 128);
                $table->unsignedInteger('task_count')->default(0);
                $table->string('snapshot_hash', 64);
                $table->json('response_json');
                $table->timestamps();

                $table->unique(['branch_id', 'generation_key'], 'ktg_branch_gen_key_uq');
            });
        }

        if (! Schema::hasTable('kitchen_task_generation_audits')) {
            Schema::create('kitchen_task_generation_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('generation_key', 128);
                $table->string('event_type', 64);
                $table->unsignedInteger('task_count')->default(0);
                $table->string('snapshot_hash', 64);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_task_generation_audits');
        Schema::dropIfExists('kitchen_task_generations');
        Schema::dropIfExists('kitchen_task_dependencies');
        Schema::dropIfExists('kitchen_tasks');
    }
};
