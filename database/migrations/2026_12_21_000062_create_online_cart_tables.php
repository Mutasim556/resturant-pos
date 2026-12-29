<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('online_carts')) {
            Schema::create('online_carts', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('cart_ulid', 64);
                $table->string('session_token_hash', 64)->nullable();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->string('fulfilment_mode', 16)->default('PICKUP'); // PICKUP|DELIVERY
                $table->unsignedBigInteger('pickup_slot_id')->nullable();
                $table->string('delivery_postcode', 24)->nullable();
                $table->unsignedInteger('cart_version')->default(1);
                $table->timestamps();

                $table->unique(['branch_id', 'cart_ulid'], 'online_carts_branch_ulid_uq');
            });
        }

        if (! Schema::hasTable('online_cart_items')) {
            Schema::create('online_cart_items', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('online_cart_id');
                $table->unsignedBigInteger('menu_item_id');
                $table->string('item_name', 120);
                $table->unsignedBigInteger('variant_id')->nullable();
                $table->json('modifiers_json')->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedInteger('unit_price_pence');
                $table->timestamps();

                $table->index(['online_cart_id'], 'online_cart_items_cart_idx');
            });
        }

        if (! Schema::hasTable('online_order_submissions')) {
            Schema::create('online_order_submissions', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('online_cart_id');
                $table->string('order_ulid', 64);
                $table->string('order_number', 64);
                $table->string('status', 32)->default('DEV_PENDING_PAYMENT');
                $table->unsignedInteger('total_payable_pence');
                $table->string('operation_ulid', 64);
                $table->json('response_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'operation_ulid'], 'online_order_sub_branch_op_uq');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('online_order_submissions');
        Schema::dropIfExists('online_cart_items');
        Schema::dropIfExists('online_carts');
    }
};
