<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_refunds')) {
            Schema::create('order_refunds', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('refund_type', 32)->default('PARTIAL_REFUND');
                $table->string('refund_key', 128);
                $table->unsignedBigInteger('amount_pence');
                $table->json('allocation_json')->nullable();
                $table->string('status', 32)->default('PENDING_DEV_ACK');
                $table->string('provider_ref_masked', 128)->nullable();
                $table->unsignedBigInteger('supervisor_id')->nullable();
                $table->string('reason_code', 64);
                $table->string('reason_note', 255);
                $table->unsignedInteger('refund_version')->default(1);
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'refund_key']);
            });
        }

        if (! Schema::hasTable('order_refund_audits')) {
            Schema::create('order_refund_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('order_refund_id')->nullable()->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('refund_key', 128)->nullable();
                $table->string('event_type', 64);
                $table->unsignedBigInteger('remaining_refundable_pence')->default(0);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->unsignedBigInteger('supervisor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_refund_audits');
        Schema::dropIfExists('order_refunds');
    }
};
