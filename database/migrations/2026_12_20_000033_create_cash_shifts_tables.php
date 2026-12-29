<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cash_shifts')) {
            Schema::create('cash_shifts', function (Blueprint $table) {
                $table->id();
                $table->string('shift_ulid', 64)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('register_id', 64)->default('REG-01');
                $table->unsignedBigInteger('assigned_user_id')->nullable();
                $table->date('business_date');
                $table->string('status', 32)->default('OPEN');
                $table->unsignedBigInteger('shift_version')->default(1);
                $table->bigInteger('opening_float_pence')->default(0);
                $table->bigInteger('expected_cash_pence')->default(0);
                $table->bigInteger('counted_cash_pence')->nullable();
                $table->bigInteger('variance_pence')->nullable();
                $table->timestamp('opened_at')->nullable();
                $table->timestamp('locked_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->string('close_note', 500)->nullable();
                $table->string('active_lock_key', 120)->nullable()->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cash_shift_operations')) {
            Schema::create('cash_shift_operations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('operation_ulid', 64);
                $table->string('shift_ulid', 64)->index();
                $table->string('action', 32);
                $table->longText('response_json')->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'cso_branch_op_unique');
            });
        }

        if (! Schema::hasTable('cash_shift_audits')) {
            Schema::create('cash_shift_audits', function (Blueprint $table) {
                $table->id();
                $table->string('audit_ulid', 64)->unique();
                $table->string('shift_ulid', 64)->index();
                $table->string('operation_ulid', 64)->nullable();
                $table->string('event_type', 48);
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->unsignedBigInteger('from_version')->nullable();
                $table->unsignedBigInteger('to_version')->nullable();
                $table->bigInteger('amount_pence')->default(0);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
