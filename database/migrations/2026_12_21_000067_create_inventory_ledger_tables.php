<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_locations')) {
            Schema::create('stock_locations', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('location_code', 32);
                $table->string('name', 100);
                $table->string('location_type', 24)->default('STORE'); // STORE|CHILLER|FREEZER|BAR|PREP
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['branch_id', 'location_code'], 'stock_loc_branch_code_uq');
            });
        }

        if (! Schema::hasTable('inventory_ingredients')) {
            Schema::create('inventory_ingredients', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('sku', 48);
                $table->string('name', 120);
                $table->string('dimension', 16)->default('MASS'); // MASS|VOLUME|COUNT
                $table->string('base_unit', 16)->default('g'); // g|ml|each
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['branch_id', 'sku'], 'inv_ing_branch_sku_uq');
            });
        }

        if (! Schema::hasTable('unit_conversions')) {
            Schema::create('unit_conversions', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->string('dimension', 16); // MASS|VOLUME|COUNT
                $table->string('from_unit', 16);
                $table->string('to_unit', 16);
                $table->unsignedBigInteger('factor_scaled'); // * 1000000

                $table->unique(['from_unit', 'to_unit'], 'unit_conv_pair_uq');
            });
        }

        if (! Schema::hasTable('inventory_ledger_entries')) {
            Schema::create('inventory_ledger_entries', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('stock_location_id');
                $table->unsignedBigInteger('ingredient_id');
                $table->string('entry_type', 24); // OPENING_DEV|ADJUSTMENT_IN|ADJUSTMENT_OUT|TRANSFER_IN|TRANSFER_OUT|WASTE_DEV
                $table->bigInteger('qty_delta_base');
                $table->unsignedInteger('unit_cost_pence')->nullable();
                $table->string('valuation_status', 32)->default('DRAFT_VALUATION_DEV');
                $table->string('reason_code', 64);
                $table->string('operation_ulid', 64);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'operation_ulid'], 'inv_ledger_branch_op_uq');
                $table->index(['branch_id', 'stock_location_id', 'ingredient_id'], 'inv_ledger_bal_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_ledger_entries');
        Schema::dropIfExists('unit_conversions');
        Schema::dropIfExists('inventory_ingredients');
        Schema::dropIfExists('stock_locations');
    }
};
