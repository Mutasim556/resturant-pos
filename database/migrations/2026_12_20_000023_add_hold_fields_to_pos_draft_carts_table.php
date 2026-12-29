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
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'hold_uid')) {
                    $table->string('hold_uid', 64)->nullable()->unique()->after('status');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'hold_reference')) {
                    $table->string('hold_reference', 32)->nullable()->unique()->after('hold_uid');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'hold_reason')) {
                    $table->string('hold_reason', 120)->nullable()->after('hold_reference');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'hold_notes')) {
                    $table->string('hold_notes', 500)->nullable()->after('hold_reason');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'held_by_user_id')) {
                    $table->unsignedBigInteger('held_by_user_id')->nullable()->after('hold_notes');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'held_at')) {
                    $table->timestamp('held_at')->nullable()->after('held_by_user_id');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'pricing_snapshot_json')) {
                    $table->longText('pricing_snapshot_json')->nullable()->after('held_at');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'idempotency_key')) {
                    $table->string('idempotency_key', 100)->nullable()->unique()->after('pricing_snapshot_json');
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
