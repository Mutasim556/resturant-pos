<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_amendments')) {
            Schema::create('order_amendments', function (Blueprint $table) {
                $table->id();
                $table->string('amendment_ulid', 64)->unique();
                $table->string('order_ulid', 64)->index();
                $table->unsignedBigInteger('base_version')->default(1);
                $table->unsignedBigInteger('new_version')->default(2);
                $table->string('operation_ulid', 64)->unique();
                $table->json('delta_pence_json');
                $table->json('kitchen_delta_json')->nullable();
                $table->string('reason_code', 64);
                $table->string('reason_note', 500)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('order_reversals')) {
            Schema::create('order_reversals', function (Blueprint $table) {
                $table->id();
                $table->string('reversal_ulid', 64)->unique();
                $table->string('order_ulid', 64)->index();
                $table->string('reversal_type', 32)->default('FULL_VOID');
                $table->bigInteger('reversed_pence')->default(0);
                $table->string('operation_ulid', 64)->unique();
                $table->string('reason_code', 64);
                $table->string('reason_note', 500)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->unsignedBigInteger('supervisor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('order_modification_audits')) {
            Schema::create('order_modification_audits', function (Blueprint $table) {
                $table->id();
                $table->string('audit_ulid', 64)->unique();
                $table->string('order_ulid', 64)->index();
                $table->string('tier', 32);
                $table->string('operation_ulid', 64)->nullable();
                $table->unsignedBigInteger('from_version')->default(1);
                $table->unsignedBigInteger('to_version')->default(2);
                $table->bigInteger('delta_pence')->default(0);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->unsignedBigInteger('supervisor_id')->nullable();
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
