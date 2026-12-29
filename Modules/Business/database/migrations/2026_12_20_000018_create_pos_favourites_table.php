<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('restaurant_pos_favourites')) {
            Schema::create('restaurant_pos_favourites', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->timestamps();

                $table->unique(['business_id', 'user_id', 'product_id'], 'uq_pos_favourite_operator_product');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_pos_favourites');
    }
};
