<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_products')) {
            Schema::create('restaurant_products', function (Blueprint $table): void {
                $table->char('id', 26)->primary();
                $table->char('business_id', 26);
                $table->char('category_id', 26);
                $table->string('name', 140);
                $table->string('slug', 160);
                $table->string('sku', 64);
                $table->string('barcode', 64)->nullable();
                $table->string('short_description', 255)->nullable();
                $table->text('description')->nullable();
                $table->string('product_type', 24)->default('food');
                $table->string('image_path', 255)->nullable();
                $table->json('dietary_claims')->nullable();
                $table->string('status', 24)->default('draft');
                $table->unsignedBigInteger('version')->default(1);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'sku'], 'uq_product_biz_sku');
                $table->unique(['business_id', 'barcode'], 'uq_product_biz_barcode');
                $table->index(['business_id', 'category_id', 'status'], 'idx_product_cat_status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_products');
    }
};
