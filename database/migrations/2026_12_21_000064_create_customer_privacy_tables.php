<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_accounts')) {
            Schema::create('customer_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->string('email_hash', 64)->unique();
                $table->string('display_name', 100);
                $table->string('phone_masked', 64)->nullable();
                $table->string('status', 32)->default('ACTIVE'); // ACTIVE|ANON_REQUESTED|ANONYMISED
                $table->string('password')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_addresses')) {
            Schema::create('customer_addresses', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('customer_account_id');
                $table->string('label', 64)->default('Home');
                $table->string('line_1', 150);
                $table->string('postcode', 24);
                $table->boolean('is_default')->default(false);
                $table->dateTime('archived_at')->nullable();
                $table->timestamps();

                $table->index(['customer_account_id', 'is_default'], 'cust_addr_acct_idx');
            });
        }

        if (! Schema::hasTable('customer_consent_logs')) {
            Schema::create('customer_consent_logs', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('customer_account_id');
                $table->string('consent_key', 64);
                $table->string('status', 16); // GRANTED|REVOKED
                $table->string('policy_version', 32)->default('v1.0');
                $table->dateTime('recorded_at');

                $table->index(['customer_account_id', 'consent_key'], 'cust_consent_acct_idx');
            });
        }

        if (! Schema::hasTable('customer_privacy_requests')) {
            Schema::create('customer_privacy_requests', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('customer_account_id');
                $table->string('request_ulid', 64);
                $table->string('request_type', 32); // EXPORT|DELETE_ANONYMISE
                $table->string('status', 32)->default('PENDING'); // PENDING|EXPORT_READY_DEV|COMPLETED_ANON|REJECTED
                $table->string('reason_note', 255)->nullable();
                $table->string('operation_ulid', 64);
                $table->dateTime('completed_at')->nullable();
                $table->timestamps();

                $table->unique(['customer_account_id', 'operation_ulid'], 'cust_priv_req_op_uq');
            });
        }

        if (! Schema::hasTable('customer_privacy_audits')) {
            Schema::create('customer_privacy_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('customer_account_id');
                $table->string('event_type', 48);
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['customer_account_id', 'created_at'], 'cust_priv_audits_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_privacy_audits');
        Schema::dropIfExists('customer_privacy_requests');
        Schema::dropIfExists('customer_consent_logs');
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('customer_accounts');
    }
};
