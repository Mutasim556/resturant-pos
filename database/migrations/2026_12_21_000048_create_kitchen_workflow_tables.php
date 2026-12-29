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
                if (! Schema::hasColumn('kitchen_tasks', 'workflow_status')) {
                    $table->string('workflow_status', 32)->default('NEW');
                }
                if (! Schema::hasColumn('kitchen_tasks', 'completed_quantity')) {
                    $table->unsignedInteger('completed_quantity')->default(0);
                }
                if (! Schema::hasColumn('kitchen_tasks', 'recall_count')) {
                    $table->unsignedInteger('recall_count')->default(0);
                }
                if (! Schema::hasColumn('kitchen_tasks', 'block_reason_code')) {
                    $table->string('block_reason_code', 64)->nullable();
                }
                if (! Schema::hasColumn('kitchen_tasks', 'task_version')) {
                    $table->unsignedInteger('task_version')->default(1);
                }
                if (! Schema::hasColumn('kitchen_tasks', 'packed_at')) {
                    $table->timestamp('packed_at')->nullable();
                }
                if (! Schema::hasColumn('kitchen_tasks', 'recalled_at')) {
                    $table->timestamp('recalled_at')->nullable();
                }
            });
        }

        if (! Schema::hasTable('kitchen_task_workflow_audits')) {
            Schema::create('kitchen_task_workflow_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('kitchen_task_id')->index();
                $table->string('operation_ulid', 64);
                $table->string('event_type', 64);
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32)->nullable();
                $table->unsignedInteger('from_version')->nullable();
                $table->unsignedInteger('to_version')->nullable();
                $table->unsignedInteger('completed_quantity')->default(0);
                $table->string('reason_code', 64)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'operation_ulid'], 'ktwa_branch_op_uq');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_task_workflow_audits');
    }
};
