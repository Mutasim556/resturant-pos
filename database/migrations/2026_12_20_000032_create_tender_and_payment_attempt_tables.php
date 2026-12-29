<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tender_definitions')) {
            Schema::create('tender_definitions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('code', 32);
                $table->boolean('enabled_in_dev')->default(true);
                $table->json('capabilities_json')->nullable();
                $table->unsignedInteger('policy_version')->default(1);
                $table->timestamps();

                $table->unique(['business_id', 'branch_id', 'code'], 'td_scope_code_unique');
            });
        }

        if (! Schema::hasTable('payment_attempts')) {
            Schema::create('payment_attempts', function (Blueprint $table) {
                $table->id();
                $table->string('attempt_ulid', 64)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('order_ulid', 64)->index();
                $table->string('tender_code', 32);
                $table->string('attempt_key', 100);
                $table->bigInteger('amount_pence');
                $table->string('currency', 8)->default('GBP');
                $table->string('status', 32)->default('INITIATED');
                $table->string('provider_ref_masked', 64)->nullable();
                $table->string('idempotency_hash', 64)->nullable();
                $table->string('failure_code', 64)->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'attempt_key'], 'pa_branch_key_unique');
            });
        }

        if (! Schema::hasTable('payment_attempt_audits')) {
            Schema::create('payment_attempt_audits', function (Blueprint $table) {
                $table->id();
                $table->string('audit_ulid', 64)->unique();
                $table->string('attempt_ulid', 64)->index();
                $table->string('order_ulid', 64)->index();
                $table->string('event_type', 48);
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
