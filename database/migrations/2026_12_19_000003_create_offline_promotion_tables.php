<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('restaurant_offline_promotion_policies')) {
            Schema::create('restaurant_offline_promotion_policies', function (Blueprint $table) {
            $table->id();
            $table->ulid('policy_uid')->unique();
            $table->string('business_id', 64)->index();
            $table->unsignedBigInteger('promotion_id')->index();
            $table->unsignedInteger('promotion_version_number')->default(1);
            $table->string('branch_id', 64)->nullable()->index();
            $table->string('connectivity_mode', 40)->default('ONLINE_ONLY');
            $table->string('category', 40)->default('ONLINE_ONLY');
            $table->unsignedInteger('max_snapshot_age_seconds')->default(3600);
            $table->unsignedInteger('authority_expiry_seconds')->default(14400);
            $table->boolean('requires_quota_grant')->default(false);
            $table->boolean('requires_customer_verification')->default(false);
            $table->string('status', 32)->default('draft')->index();
            $table->unsignedInteger('version_number')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        }

        if (!Schema::hasTable('restaurant_promotion_quota_grants')) {
            Schema::create('restaurant_promotion_quota_grants', function (Blueprint $table) {
            $table->id();
            $table->ulid('grant_uid')->unique();
            $table->string('business_id', 64)->index();
            $table->unsignedBigInteger('promotion_id')->index();
            $table->unsignedInteger('promotion_version_number')->default(1);
            $table->unsignedBigInteger('parent_grant_id')->nullable()->index();
            $table->string('scope_type', 24); // GLOBAL, BRANCH, DEVICE
            $table->string('branch_id', 64)->nullable()->index();
            $table->string('device_id', 64)->nullable()->index();
            $table->unsignedInteger('issued_quantity');
            $table->unsignedInteger('reserved_quantity')->default(0);
            $table->unsignedInteger('consumed_quantity')->default(0);
            $table->unsignedInteger('delegated_quantity')->default(0);
            $table->unsignedBigInteger('issued_budget_pence')->nullable();
            $table->unsignedBigInteger('consumed_budget_pence')->default(0);
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('status', 32)->default('ACTIVE')->index();
            $table->unsignedInteger('version_number')->default(1);
            $table->timestamps();
        });
        }

        if (!Schema::hasTable('restaurant_promotion_quota_events')) {
            Schema::create('restaurant_promotion_quota_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('event_uid')->unique();
            $table->string('business_id', 64)->index();
            $table->unsignedBigInteger('grant_id')->index();
            $table->string('branch_id', 64)->nullable();
            $table->string('device_id', 64)->nullable();
            $table->string('event_type', 32);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('budget_pence')->default(0);
            $table->string('idempotency_key', 120);
            $table->string('status', 32)->default('APPLIED');
            $table->string('reason', 500)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->nullable();

            $table->unique(['business_id', 'idempotency_key'], 'uniq_promo_quota_event_idempotency');
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_promotion_quota_events');
        Schema::dropIfExists('restaurant_promotion_quota_grants');
        Schema::dropIfExists('restaurant_offline_promotion_policies');
    }
};
