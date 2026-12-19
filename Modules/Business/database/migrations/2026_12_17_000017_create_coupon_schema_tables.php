<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('restaurant_coupons')) {
            Schema::create('restaurant_coupons', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('promotion_id')->nullable()->index();
                $table->string('display_code', 64);
                $table->string('normalized_code', 64);
                $table->string('name', 160);
                $table->text('description')->nullable();
                $table->string('code_mode', 32)->default('manual');
                $table->string('lifecycle_status', 32)->default('draft');
                $table->unsignedInteger('total_limit')->nullable();
                $table->unsignedInteger('per_customer_limit')->nullable();
                $table->boolean('requires_verified_identity')->default(false);
                $table->boolean('requires_first_order')->default(false);
                $table->unsignedInteger('committed_count')->default(0);
                $table->unsignedInteger('reserved_count')->default(0);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['business_id', 'normalized_code'], 'uq_business_normalized_coupon_code');
            });
        }

        if (!Schema::hasTable('restaurant_coupon_customer_quotas')) {
            Schema::create('restaurant_coupon_customer_quotas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('coupon_id');
                $table->string('customer_id', 128);
                $table->unsignedInteger('committed_count')->default(0);
                $table->unsignedInteger('reserved_count')->default(0);
                $table->timestamps();

                $table->unique(['coupon_id', 'customer_id'], 'uq_coupon_customer_quota');
            });
        }

        if (!Schema::hasTable('restaurant_coupon_reservations')) {
            Schema::create('restaurant_coupon_reservations', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('coupon_id')->index();
                $table->string('idempotency_key', 128);
                $table->string('request_hash', 64);
                $table->string('customer_id', 128)->nullable()->index();
                $table->string('branch_id', 64)->nullable();
                $table->string('counter_id', 64)->nullable();
                $table->string('status', 32)->default('reserved');
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('committed_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->string('release_reason', 160)->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'idempotency_key'], 'uq_business_coupon_idempotency');
            });
        }

        if (!Schema::hasTable('restaurant_first_order_claims')) {
            Schema::create('restaurant_first_order_claims', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->string('customer_id', 128);
                $table->unsignedBigInteger('coupon_id');
                $table->uuid('reservation_uuid');
                $table->string('status', 32)->default('reserved');
                $table->timestamps();

                $table->unique(['business_id', 'customer_id'], 'uq_business_customer_first_order');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_first_order_claims');
        Schema::dropIfExists('restaurant_coupon_reservations');
        Schema::dropIfExists('restaurant_coupon_customer_quotas');
        Schema::dropIfExists('restaurant_coupons');
    }
};
