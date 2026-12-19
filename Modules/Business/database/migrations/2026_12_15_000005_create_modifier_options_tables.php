<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_modifier_options')) {
            Schema::create('restaurant_modifier_options', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('modifier_group_id')->index();
                $table->string('name', 140);
                $table->string('customer_name', 140)->nullable();
                $table->string('kitchen_label', 140)->nullable();
                $table->string('code', 64);
                $table->text('description')->nullable();
                $table->string('classification', 32)->default('other');
                $table->unsignedInteger('price_pence')->default(0);
                $table->unsignedInteger('max_quantity')->default(1);
                $table->boolean('is_default')->default(false);
                $table->unsignedInteger('default_quantity')->default(0);
                $table->boolean('is_available')->default(true);
                $table->boolean('show_on_receipt')->default(true);
                $table->boolean('show_on_kitchen')->default(true);
                $table->string('image_path', 255)->nullable();
                $table->string('icon_key', 64)->default('SlidersHorizontal');
                $table->string('colour_theme', 32)->default('sage');
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('status', 24)->default('active')->index();
                $table->unsignedInteger('version')->default(1);
                $table->ulid('created_by')->nullable();
                $table->ulid('updated_by')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'code'], 'rmo_business_code_unique');
            });
        }

        if (! Schema::hasTable('restaurant_modifier_option_overrides')) {
            Schema::create('restaurant_modifier_option_overrides', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('modifier_option_id')->index();
                $table->ulid('product_id')->index();
                $table->ulid('variant_id')->nullable()->index();
                $table->unsignedInteger('price_pence_override')->nullable();
                $table->boolean('is_available_override')->nullable();
                $table->boolean('is_default_override')->nullable();
                $table->timestamps();

                $table->unique(['modifier_option_id', 'product_id', 'variant_id'], 'rmoo_option_product_variant_unique');
            });
        }

        if (! Schema::hasTable('restaurant_modifier_option_exclusions')) {
            Schema::create('restaurant_modifier_option_exclusions', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('option_a_id')->index();
                $table->ulid('option_b_id')->index();
                $table->timestamps();

                $table->unique(['business_id', 'option_a_id', 'option_b_id'], 'rmoe_business_pair_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_modifier_option_exclusions');
        Schema::dropIfExists('restaurant_modifier_option_overrides');
        Schema::dropIfExists('restaurant_modifier_options');
    }
};
