<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignUlid('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignUlid('counter_id')->nullable()->constrained('billing_counters')->nullOnDelete();
            $table->string('code', 32);
            $table->string('name', 120);
            $table->string('display_name', 160)->nullable();
            $table->string('device_type', 32)->default('pos_terminal');
            $table->text('description')->nullable();
            $table->string('location_description', 255)->nullable();
            $table->string('status', 32)->default('pending_registration');
            $table->string('platform', 64)->nullable();
            $table->string('browser_name', 64)->nullable();
            $table->string('application_version', 32)->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['business_id', 'code'], 'dev_biz_code_unique');
            $table->index(['branch_id', 'status'], 'dev_branch_status_idx');
        });

        Schema::create('device_registrations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('device_id')->constrained('devices')->cascadeOnDelete();
            $table->foreignUlid('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('pairing_code_digest', 128);
            $table->string('client_proof_digest', 128)->nullable();
            $table->string('status', 32)->default('pending');
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->json('requested_metadata')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamps();

            $table->index(['pairing_code_digest', 'status'], 'dr_digest_status_idx');
        });

        Schema::create('device_credentials', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('device_id')->constrained('devices')->cascadeOnDelete();
            $table->string('credential_digest', 128)->unique();
            $table->string('status', 24)->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['device_id', 'status'], 'dc_dev_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_credentials');
        Schema::dropIfExists('device_registrations');
        Schema::dropIfExists('devices');
    }
};
