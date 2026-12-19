<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_vat_registrations', function (Blueprint $table): void {
            $table->id();
            $table->string('registration_uid', 36)->unique();
            $table->string('business_id', 36)->index();
            $table->string('legal_business_name', 180);
            $table->string('registration_status', 40)->default('unknown')->index();
            $table->string('vat_number', 32)->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->text('evidence_reference')->nullable();
            $table->string('accountant_reviewer_name', 120)->nullable();
            $table->string('accountant_review_reference', 120)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_status', 40)->default('draft')->index();
            $table->unsignedInteger('version_number')->default(1);
            $table->timestamps();
        });

        Schema::create('restaurant_tax_rates', function (Blueprint $table): void {
            $table->id();
            $table->string('rate_uid', 36)->unique();
            $table->string('business_id', 36)->index();
            $table->string('code', 60);
            $table->string('name', 120);
            $table->string('treatment_category', 40)->index(); // standard_rated, reduced_rated, zero_rated, exempt, outside_scope, unknown
            $table->unsignedInteger('rate_bps')->default(0); // 20% = 2000, 5% = 500, 0% = 0
            $table->string('jurisdiction', 40)->default('UK');
            $table->timestamp('effective_from');
            $table->timestamp('effective_to')->nullable();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('status', 30)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('restaurant_tax_classifications', function (Blueprint $table): void {
            $table->id();
            $table->string('classification_uid', 36)->unique();
            $table->string('business_id', 36)->index();
            $table->string('code', 60);
            $table->string('name', 150);
            $table->string('treatment_category', 40)->default('unknown');
            $table->unsignedInteger('default_rate_bps')->nullable();
            $table->string('eat_in_treatment', 40)->default('standard_rated');
            $table->string('takeaway_treatment', 40)->default('unknown');
            $table->string('delivery_treatment', 40)->default('unknown');
            $table->string('supply_type', 40)->default('single_supply'); // single_supply, multiple_supplies, principal_with_ancillary, unresolved
            $table->text('supporting_reference')->nullable();
            $table->string('review_status', 40)->default('draft')->index();
            $table->string('accountant_review_ref', 120)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedInteger('version_number')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('restaurant_tax_classification_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('business_id', 36)->index();
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->unsignedBigInteger('classification_id');
            $table->foreign('classification_id', 'rtca_classification_fk')->references('id')->on('restaurant_tax_classifications')->cascadeOnDelete();
            $table->string('supply_context', 30)->default('all');
            $table->string('review_status', 30)->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tax_classification_assignments');
        Schema::dropIfExists('restaurant_tax_classifications');
        Schema::dropIfExists('restaurant_tax_rates');
        Schema::dropIfExists('restaurant_vat_registrations');
    }
};
