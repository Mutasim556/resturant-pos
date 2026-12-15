<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_combos')) {
            Schema::create('restaurant_combos', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->string('name', 140);
                $table->string('code', 64);
                $table->text('description')->nullable();
                $table->string('combo_type', 32)->default('fixed_combo'); // fixed_combo | meal_upgrade
                $table->unsignedInteger('price_pence')->default(0);
                $table->string('currency_code', 3)->default('GBP');
                $table->string('image_path', 255)->nullable();
                $table->string('colour_theme', 32)->default('sage');
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('status', 24)->default('active')->index();
                $table->unsignedInteger('version')->default(1);
                $table->ulid('created_by')->nullable();
                $table->ulid('updated_by')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'code'], 'rc_business_code_unique');
            });
        }

        if (! Schema::hasTable('restaurant_combo_component_groups')) {
            Schema::create('restaurant_combo_component_groups', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('combo_id')->index();
                $table->string('name', 140);
                $table->string('heading', 140)->nullable();
                $table->boolean('is_required')->default(true);
                $table->unsignedInteger('min_quantity')->default(1);
                $table->unsignedInteger('max_quantity')->default(1);
                $table->boolean('is_repeatable')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('restaurant_combo_component_options')) {
            Schema::create('restaurant_combo_component_options', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('component_group_id')->index();
                $table->ulid('product_id')->index();
                $table->ulid('variant_id')->nullable()->index();
                $table->unsignedInteger('included_quantity')->default(1);
                $table->unsignedInteger('max_quantity')->default(1);
                $table->unsignedInteger('substitution_price_pence')->default(0);
                $table->boolean('is_default')->default(false);
                $table->boolean('is_available')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('restaurant_combo_assignments')) {
            Schema::create('restaurant_combo_assignments', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('combo_id')->index();
                $table->ulid('product_id')->index();
                $table->ulid('variant_id')->nullable()->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['combo_id', 'product_id', 'variant_id'], 'rca_combo_product_variant_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_combo_assignments');
        Schema::dropIfExists('restaurant_combo_component_options');
        Schema::dropIfExists('restaurant_combo_component_groups');
        Schema::dropIfExists('restaurant_combos');
    }
};
