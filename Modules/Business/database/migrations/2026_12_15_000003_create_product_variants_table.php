<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('restaurant_products')) {
            Schema::table('restaurant_products', function (Blueprint $table): void {
                if (! Schema::hasColumn('restaurant_products', 'pricing_mode')) {
                    $table->string('pricing_mode', 20)->default('simple')->after('product_type');
                }
                if (! Schema::hasColumn('restaurant_products', 'base_price_pence')) {
                    $table->unsignedInteger('base_price_pence')->nullable()->after('pricing_mode');
                }
            });
        }

        if (! Schema::hasTable('restaurant_product_variants')) {
            Schema::create('restaurant_product_variants', function (Blueprint $table): void {
                $table->char('id', 26)->primary();
                $table->char('business_id', 26);
                $table->char('product_id', 26);
                $table->string('name', 120);
                $table->string('sku', 64);
                $table->string('barcode', 64)->nullable();
                $table->unsignedInteger('price_pence');
                $table->boolean('is_available')->default(true);
                $table->boolean('is_default')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('status', 24)->default('active');
                $table->unsignedBigInteger('version')->default(1);
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'sku'], 'uq_variant_biz_sku');
                $table->unique(['business_id', 'barcode'], 'uq_variant_biz_barcode');
                $table->index(['product_id', 'status', 'sort_order'], 'idx_variant_product_order');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_product_variants');

        if (Schema::hasTable('restaurant_products')) {
            Schema::table('restaurant_products', function (Blueprint $table): void {
                $table->dropColumn(['pricing_mode', 'base_price_pence']);
            });
        }
    }
};
