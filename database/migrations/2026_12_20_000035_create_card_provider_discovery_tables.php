<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('card_provider_profiles')) {
            Schema::create('card_provider_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->string('provider_code', 64)->default('SNG_CARD_SANDBOX');
                $table->string('profile_key', 64);
                $table->string('environment_mode', 32)->default('SANDBOX_DEV');
                $table->string('merchant_status', 32)->default('UNVERIFIED');
                $table->string('terminal_model', 120)->nullable();
                $table->string('sdk_version', 64)->nullable();
                $table->string('offline_capability', 32)->default('DISABLED');
                $table->json('refund_capability_json')->nullable();
                $table->string('pci_scope_class', 64)->default('SAQ_A_EP_DRAFT');
                $table->string('evidence_ref', 160)->nullable();
                $table->unsignedInteger('profile_version')->default(1);
                $table->boolean('live_capture_permitted')->default(false);
                $table->timestamps();

                $table->unique(['branch_id', 'profile_key']);
            });
        }

        if (! Schema::hasTable('card_provider_discovery_audits')) {
            Schema::create('card_provider_discovery_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('card_provider_profile_id')->index();
                $table->string('operation_ulid', 64)->nullable()->index();
                $table->string('event_type', 64);
                $table->unsignedInteger('from_version')->nullable();
                $table->unsignedInteger('to_version')->nullable();
                $table->string('gate_status', 64);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('card_provider_discovery_audits');
        Schema::dropIfExists('card_provider_profiles');
    }
};
