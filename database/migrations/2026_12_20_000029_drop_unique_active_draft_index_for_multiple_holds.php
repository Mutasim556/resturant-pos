<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('restaurant_pos_draft_carts')) {
            Schema::table('restaurant_pos_draft_carts', function (Blueprint $table) {
                $table->dropUnique('uq_pos_operator_active_draft');
                $table->index(['business_id', 'user_id', 'status'], 'idx_pos_operator_status');
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
