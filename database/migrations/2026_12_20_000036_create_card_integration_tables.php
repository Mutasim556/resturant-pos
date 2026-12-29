<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('card_payment_operations')) {
            Schema::create('card_payment_operations', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('payment_attempt_id')->index();
                $table->string('operation_type', 32);
                $table->string('idempotency_key', 128);
                $table->string('provider_ref_masked', 128)->nullable();
                $table->unsignedBigInteger('amount_pence')->default(0);
                $table->string('outcome_status', 64);
                $table->json('response_json')->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'idempotency_key']);
            });
        }

        if (! Schema::hasTable('card_webhook_events')) {
            Schema::create('card_webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->string('provider_code', 64);
                $table->string('event_id', 128);
                $table->boolean('signature_valid')->default(false);
                $table->unsignedBigInteger('payment_attempt_id')->nullable()->index();
                $table->string('status', 32);
                $table->string('payload_hash', 64);
                $table->timestamp('received_at')->useCurrent();

                $table->unique(['provider_code', 'event_id']);
            });
        }

        if (! Schema::hasTable('card_integration_audits')) {
            Schema::create('card_integration_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('payment_attempt_id')->nullable()->index();
                $table->string('event_type', 64);
                $table->string('from_status', 64)->nullable();
                $table->string('to_status', 64)->nullable();
                $table->string('provider_ref_masked', 128)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('card_integration_audits');
        Schema::dropIfExists('card_webhook_events');
        Schema::dropIfExists('card_payment_operations');
    }
};
