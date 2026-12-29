<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_eta_notifications')) {
            Schema::create('order_eta_notifications', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('notification_key', 128);
                $table->string('event_type', 32)->default('ETA_UPDATE');
                $table->string('channel', 32)->default('CUSTOMER_BOARD');
                $table->unsignedInteger('min_seconds')->default(0);
                $table->unsignedInteger('max_seconds')->default(0);
                $table->string('delay_reason_code', 64)->nullable();
                $table->string('status', 32)->default('QUEUED_DEV_STUB');
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'notification_key'], 'oen_branch_key_uq');
            });
        }

        if (! Schema::hasTable('order_eta_notification_audits')) {
            Schema::create('order_eta_notification_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('order_eta_notification_id')->nullable()->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('event_type', 32);
                $table->string('status', 32);
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_eta_notification_audits');
        Schema::dropIfExists('order_eta_notifications');
    }
};
