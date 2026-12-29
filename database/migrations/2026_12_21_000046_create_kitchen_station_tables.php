<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kitchen_stations')) {
            Schema::create('kitchen_stations', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->string('station_code', 64);
                $table->string('name', 120);
                $table->string('role', 32)->default('PREP');
                $table->unsignedInteger('capacity_units')->default(10);
                $table->unsignedInteger('batch_size')->default(4);
                $table->unsignedInteger('parallel_slots')->default(2);
                $table->json('opening_hours_json')->nullable();
                $table->string('calibration_status', 48)->default('ILLUSTRATIVE_UNVERIFIED');
                $table->boolean('active')->default(true);
                $table->unsignedInteger('station_version')->default(1);
                $table->timestamps();

                $table->unique(['branch_id', 'station_code']);
            });
        }

        if (! Schema::hasTable('kitchen_station_routes')) {
            Schema::create('kitchen_station_routes', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('kitchen_station_id')->index();
                $table->string('target_type', 32);
                $table->string('target_ref', 128);
                $table->unsignedInteger('priority')->default(10);
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('kitchen_station_audits')) {
            Schema::create('kitchen_station_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('kitchen_station_id')->index();
                $table->string('operation_ulid', 64)->nullable()->index();
                $table->string('event_type', 64);
                $table->unsignedInteger('from_version')->nullable();
                $table->unsignedInteger('to_version')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_station_audits');
        Schema::dropIfExists('kitchen_station_routes');
        Schema::dropIfExists('kitchen_stations');
    }
};
