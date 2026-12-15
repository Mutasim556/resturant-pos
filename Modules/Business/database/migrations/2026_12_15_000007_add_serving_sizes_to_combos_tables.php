<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_combos', function (Blueprint $table): void {
            if (! Schema::hasColumn('restaurant_combos', 'serving_mode')) {
                $table->string('serving_mode', 32)->default('fixed_sharing')->after('combo_type');
            }
            if (! Schema::hasColumn('restaurant_combos', 'min_people')) {
                $table->unsignedInteger('min_people')->default(1)->after('serving_mode');
            }
            if (! Schema::hasColumn('restaurant_combos', 'max_people')) {
                $table->unsignedInteger('max_people')->nullable()->after('min_people');
            }
            if (! Schema::hasColumn('restaurant_combos', 'per_person_price_pence')) {
                $table->unsignedInteger('per_person_price_pence')->nullable()->after('price_pence');
            }
        });

        if (! Schema::hasTable('restaurant_combo_serving_sizes')) {
            Schema::create('restaurant_combo_serving_sizes', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('combo_id')->index();
                $table->string('name', 100);
                $table->string('code', 64)->nullable();
                $table->unsignedInteger('min_people')->default(1);
                $table->unsignedInteger('max_people')->nullable();
                $table->unsignedInteger('price_pence')->default(0);
                $table->boolean('is_default')->default(false);
                $table->boolean('is_available')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        Schema::table('restaurant_combo_component_options', function (Blueprint $table): void {
            if (! Schema::hasColumn('restaurant_combo_component_options', 'quantity_mode')) {
                $table->string('quantity_mode', 32)->default('fixed_per_combo')->after('variant_id');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_combo_serving_sizes');

        Schema::table('restaurant_combo_component_options', function (Blueprint $table): void {
            if (Schema::hasColumn('restaurant_combo_component_options', 'quantity_mode')) {
                $table->dropColumn('quantity_mode');
            }
        });

        Schema::table('restaurant_combos', function (Blueprint $table): void {
            foreach (['serving_mode', 'min_people', 'max_people', 'per_person_price_pence'] as $col) {
                if (Schema::hasColumn('restaurant_combos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
