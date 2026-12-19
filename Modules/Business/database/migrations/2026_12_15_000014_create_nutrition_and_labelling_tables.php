<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_business_nutrition_applicabilities', function (Blueprint $table): void {
            $table->id();
            $table->string('business_id', 36)->unique();
            $table->string('operating_jurisdiction', 80)->default('England');
            $table->unsignedInteger('headcount_basis')->nullable();
            $table->text('franchise_arrangements')->nullable();
            $table->string('mandatory_calorie_labelling', 30)->default('unknown'); // unknown, applicable, not_applicable, voluntary
            $table->boolean('voluntary_display_preference')->default(false);
            $table->text('exemption_reasons')->nullable();
            $table->text('evidence_references')->nullable();
            $table->string('review_status', 30)->default('draft');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('restaurant_nutrition_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('profile_uid', 36)->unique();
            $table->string('business_id', 36)->index();
            $table->string('target_type', 40)->index(); // ingredient, product, variant, modifier_option, preparation, combo
            $table->string('target_id', 64)->nullable()->index();
            $table->string('target_name', 180);
            $table->string('measurement_basis', 40)->default('per_portion'); // per_100g, per_100ml, per_piece, per_portion, per_package, per_batch, whole_sharing_item
            $table->decimal('portion_quantity', 10, 3)->nullable();
            $table->string('portion_unit', 30)->nullable();
            $table->unsignedInteger('batch_yield_portions')->nullable();
            $table->string('serving_range_label', 80)->nullable();
            $table->decimal('energy_kcal', 10, 2)->nullable();
            $table->decimal('energy_kj', 10, 2)->nullable();
            $table->decimal('fat_g', 10, 2)->nullable();
            $table->decimal('saturates_g', 10, 2)->nullable();
            $table->decimal('carbohydrates_g', 10, 2)->nullable();
            $table->decimal('sugars_g', 10, 2)->nullable();
            $table->decimal('protein_g', 10, 2)->nullable();
            $table->decimal('salt_g', 10, 3)->nullable();
            $table->decimal('fibre_g', 10, 2)->nullable();
            $table->boolean('is_complete')->default(false);
            $table->json('missing_inputs')->nullable();
            $table->json('calculation_trace')->nullable();
            $table->string('status', 40)->default('draft')->index();
            $table->unsignedInteger('version_number')->default(1);
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('restaurant_nutrition_evidence', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('profile_id')->constrained('restaurant_nutrition_profiles')->cascadeOnDelete();
            $table->string('business_id', 36)->index();
            $table->string('source_type', 50);
            $table->string('source_reference', 255);
            $table->string('dataset_version', 80)->nullable();
            $table->unsignedBigInteger('ingredient_specification_id')->nullable();
            $table->string('measurement_basis', 40)->default('per_100g');
            $table->string('calculation_method', 80)->nullable();
            $table->text('assumptions')->nullable();
            $table->string('verification_status', 30)->default('unverified');
            $table->timestamps();
        });

        Schema::create('restaurant_food_classification_assessments', function (Blueprint $table): void {
            $table->id();
            $table->string('assessment_uid', 36)->unique();
            $table->string('business_id', 36)->index();
            $table->string('target_type', 40)->default('product');
            $table->string('target_id', 64)->nullable()->index();
            $table->string('target_name', 180);
            $table->string('classification', 40)->default('unknown')->index(); // non_prepacked, ppds, prepacked, unknown
            $table->boolean('is_packaged')->default(false);
            $table->boolean('packaging_altered_to_change_food')->default(false);
            $table->boolean('packaged_before_selection')->default(false);
            $table->string('packaging_business', 180)->nullable();
            $table->string('packaging_location', 180)->nullable();
            $table->string('selling_location', 180)->nullable();
            $table->string('sales_method', 80)->nullable();
            $table->string('jurisdiction', 80)->default('England');
            $table->text('supporting_explanation')->nullable();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('status', 30)->default('draft');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('restaurant_food_label_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('template_uid', 36)->unique();
            $table->string('business_id', 36)->index();
            $table->string('name', 120);
            $table->unsignedInteger('width_mm')->default(80);
            $table->unsignedInteger('height_mm')->default(60);
            $table->decimal('min_font_pt', 4, 1)->default(6.0);
            $table->boolean('show_nutrition')->default(true);
            $table->boolean('show_branding')->default(true);
            $table->unsignedInteger('version_number')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('restaurant_food_label_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('label_uid', 36)->unique();
            $table->string('business_id', 36)->index();
            $table->string('product_id', 64)->nullable()->index();
            $table->string('variant_id', 64)->nullable();
            $table->unsignedBigInteger('recipe_version_id')->nullable();
            $table->unsignedBigInteger('allergen_review_id')->nullable();
            $table->foreignId('classification_id')->nullable()->constrained('restaurant_food_classification_assessments')->nullOnDelete();
            $table->foreignId('nutrition_profile_id')->nullable()->constrained('restaurant_nutrition_profiles')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('restaurant_food_label_templates')->nullOnDelete();
            $table->string('food_name', 180);
            $table->longText('ingredients_declaration_html')->nullable();
            $table->text('allergen_summary')->nullable();
            $table->json('nutrition_summary')->nullable();
            $table->boolean('is_draft_not_for_sale')->default(true);
            $table->boolean('overflow_detected')->default(false);
            $table->json('blocking_reasons')->nullable();
            $table->string('dependency_fingerprint', 128)->nullable();
            $table->string('status', 30)->default('draft')->index(); // draft, blocked, approved, withdrawn
            $table->unsignedInteger('version_number')->default(1);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_food_label_versions');
        Schema::dropIfExists('restaurant_food_label_templates');
        Schema::dropIfExists('restaurant_food_classification_assessments');
        Schema::dropIfExists('restaurant_nutrition_evidence');
        Schema::dropIfExists('restaurant_nutrition_profiles');
        Schema::dropIfExists('restaurant_business_nutrition_applicabilities');
    }
};
