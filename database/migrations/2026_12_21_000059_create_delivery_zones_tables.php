<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('delivery_zones')) {
            Schema::create('delivery_zones', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('zone_code', 32);
                $table->string('name', 100);
                $table->string('match_type', 24)->default('POSTCODE_PREFIX'); // POSTCODE_PREFIX|RADIUS|POLYGON
                $table->json('postcode_prefixes_json')->nullable();
                $table->unsignedInteger('radius_meters')->nullable();
                $table->json('polygon_geojson')->nullable();
                $table->unsignedInteger('delivery_fee_pence')->default(250);
                $table->unsignedInteger('min_order_pence')->default(1500);
                $table->unsignedInteger('eta_buffer_min_minutes')->default(10);
                $table->unsignedInteger('eta_buffer_max_minutes')->default(15);
                $table->string('calibration_status', 48)->default('ILLUSTRATIVE_UNVERIFIED');
                $table->unsignedInteger('priority')->default(10);
                $table->boolean('active')->default(true);
                $table->unsignedInteger('zone_version')->default(1);
                $table->timestamps();

                $table->unique(['branch_id', 'zone_code'], 'delivery_zones_branch_code_uq');
                $table->index(['business_id', 'branch_id', 'active'], 'delivery_zones_scope_idx');
            });
        }

        if (! Schema::hasTable('delivery_branch_settings')) {
            Schema::create('delivery_branch_settings', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1)->unique('delivery_branch_settings_branch_uq');
                $table->boolean('delivery_enabled')->default(true);
                $table->string('pause_reason_code', 64)->nullable();
                $table->unsignedInteger('override_fee_pence')->nullable();
                $table->unsignedInteger('override_min_order_pence')->nullable();
                $table->unsignedInteger('settings_version')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('delivery_zone_audits')) {
            Schema::create('delivery_zone_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('delivery_zone_id')->nullable();
                $table->string('operation_ulid', 64);
                $table->string('event_type', 48);
                $table->unsignedInteger('from_version')->nullable();
                $table->unsignedInteger('to_version')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'operation_ulid'], 'delivery_zone_audits_branch_op_uq');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_zone_audits');
        Schema::dropIfExists('delivery_branch_settings');
        Schema::dropIfExists('delivery_zones');
    }
};
