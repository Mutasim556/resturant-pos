<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('recipe_boms')) {
            Schema::create('recipe_boms', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('scope_key', 64);
                $table->unsignedBigInteger('menu_item_id');
                $table->unsignedBigInteger('variant_id')->nullable();
                $table->unsignedBigInteger('modifier_option_id')->nullable();
                $table->unsignedInteger('bom_version')->default(1);
                $table->string('status', 32)->default('READY_DEV'); // DRAFT|READY_DEV|BLOCKED_UNRESOLVED_BOM
                $table->json('inherited_allergens_json')->nullable();
                $table->boolean('has_unresolved_allergen')->default(true);
                $table->string('operation_ulid', 64);
                $table->timestamps();

                $table->unique(['branch_id', 'scope_key'], 'recipe_boms_branch_scope_uq');
            });
        }

        if (! Schema::hasTable('recipe_bom_items')) {
            Schema::create('recipe_bom_items', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('recipe_bom_id');
                $table->unsignedBigInteger('ingredient_id');
                $table->unsignedInteger('qty_base');
                $table->unsignedInteger('wastage_bps')->default(0);
                $table->boolean('optional_flag')->default(false);
                $table->timestamps();

                $table->index(['recipe_bom_id'], 'recipe_bom_items_bom_idx');
            });
        }

        if (! Schema::hasTable('recipe_bom_audits')) {
            Schema::create('recipe_bom_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('recipe_bom_id');
                $table->string('operation_ulid', 64);
                $table->string('event_type', 48);
                $table->unsignedInteger('from_version')->nullable();
                $table->unsignedInteger('to_version')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['recipe_bom_id', 'created_at'], 'recipe_bom_audits_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_bom_audits');
        Schema::dropIfExists('recipe_bom_items');
        Schema::dropIfExists('recipe_boms');
    }
};
