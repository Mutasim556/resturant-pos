<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hold_recovery_operations')) {
            Schema::create('hold_recovery_operations', function (Blueprint $table) {
                $table->id();
                $table->string('operation_ulid', 64)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->string('hold_draft_uid', 64)->index();
                $table->string('terminal_id', 64)->nullable();
                $table->string('op_type', 32);
                $table->string('status', 32)->default('COMPLETED');
                $table->string('request_hash', 64)->nullable();
                $table->unsignedBigInteger('fencing_version')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hold_expiry_policies')) {
            Schema::create('hold_expiry_policies', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->timestamp('effective_from')->nullable();
                $table->timestamp('effective_to')->nullable();
                $table->unsignedInteger('lease_ttl_seconds')->default(1800);
                $table->unsignedInteger('draft_ttl_minutes')->default(240);
                $table->string('expired_action', 40)->default('RESTRICT_REQUIRE_OVERRIDE');
                $table->boolean('synthetic_flag')->default(true);
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hold_recovery_audits')) {
            Schema::create('hold_recovery_audits', function (Blueprint $table) {
                $table->id();
                $table->string('audit_ulid', 64)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->string('hold_draft_uid', 64)->index();
                $table->string('operation_ulid', 64)->nullable();
                $table->string('action', 64);
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->string('terminal_id', 64)->nullable();
                $table->unsignedInteger('policy_version')->default(1);
                $table->unsignedBigInteger('before_version')->nullable();
                $table->unsignedBigInteger('after_version')->nullable();
                $table->string('reason_code', 120)->nullable();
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
