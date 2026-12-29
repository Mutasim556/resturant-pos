<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('couriers')) {
            Schema::create('couriers', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('courier_code', 32);
                $table->string('display_name', 100);
                $table->string('courier_type', 24)->default('INTERNAL'); // INTERNAL|THIRD_PARTY_STUB
                $table->string('status', 24)->default('AVAILABLE'); // AVAILABLE|ON_DELIVERY|OFFLINE
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['branch_id', 'courier_code'], 'couriers_branch_code_uq');
                $table->index(['business_id', 'branch_id', 'active'], 'couriers_scope_idx');
            });
        }

        if (! Schema::hasTable('delivery_dispatches')) {
            Schema::create('delivery_dispatches', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('order_number', 64)->nullable();
                $table->unsignedBigInteger('courier_id');
                $table->unsignedBigInteger('delivery_zone_id')->nullable();
                $table->string('guest_display_name', 100);
                $table->string('contact_masked', 64)->nullable();
                $table->string('status', 32)->default('ASSIGNED'); // ASSIGNED|PICKED_UP|OUT_FOR_DELIVERY|DELIVERED|FAILED_ATTEMPT
                $table->unsignedInteger('attempt_count')->default(0);
                $table->string('pod_type', 32)->nullable(); // CODE_VERIFIED|DOORSTEP_NOTE|STUB_SIGNATURE
                $table->string('pod_ref', 100)->nullable();
                $table->string('reason_code', 64)->nullable();
                $table->unsignedInteger('dispatch_version')->default(1);
                $table->dateTime('picked_up_at')->nullable();
                $table->dateTime('delivered_at')->nullable();
                $table->string('operation_ulid', 64);
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'delivery_dispatches_branch_op_uq');
                $table->index(['business_id', 'branch_id', 'status'], 'delivery_dispatches_scope_idx');
            });
        }

        if (! Schema::hasTable('delivery_dispatch_audits')) {
            Schema::create('delivery_dispatch_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('delivery_dispatch_id');
                $table->string('operation_ulid', 64);
                $table->string('event_type', 48);
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32)->nullable();
                $table->unsignedBigInteger('from_courier_id')->nullable();
                $table->unsignedBigInteger('to_courier_id')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['delivery_dispatch_id', 'created_at'], 'delivery_dispatch_audits_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_dispatch_audits');
        Schema::dropIfExists('delivery_dispatches');
        Schema::dropIfExists('couriers');
    }
};
