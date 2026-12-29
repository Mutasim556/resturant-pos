<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('offline_cash_allowances')) {
            Schema::create('offline_cash_allowances', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->string('device_id', 64);
                $table->unsignedBigInteger('max_allowance_pence')->default(25000);
                $table->unsignedBigInteger('used_pence')->default(0);
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedInteger('policy_version')->default(1);
                $table->timestamps();

                $table->unique(['branch_id', 'device_id']);
            });
        }

        if (! Schema::hasTable('offline_cash_journals')) {
            Schema::create('offline_cash_journals', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->string('device_id', 64);
                $table->string('journal_ulid', 64);
                $table->string('checkout_key', 128);
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('order_number', 64);
                $table->unsignedBigInteger('payable_pence');
                $table->unsignedBigInteger('tendered_pence');
                $table->unsignedBigInteger('change_pence');
                $table->string('kitchen_handoff_mode', 64)->default('MANUAL_OFFLINE_TICKET');
                $table->string('status', 32)->default('PENDING_RECONCILIATION');
                $table->timestamp('reconciled_at')->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'journal_ulid']);
            });
        }

        if (! Schema::hasTable('offline_cash_journal_audits')) {
            Schema::create('offline_cash_journal_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->string('journal_ulid', 64)->nullable()->index();
                $table->string('event_type', 64);
                $table->string('reason_code', 64)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_cash_journal_audits');
        Schema::dropIfExists('offline_cash_journals');
        Schema::dropIfExists('offline_cash_allowances');
    }
};
