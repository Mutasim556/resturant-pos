<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_payment_allocations')) {
            Schema::create('order_payment_allocations', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('payment_attempt_id')->nullable();
                $table->string('tender_code', 32);
                $table->unsignedBigInteger('allocated_pence');
                $table->unsignedBigInteger('tendered_pence');
                $table->unsignedBigInteger('change_pence')->default(0);
                $table->string('status', 32)->default('SETTLED_DEV');
                $table->string('operation_ulid', 64);
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid']);
            });
        }

        if (! Schema::hasTable('split_tender_audits')) {
            Schema::create('split_tender_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('operation_ulid', 64)->nullable();
                $table->string('event_type', 64);
                $table->unsignedBigInteger('settled_sum_pence')->default(0);
                $table->unsignedBigInteger('payable_pence')->default(0);
                $table->unsignedBigInteger('change_pence')->default(0);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('split_tender_audits');
        Schema::dropIfExists('order_payment_allocations');
    }
};
