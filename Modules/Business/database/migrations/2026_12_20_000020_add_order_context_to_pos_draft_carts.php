<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('restaurant_pos_draft_carts') && !Schema::hasColumn('restaurant_pos_draft_carts', 'order_context_json')) {
            Schema::table('restaurant_pos_draft_carts', function (Blueprint $table) {
                $table->longText('order_context_json')->nullable()->after('lines_json');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('restaurant_pos_draft_carts') && Schema::hasColumn('restaurant_pos_draft_carts', 'order_context_json')) {
            Schema::table('restaurant_pos_draft_carts', function (Blueprint $table) {
                $table->dropColumn('order_context_json');
            });
        }
    }
};
