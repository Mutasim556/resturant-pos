<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_ingredient_categories')) {
            Schema::create('restaurant_ingredient_categories', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->string('name', 120);
                $table->string('code', 64);
                $table->string('colour_theme', 32)->default('sage');
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('status', 24)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('restaurant_ingredients')) {
            Schema::create('restaurant_ingredients', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('category_id')->nullable()->index();
                $table->string('name', 140);
                $table->string('code', 64);
                $table->text('description')->nullable();
                $table->string('dimension', 24)->default('mass'); // mass | volume | count
                $table->string('canonical_unit', 24)->default('g'); // g | ml | piece
                $table->string('purchase_unit_name', 64)->nullable();
                $table->decimal('purchase_unit_quantity', 12, 4)->nullable();
                $table->string('purchase_unit_code', 24)->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('colour_theme', 32)->default('sage');
                $table->string('status', 24)->default('active')->index();
                $table->unsignedInteger('version')->default(1);
                $table->timestamp('archived_at')->nullable();
                $table->ulid('created_by')->nullable();
                $table->ulid('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'code'], 'ri_business_code_unique');
            });
        }

        if (! Schema::hasTable('restaurant_ingredient_specifications')) {
            Schema::create('restaurant_ingredient_specifications', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('ingredient_id')->index();
                $table->string('supplier_name', 140);
                $table->string('supplier_product_code', 64)->nullable();
                $table->string('manufacturer_name', 140)->nullable();
                $table->text('ingredient_declaration')->nullable();
                $table->string('document_path', 255)->nullable();
                $table->string('verification_status', 32)->default('unreviewed');
                $table->unsignedInteger('spec_version')->default(1);
                $table->date('effective_date')->nullable();
                $table->date('review_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('restaurant_recipes')) {
            Schema::create('restaurant_recipes', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->string('target_type', 32);
                $table->ulid('target_id')->index();
                $table->string('name', 140);
                $table->string('status', 24)->default('draft');
                $table->ulid('current_version_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('restaurant_recipe_versions')) {
            Schema::create('restaurant_recipe_versions', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('recipe_id')->index();
                $table->unsignedInteger('version_number')->default(1);
                $table->string('status', 24)->default('draft');
                $table->text('notes')->nullable();
                $table->ulid('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('restaurant_recipe_version_ingredients')) {
            Schema::create('restaurant_recipe_version_ingredients', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('recipe_version_id')->index();
                $table->ulid('ingredient_id')->index();
                $table->decimal('quantity', 12, 4);
                $table->string('unit_code', 24);
                $table->decimal('canonical_quantity', 14, 4);
                $table->string('canonical_unit', 24);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_recipe_version_ingredients');
        Schema::dropIfExists('restaurant_recipe_versions');
        Schema::dropIfExists('restaurant_recipes');
        Schema::dropIfExists('restaurant_ingredient_specifications');
        Schema::dropIfExists('restaurant_ingredients');
        Schema::dropIfExists('restaurant_ingredient_categories');
    }
};
