<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_categories')) {
            Schema::create('restaurant_categories', function (Blueprint $table): void {
                $table->char('id', 26)->primary();
                $table->char('business_id', 26);
                $table->char('parent_id', 26)->nullable();
                $table->string('code', 40);
                $table->string('name', 120);
                $table->string('slug', 140);
                $table->text('description')->nullable();
                $table->string('image_reference', 255)->nullable();
                $table->string('icon_key', 40)->default('Utensils');
                $table->string('colour_theme', 24)->default('sage');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_visible')->default(true);
                $table->string('status', 24)->default('active');
                $table->unsignedBigInteger('version')->default(1);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'code'], 'uq_category_biz_code');
                $table->index(['business_id', 'parent_id', 'sort_order'], 'idx_category_hierarchy_order');
                $table->index(['business_id', 'status', 'is_visible'], 'idx_category_status_vis');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_categories');
    }
};
