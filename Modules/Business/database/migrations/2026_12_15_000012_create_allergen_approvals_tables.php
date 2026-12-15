<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_allergen_review_requests')) {
            Schema::create('restaurant_allergen_review_requests', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id');
                $table->ulid('recipe_id');
                $table->ulid('recipe_version_id');
                $table->string('status', 32)->default('pending_review');
                $table->ulid('submitted_by')->nullable();
                $table->ulid('reviewer_id')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('decision_notes')->nullable();
                $table->json('blocking_reasons')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();

                $table->index('business_id', 'rara_business_idx');
                $table->index('recipe_id', 'rara_recipe_idx');
                $table->index('status', 'rara_status_idx');
            });
        }

        if (! Schema::hasTable('restaurant_food_safety_alerts')) {
            Schema::create('restaurant_food_safety_alerts', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id');
                $table->ulid('recipe_id')->nullable();
                $table->string('trigger_reason', 255);
                $table->string('severity', 24)->default('warning');
                $table->boolean('is_acknowledged')->default(false);
                $table->ulid('acknowledged_by')->nullable();
                $table->timestamp('acknowledged_at')->nullable();
                $table->timestamps();

                $table->index('business_id', 'rfsa_business_idx');
                $table->index('recipe_id', 'rfsa_recipe_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_food_safety_alerts');
        Schema::dropIfExists('restaurant_allergen_review_requests');
    }
};
