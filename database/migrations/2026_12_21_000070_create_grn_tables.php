<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('goods_received_notes')) {
            Schema::create('goods_received_notes', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('purchase_order_id');
                $table->unsignedBigInteger('stock_location_id');
                $table->string('grn_number', 48);
                $table->string('status', 24)->default('POSTED_DEV');
                $table->boolean('discrepancy_flag')->default(false);
                $table->unsignedBigInteger('received_by_id')->nullable();
                $table->dateTime('received_at');
                $table->string('operation_ulid', 64);
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'grn_branch_op_uq');
            });
        }

        if (! Schema::hasTable('grn_lines')) {
            Schema::create('grn_lines', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('grn_id');
                $table->unsignedBigInteger('purchase_order_line_id');
                $table->unsignedBigInteger('ingredient_id');
                $table->string('unit_code', 16)->default('kg');
                $table->unsignedInteger('qty_accepted')->default(0);
                $table->unsignedInteger('qty_damaged')->default(0);
                $table->unsignedInteger('qty_short')->default(0);
                $table->unsignedInteger('qty_over')->default(0);
                $table->string('batch_code', 64)->nullable();
                $table->date('expiry_date')->nullable();
                $table->unsignedInteger('unit_cost_pence')->default(0);
                $table->string('discrepancy_reason_code', 64)->nullable();
                $table->string('discrepancy_note', 255)->nullable();
                $table->timestamps();

                $table->index(['grn_id'], 'grn_lines_grn_idx');
            });
        }

        if (! Schema::hasTable('grn_audits')) {
            Schema::create('grn_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('grn_id');
                $table->unsignedBigInteger('purchase_order_id');
                $table->string('operation_ulid', 64);
                $table->string('event_type', 48);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['grn_id', 'created_at'], 'grn_audits_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('grn_audits');
        Schema::dropIfExists('grn_lines');
        Schema::dropIfExists('goods_received_notes');
    }
};
