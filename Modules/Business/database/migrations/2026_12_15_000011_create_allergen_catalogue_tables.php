<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_allergen_groups')) {
            Schema::create('restaurant_allergen_groups', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->string('code', 32)->unique();
                $table->string('name', 100);
                $table->json('subtypes')->nullable();
                $table->string('icon_key', 64)->default('ShieldAlert');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_protected')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('restaurant_ingredient_allergen_assessments')) {
            Schema::create('restaurant_ingredient_allergen_assessments', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id');
                $table->ulid('ingredient_id');
                $table->ulid('specification_id')->nullable();
                $table->string('status', 32)->default('draft');
                $table->unsignedInteger('version')->default(1);
                $table->text('notes')->nullable();
                $table->ulid('created_by')->nullable();
                $table->ulid('updated_by')->nullable();
                $table->timestamps();

                $table->index('business_id', 'riaa_business_idx');
                $table->index('ingredient_id', 'riaa_ingredient_idx');
                $table->index('specification_id', 'riaa_spec_idx');
                $table->index('status', 'riaa_status_idx');
            });
        }

        if (! Schema::hasTable('restaurant_allergen_declarations')) {
            Schema::create('restaurant_allergen_declarations', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->ulid('assessment_id')->index();
                $table->ulid('allergen_group_id')->index();
                $table->string('presence', 32)->default('unknown');
                $table->string('cross_contact', 32)->default('unknown');
                $table->string('evidence_status', 32)->default('not_assessed');
                $table->json('subtypes_declared')->nullable();
                $table->text('source_wording')->nullable();
                $table->string('page_reference', 64)->nullable();
                $table->decimal('sulphite_mg_per_kg', 10, 2)->nullable();
                $table->timestamps();

                $table->unique(['assessment_id', 'allergen_group_id'], 'rad_assessment_group_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_allergen_declarations');
        Schema::dropIfExists('restaurant_ingredient_allergen_assessments');
        Schema::dropIfExists('restaurant_allergen_groups');
    }
};
