<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_manual_discount_policies', function (Blueprint $table) {
            $table->id();
            $table->ulid('policy_uid')->unique();
            $table->string('business_id', 64)->index();
            $table->string('branch_id', 64)->nullable()->index();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->json('applicable_roles')->nullable();
            $table->boolean('allow_percentage')->default(true);
            $table->unsignedInteger('cashier_max_percentage_bps')->nullable();
            $table->boolean('allow_fixed_amount')->default(true);
            $table->unsignedBigInteger('cashier_max_fixed_pence')->nullable();
            $table->unsignedInteger('supervisor_max_percentage_bps')->nullable();
            $table->unsignedBigInteger('supervisor_max_fixed_pence')->nullable();
            $table->unsignedInteger('approval_expiry_seconds')->default(300);
            $table->boolean('allow_self_approval')->default(false);
            $table->boolean('allow_promotion_stacking')->default(false);
            $table->boolean('offline_enabled')->default(false);
            $table->unsignedInteger('offline_max_percentage_bps')->nullable();
            $table->unsignedBigInteger('offline_max_fixed_pence')->nullable();
            $table->json('reason_categories')->nullable();
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_until')->nullable();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('status', 32)->default('draft')->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('restaurant_manual_discount_requests', function (Blueprint $table) {
            $table->id();
            $table->ulid('request_uid')->unique();
            $table->string('business_id', 64)->index();
            $table->string('branch_id', 64)->nullable()->index();
            $table->string('device_id', 64)->nullable();
            $table->foreignId('policy_id')->constrained('restaurant_manual_discount_policies');
            $table->unsignedInteger('policy_version');
            $table->unsignedBigInteger('requested_by')->index();
            $table->string('cart_reference', 120)->index();
            $table->unsignedInteger('cart_version')->default(1);
            $table->string('discount_type', 32);
            $table->unsignedBigInteger('requested_value');
            $table->unsignedBigInteger('eligible_subtotal_pence');
            $table->unsignedBigInteger('effective_discount_pence');
            $table->string('reason_category', 100);
            $table->string('reason_text', 500)->nullable();
            $table->string('context_hash', 64);
            $table->string('status', 32)->default('REQUESTED')->index();
            $table->boolean('requires_approval')->default(false);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('denied_by')->nullable();
            $table->timestamp('denied_at')->nullable();
            $table->string('denial_reason', 500)->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('idempotency_key', 120)->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'idempotency_key'], 'uniq_manual_discount_idempotency');
        });

        Schema::create('restaurant_manual_discount_audits', function (Blueprint $table) {
            $table->id();
            $table->ulid('audit_uid')->unique();
            $table->string('business_id', 64)->index();
            $table->string('branch_id', 64)->nullable();
            $table->string('device_id', 64)->nullable();
            $table->unsignedBigInteger('request_id')->nullable()->index();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->unsignedBigInteger('approver_id')->nullable();
            $table->string('event_type', 64)->index();
            $table->string('decision', 32);
            $table->string('reason', 500)->nullable();
            $table->unsignedBigInteger('requested_value')->default(0);
            $table->unsignedBigInteger('effective_discount_pence')->default(0);
            $table->unsignedBigInteger('eligible_subtotal_pence')->default(0);
            $table->unsignedBigInteger('previous_total_pence')->default(0);
            $table->unsignedBigInteger('resulting_total_pence')->default(0);
            $table->unsignedInteger('policy_version')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_manual_discount_audits');
        Schema::dropIfExists('restaurant_manual_discount_requests');
        Schema::dropIfExists('restaurant_manual_discount_policies');
    }
};
