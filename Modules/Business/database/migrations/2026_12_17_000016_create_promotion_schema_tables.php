<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_promotions', function (Blueprint $table): void {
            $table->id();
            $table->string('promotion_uid', 36)->unique();
            $table->string('business_id', 36)->index();
            $table->string('code', 80);
            $table->string('internal_name', 180);
            $table->string('customer_title', 180)->nullable();
            $table->text('description')->nullable();
            $table->string('promotion_type', 50)->default('product_percentage')->index();
            $table->string('status', 40)->default('draft')->index();
            $table->unsignedInteger('current_version_number')->default(1);
            $table->unsignedInteger('published_version_number')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'code'], 'rp_business_code_unique');
        });

        Schema::create('restaurant_promotion_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('version_uid', 36)->unique();
            $table->unsignedBigInteger('promotion_id');
            $table->foreign('promotion_id', 'rpv_promotion_fk')->references('id')->on('restaurant_promotions')->cascadeOnDelete();
            $table->string('business_id', 36)->index();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('schema_version', 20)->default('1.0.0');
            $table->json('targets')->nullable();
            $table->json('exclusions')->nullable();
            $table->json('conditions')->nullable();
            $table->json('rewards')->nullable();
            $table->json('caps')->nullable();
            $table->json('schedules')->nullable();
            $table->json('limits')->nullable();
            $table->integer('priority')->default(100);
            $table->boolean('is_stackable')->default(false);
            $table->json('branch_scope')->nullable();
            $table->json('channel_scope')->nullable();
            $table->json('validation_findings')->nullable();
            $table->boolean('is_structurally_valid')->default(false);
            $table->boolean('is_immutable')->default(false);
            $table->string('change_reason', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_promotion_versions');
        Schema::dropIfExists('restaurant_promotions');
    }
};
