<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('floor_zones')) {
            Schema::create('floor_zones', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('zone_code', 32);
                $table->string('name', 100);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['branch_id', 'zone_code'], 'floor_zones_branch_code_uq');
                $table->index(['business_id', 'branch_id', 'active'], 'floor_zones_scope_idx');
            });
        }

        if (! Schema::hasTable('dining_tables')) {
            Schema::create('dining_tables', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('floor_zone_id');
                $table->string('table_code', 32);
                $table->string('label', 64)->nullable();
                $table->unsignedInteger('capacity')->default(2);
                $table->string('status', 32)->default('AVAILABLE'); // AVAILABLE|OCCUPIED|RESERVED_DEV|DIRTY|OUT_OF_SERVICE
                $table->unsignedBigInteger('active_order_id')->nullable();
                $table->unsignedBigInteger('assigned_server_id')->nullable();
                $table->unsignedBigInteger('merged_into_table_id')->nullable();
                $table->string('active_seat_lock_key', 96)->nullable()->unique('dining_tables_seat_lock_uq');
                $table->unsignedInteger('table_version')->default(1);
                $table->timestamps();

                $table->unique(['branch_id', 'table_code'], 'dining_tables_branch_code_uq');
                $table->index(['business_id', 'branch_id', 'status'], 'dining_tables_scope_idx');
            });
        }

        if (! Schema::hasTable('floor_table_audits')) {
            Schema::create('floor_table_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('dining_table_id');
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('operation_ulid', 64);
                $table->string('event_type', 48);
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32)->nullable();
                $table->unsignedInteger('from_version')->nullable();
                $table->unsignedInteger('to_version')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'operation_ulid'], 'floor_table_audits_branch_op_uq');
                $table->index(['dining_table_id', 'created_at'], 'floor_table_audits_table_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('floor_table_audits');
        Schema::dropIfExists('dining_tables');
        Schema::dropIfExists('floor_zones');
    }
};
