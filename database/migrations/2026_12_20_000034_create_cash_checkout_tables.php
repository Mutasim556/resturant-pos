<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cash_drawer_events')) {
            Schema::create('cash_drawer_events', function (Blueprint $table) {
                $table->id();
                $table->string('event_ulid', 64)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('shift_ulid', 64)->index();
                $table->string('order_ulid', 64)->index();
                $table->string('attempt_ulid', 64)->index();
                $table->string('checkout_key', 100);
                $table->string('event_type', 48);
                $table->bigInteger('amount_pence');
                $table->bigInteger('signed_delta_pence');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('cash_checkout_operations')) {
            Schema::create('cash_checkout_operations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('checkout_key', 100);
                $table->string('order_ulid', 64)->index();
                $table->string('shift_ulid', 64)->index();
                $table->string('attempt_ulid', 64)->index();
                $table->bigInteger('payable_pence');
                $table->bigInteger('tendered_pence');
                $table->bigInteger('change_pence');
                $table->longText('response_json')->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'checkout_key'], 'cco_branch_key_unique');
            });
        }

        if (! Schema::hasTable('cash_checkout_audits')) {
            Schema::create('cash_checkout_audits', function (Blueprint $table) {
                $table->id();
                $table->string('audit_ulid', 64)->unique();
                $table->string('order_ulid', 64)->index();
                $table->string('shift_ulid', 64)->index();
                $table->string('checkout_key', 100);
                $table->string('event_type', 48);
                $table->json('totals_json');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
