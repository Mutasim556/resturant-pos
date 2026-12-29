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
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'lease_uid')) {
                    $table->string('lease_uid', 64)->nullable()->after('idempotency_key');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'fencing_token')) {
                    $table->unsignedBigInteger('fencing_token')->default(0)->after('lease_uid');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'lease_owner_user_id')) {
                    $table->unsignedBigInteger('lease_owner_user_id')->nullable()->after('fencing_token');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'lease_expires_at')) {
                    $table->timestamp('lease_expires_at')->nullable()->after('lease_owner_user_id');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'assigned_terminal_id')) {
                    $table->string('assigned_terminal_id', 64)->nullable()->after('lease_expires_at');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'transferred_from_terminal_id')) {
                    $table->string('transferred_from_terminal_id', 64)->nullable()->after('assigned_terminal_id');
                }
                if (! Schema::hasColumn('restaurant_pos_draft_carts', 'transferred_at')) {
                    $table->timestamp('transferred_at')->nullable()->after('transferred_from_terminal_id');
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
