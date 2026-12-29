<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('supplier_code', 32);
                $table->string('name', 120);
                $table->string('payment_terms', 24)->default('NET_14'); // COD_DEV|NET_7|NET_14|NET_30
                $table->string('contact_masked', 64)->nullable();
                $table->string('status', 24)->default('ACTIVE'); // ACTIVE|SUSPENDED
                $table->timestamps();

                $table->unique(['branch_id', 'supplier_code'], 'suppliers_branch_code_uq');
            });
        }

        if (! Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('supplier_id');
                $table->string('po_number', 48);
                $table->string('status', 32)->default('DRAFT'); // DRAFT|SUBMITTED|APPROVED|PARTIALLY_RECEIVED|RECEIVED|CANCELLED
                $table->unsignedInteger('subtotal_pence')->default(0);
                $table->unsignedInteger('total_pence')->default(0);
                $table->unsignedBigInteger('submitted_by_id')->nullable();
                $table->unsignedBigInteger('approved_by_id')->nullable();
                $table->string('cancel_reason_code', 64)->nullable();
                $table->unsignedInteger('po_version')->default(1);
                $table->string('operation_ulid', 64);
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'po_branch_op_uq');
            });
        }

        if (! Schema::hasTable('purchase_order_lines')) {
            Schema::create('purchase_order_lines', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('purchase_order_id');
                $table->unsignedBigInteger('ingredient_id');
                $table->string('unit_code', 16)->default('kg');
                $table->unsignedInteger('qty_ordered');
                $table->unsignedInteger('unit_cost_pence');
                $table->unsignedInteger('line_total_pence');
                $table->timestamps();

                $table->index(['purchase_order_id'], 'po_lines_po_idx');
            });
        }

        if (! Schema::hasTable('purchase_order_audits')) {
            Schema::create('purchase_order_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('purchase_order_id');
                $table->string('operation_ulid', 64);
                $table->string('event_type', 48);
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['purchase_order_id', 'created_at'], 'po_audits_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_audits');
        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
    }
};
