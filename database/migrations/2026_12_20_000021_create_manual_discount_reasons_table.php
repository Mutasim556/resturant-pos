<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_manual_discount_reasons')) {
            Schema::create('restaurant_manual_discount_reasons', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->string('name', 120);
                $table->string('description', 500)->nullable();
                $table->boolean('notes_required')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('display_order')->default(0);
                $table->timestamps();

                $table->unique(['business_id', 'name'], 'rmdr_business_name_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_manual_discount_reasons');
    }
};
