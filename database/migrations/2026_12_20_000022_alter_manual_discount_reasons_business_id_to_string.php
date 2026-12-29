<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('restaurant_manual_discount_reasons')) {
            Schema::table('restaurant_manual_discount_reasons', function (Blueprint $table) {
                $table->string('business_id', 64)->change();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
