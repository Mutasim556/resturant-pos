<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_availability_rules')) {
            Schema::create('restaurant_availability_rules', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->string('target_type', 32); // product | variant | modifier_option | combo | serving_size
                $table->ulid('target_id')->index();
                $table->ulid('branch_id')->nullable()->index();
                $table->string('order_origin', 24)->nullable();
                $table->string('fulfilment_method', 24)->nullable();
                $table->boolean('is_available')->default(true);
                $table->json('weekdays')->nullable();
                $table->string('start_time', 5)->nullable();
                $table->string('end_time', 5)->nullable();
                $table->string('timezone', 64)->default('Europe/London');
                $table->timestamp('effective_from')->nullable();
                $table->timestamp('effective_until')->nullable();
                $table->string('status', 24)->default('published')->index();
                $table->unsignedInteger('version')->default(1);
                $table->ulid('created_by')->nullable();
                $table->ulid('updated_by')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'target_type', 'target_id'], 'rar_target_lookup_idx');
            });
        }

        if (! Schema::hasTable('restaurant_sold_out_events')) {
            Schema::create('restaurant_sold_out_events', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->string('target_type', 32);
                $table->ulid('target_id')->index();
                $table->ulid('branch_id')->nullable()->index();
                $table->boolean('is_sold_out')->default(true);
                $table->string('reason', 255)->nullable();
                $table->timestamp('estimated_recovery_at')->nullable();
                $table->timestamp('restored_at')->nullable();
                $table->ulid('actor_id')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_sold_out_events');
        Schema::dropIfExists('restaurant_availability_rules');
    }
};
