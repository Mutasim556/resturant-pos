<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('online_payment_intents')) {
            Schema::create('online_payment_intents', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('order_ulid', 64);
                $table->string('provider', 32)->default('MOCK_SANDBOX');
                $table->string('provider_ref', 64);
                $table->unsignedInteger('amount_pence');
                $table->string('currency', 8)->default('GBP');
                $table->string('status', 32)->default('INITIATED'); // INITIATED|PENDING|SANDBOX_PAID|FAILED|EXPIRED
                $table->unsignedInteger('payment_version')->default(1);
                $table->string('operation_ulid', 64);
                $table->dateTime('confirmed_at')->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'online_pay_intents_branch_op_uq');
                $table->index(['branch_id', 'order_ulid'], 'online_pay_intents_order_idx');
            });
        }

        if (! Schema::hasTable('online_payment_webhooks')) {
            Schema::create('online_payment_webhooks', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('webhook_event_id', 64);
                $table->boolean('signature_valid')->default(false);
                $table->string('payload_hash', 64);
                $table->string('processing_status', 32); // PROCESSED|DUPLICATE_IGNORED|REJECTED_SIGNATURE
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'webhook_event_id'], 'online_pay_wh_branch_evt_uq');
            });
        }

        if (! Schema::hasTable('online_payment_audits')) {
            Schema::create('online_payment_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('payment_intent_id')->nullable();
                $table->string('event_type', 48);
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['payment_intent_id', 'created_at'], 'online_pay_audits_intent_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('online_payment_audits');
        Schema::dropIfExists('online_payment_webhooks');
        Schema::dropIfExists('online_payment_intents');
    }
};
