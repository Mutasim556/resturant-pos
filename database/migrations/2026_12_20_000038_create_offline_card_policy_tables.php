<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('deferred_card_records')) {
            Schema::create('deferred_card_records', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->unsignedBigInteger('payment_attempt_id')->nullable();
                $table->string('deferred_ulid', 64)->unique();
                $table->string('reconciliation_key', 128);
                $table->string('provider_ref_masked', 128);
                $table->unsignedBigInteger('amount_pence');
                $table->string('status', 48)->default('PENDING_DEFERRED_SETTLEMENT');
                $table->unsignedInteger('version')->default(1);
                $table->string('recovery_reason', 255)->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'reconciliation_key']);
            });
        }

        if (! Schema::hasTable('offline_card_policy_audits')) {
            Schema::create('offline_card_policy_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('deferred_card_record_id')->nullable()->index();
                $table->string('event_type', 64);
                $table->string('from_status', 48)->nullable();
                $table->string('to_status', 48)->nullable();
                $table->unsignedInteger('from_version')->nullable();
                $table->unsignedInteger('to_version')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_card_policy_audits');
        Schema::dropIfExists('deferred_card_records');
    }
};
