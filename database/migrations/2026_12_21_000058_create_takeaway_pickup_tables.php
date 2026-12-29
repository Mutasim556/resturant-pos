<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pickup_slots')) {
            Schema::create('pickup_slots', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->dateTime('slot_start_at');
                $table->dateTime('slot_end_at');
                $table->unsignedInteger('max_orders')->default(5);
                $table->unsignedInteger('booked_orders')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['branch_id', 'slot_start_at', 'slot_end_at'], 'pickup_slots_branch_window_uq');
                $table->index(['business_id', 'branch_id', 'active'], 'pickup_slots_scope_idx');
            });
        }

        if (! Schema::hasTable('pickup_orders')) {
            Schema::create('pickup_orders', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('order_number', 64)->nullable();
                $table->unsignedBigInteger('pickup_slot_id')->nullable();
                $table->string('pickup_mode', 16)->default('ASAP'); // ASAP|SCHEDULED
                $table->string('pickup_code', 24);
                $table->string('guest_display_name', 100);
                $table->string('contact_masked', 64)->nullable();
                $table->string('status', 32)->default('SCHEDULED'); // SCHEDULED|PREPARING|READY_FOR_HANDOFF|HANDED_OFF|UNCLAIMED_HOLD|UNCLAIMED_EXPIRED
                $table->string('reason_code', 64)->nullable();
                $table->unsignedInteger('pickup_version')->default(1);
                $table->dateTime('handed_off_at')->nullable();
                $table->string('operation_ulid', 64);
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'pickup_orders_branch_op_uq');
                $table->index(['business_id', 'branch_id', 'status'], 'pickup_orders_scope_idx');
            });
        }

        if (! Schema::hasTable('pickup_handoff_audits')) {
            Schema::create('pickup_handoff_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('pickup_order_id');
                $table->string('operation_ulid', 64);
                $table->string('event_type', 48);
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['pickup_order_id', 'created_at'], 'pickup_handoff_audits_order_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_handoff_audits');
        Schema::dropIfExists('pickup_orders');
        Schema::dropIfExists('pickup_slots');
    }
};
