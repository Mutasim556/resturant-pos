<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kitchen_tasks')) {
            Schema::table('kitchen_tasks', function (Blueprint $table) {
                if (! Schema::hasColumn('kitchen_tasks', 'manual_priority_offset')) {
                    $table->integer('manual_priority_offset')->default(0);
                }
                if (! Schema::hasColumn('kitchen_tasks', 'is_expedited')) {
                    $table->boolean('is_expedited')->default(false);
                }
                if (! Schema::hasColumn('kitchen_tasks', 'priority_reason_code')) {
                    $table->string('priority_reason_code', 64)->nullable();
                }
                if (! Schema::hasColumn('kitchen_tasks', 'priority_version')) {
                    $table->unsignedInteger('priority_version')->default(1);
                }
            });
        }

        if (! Schema::hasTable('kitchen_queue_priority_audits')) {
            Schema::create('kitchen_queue_priority_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('kitchen_task_id')->index();
                $table->string('operation_ulid', 64);
                $table->string('event_type', 64);
                $table->integer('from_offset')->default(0);
                $table->integer('to_offset')->default(0);
                $table->string('reason_code', 64);
                $table->string('reason_note', 255);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'operation_ulid'], 'kqpa_branch_op_uq');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_queue_priority_audits');
    }
};
