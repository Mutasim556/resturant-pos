<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_promotion_versions', function (Blueprint $table) {
            $table->string('combination_policy', 32)->default('NON_STACKABLE')->after('is_stackable');
            $table->string('discount_basis', 32)->default('REMAINING_ELIGIBLE')->after('combination_policy');
            $table->json('compatible_promotion_ids')->nullable()->after('discount_basis');
            $table->json('compatible_group_keys')->nullable()->after('compatible_promotion_ids');
            $table->string('stacking_group', 64)->nullable()->after('compatible_group_keys');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_promotion_versions', function (Blueprint $table) {
            $table->dropColumn([
                'combination_policy',
                'discount_basis',
                'compatible_promotion_ids',
                'compatible_group_keys',
                'stacking_group',
            ]);
        });
    }
};
