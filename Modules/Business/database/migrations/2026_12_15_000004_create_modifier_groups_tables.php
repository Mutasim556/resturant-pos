<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_modifier_groups')) {
            Schema::create('restaurant_modifier_groups', function (Blueprint $table): void {
                $table->char('id', 26)->primary();
                $table->char('business_id', 26);
                $table->string('code', 40);
                $table->string('name', 120);
                $table->string('display_name', 140)->nullable();
                $table->text('description')->nullable();
                $table->string('selection_type', 20)->default('single'); // single | multiple
                $table->unsignedInteger('minimum_selections')->default(0);
                $table->unsignedInteger('maximum_selections')->default(1);
                $table->boolean('allow_repeat')->default(false);
                $table->string('default_selection_policy', 32)->default('no_default');
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('colour_theme', 24)->default('sage');
                $table->string('icon_key', 40)->default('ListChecks');
                $table->string('status', 24)->default('active'); // active | archived
                $table->unsignedBigInteger('version')->default(1);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'code'], 'uq_mod_group_biz_code');
                $table->index(['business_id', 'status', 'sort_order'], 'idx_mod_group_status_order');
            });
        }

        if (! Schema::hasTable('restaurant_product_modifier_groups')) {
            Schema::create('restaurant_product_modifier_groups', function (Blueprint $table): void {
                $table->id();
                $table->char('business_id', 26);
                $table->char('product_id', 26);
                $table->char('modifier_group_id', 26);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['product_id', 'modifier_group_id'], 'uq_prod_mod_group');
            });
        }

        if (! Schema::hasTable('restaurant_variant_modifier_groups')) {
            Schema::create('restaurant_variant_modifier_groups', function (Blueprint $table): void {
                $table->id();
                $table->char('business_id', 26);
                $table->char('variant_id', 26);
                $table->char('modifier_group_id', 26);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['variant_id', 'modifier_group_id'], 'uq_var_mod_group');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_variant_modifier_groups');
        Schema::dropIfExists('restaurant_product_modifier_groups');
        Schema::dropIfExists('restaurant_modifier_groups');
    }
};
