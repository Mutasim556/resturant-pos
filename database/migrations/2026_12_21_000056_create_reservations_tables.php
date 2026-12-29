<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reservations')) {
            Schema::create('reservations', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('reservation_code', 32);
                $table->unsignedBigInteger('dining_table_id')->nullable();
                $table->unsignedInteger('party_size')->default(2);
                $table->dateTime('slot_start_at');
                $table->dateTime('slot_end_at');
                $table->string('guest_display_name', 100);
                $table->string('contact_masked', 64)->nullable();
                $table->string('contact_hash', 64)->nullable();
                $table->string('deposit_status', 32)->default('DISABLED_GATE');
                $table->unsignedInteger('deposit_pence')->default(0);
                $table->string('status', 32)->default('CONFIRMED'); // CONFIRMED|SEATED|NO_SHOW|CANCELLED
                $table->string('reason_code', 64)->nullable();
                $table->unsignedInteger('reservation_version')->default(1);
                $table->string('operation_ulid', 64);
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'reservations_branch_op_uq');
                $table->index(['business_id', 'branch_id', 'slot_start_at'], 'reservations_slot_idx');
                $table->index(['dining_table_id', 'status'], 'reservations_table_status_idx');
            });
        }

        if (! Schema::hasTable('reservation_audits')) {
            Schema::create('reservation_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('reservation_id');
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

                $table->index(['reservation_id', 'created_at'], 'reservation_audits_res_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_audits');
        Schema::dropIfExists('reservations');
    }
};
