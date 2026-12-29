<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cash_drawer_operations')) {
            Schema::create('cash_drawer_operations', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('cash_shift_id')->index();
                $table->string('operation_ulid', 64);
                $table->string('movement_type', 32);
                $table->unsignedBigInteger('amount_pence')->default(0);
                $table->bigInteger('signed_delta_pence')->default(0);
                $table->string('reason_code', 64);
                $table->string('reason_note', 255);
                $table->unsignedBigInteger('supervisor_id')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'operation_ulid']);
            });
        }

        if (! Schema::hasTable('cash_drawer_operation_audits')) {
            Schema::create('cash_drawer_operation_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('cash_drawer_operation_id')->nullable()->index();
                $table->unsignedBigInteger('cash_shift_id')->index();
                $table->string('operation_ulid', 64);
                $table->string('event_type', 64);
                $table->bigInteger('before_expected_cash_pence')->default(0);
                $table->bigInteger('after_expected_cash_pence')->default(0);
                $table->unsignedBigInteger('excluded_non_cash_pence')->default(0);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->unsignedBigInteger('supervisor_id')->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_drawer_operation_audits');
        Schema::dropIfExists('cash_drawer_operations');
    }
};
