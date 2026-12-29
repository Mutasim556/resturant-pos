<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('code', 32);
                $table->string('discount_type', 24)->default('PERCENT_CAPPED'); // FIXED_PENCE|PERCENT_CAPPED
                $table->unsignedInteger('discount_value')->default(10);
                $table->unsignedInteger('max_discount_pence')->default(500);
                $table->unsignedInteger('min_spend_pence')->default(1500);
                $table->unsignedInteger('max_total_uses')->default(100);
                $table->unsignedInteger('uses_count')->default(0);
                $table->unsignedInteger('per_customer_limit')->default(1);
                $table->json('channel_scope_json')->nullable();
                $table->dateTime('expires_at')->nullable();
                $table->string('status', 24)->default('ACTIVE'); // ACTIVE|PAUSED|EXPIRED|REVOKED
                $table->unsignedInteger('voucher_version')->default(1);
                $table->timestamps();

                $table->unique(['branch_id', 'code'], 'vouchers_branch_code_uq');
            });
        }

        if (! Schema::hasTable('voucher_redemptions')) {
            Schema::create('voucher_redemptions', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('voucher_id');
                $table->unsignedBigInteger('customer_account_id')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->unsignedInteger('discount_pence');
                $table->string('accounting_bucket', 32)->default('PROMO_CONTRA_DEV');
                $table->string('status', 24)->default('APPLIED'); // RESERVED|APPLIED|RELEASED
                $table->string('operation_ulid', 64);
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'voucher_redemptions_branch_op_uq');
            });
        }

        if (! Schema::hasTable('voucher_audits')) {
            Schema::create('voucher_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('voucher_id')->nullable();
                $table->string('operation_ulid', 64);
                $table->string('event_type', 48);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['branch_id', 'created_at'], 'voucher_audits_branch_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_audits');
        Schema::dropIfExists('voucher_redemptions');
        Schema::dropIfExists('vouchers');
    }
};
