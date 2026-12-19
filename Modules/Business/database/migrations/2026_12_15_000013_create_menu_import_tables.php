<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_menu_import_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('batch_uid', 36)->unique();
            $table->string('business_id', 36)->index();
            $table->string('branch_id', 36)->nullable()->index();
            $table->string('import_name', 180);
            $table->string('import_type', 30)->default('pdf'); // pdf, csv, multi_csv
            $table->string('status', 40)->default('uploaded')->index();
            $table->json('branch_scope')->nullable();
            $table->json('summary_metrics')->nullable();
            $table->string('dependency_fingerprint', 128)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('restaurant_menu_import_sources', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained('restaurant_menu_import_batches')->cascadeOnDelete();
            $table->string('business_id', 36)->index();
            $table->string('source_type', 40)->default('pdf');
            $table->string('original_filename', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size_bytes');
            $table->string('sha256_digest', 64)->index();
            $table->string('storage_disk', 40)->default('local');
            $table->string('storage_path', 500);
            $table->unsignedInteger('page_count')->nullable();
            $table->unsignedInteger('row_count')->nullable();
            $table->longText('raw_extracted_text')->nullable();
            $table->json('extraction_metadata')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });

        Schema::create('restaurant_menu_import_candidates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained('restaurant_menu_import_batches')->cascadeOnDelete();
            $table->foreignId('source_id')->nullable()->constrained('restaurant_menu_import_sources')->nullOnDelete();
            $table->string('business_id', 36)->index();
            $table->string('candidate_uid', 36)->unique();
            $table->string('entity_type', 40)->index();
            $table->string('external_ref', 120)->nullable()->index();
            $table->string('parent_candidate_uid', 36)->nullable()->index();
            $table->unsignedInteger('source_page')->nullable();
            $table->unsignedInteger('source_row')->nullable();
            $table->text('source_text')->nullable();
            $table->json('bounding_region')->nullable();
            $table->json('extracted_data');
            $table->json('corrected_data')->nullable();
            $table->json('effective_data');
            $table->decimal('confidence_score', 5, 4)->nullable();
            $table->string('mapping_action', 30)->default('create_new');
            $table->string('mapped_entity_id', 64)->nullable();
            $table->string('mapped_entity_type', 64)->nullable();
            $table->string('change_type', 30)->default('new');
            $table->string('validation_status', 30)->default('pending')->index();
            $table->boolean('is_price_verified')->default(false);
            $table->text('price_evidence_note')->nullable();
            $table->string('food_safety_status', 30)->default('unverified');
            $table->string('applied_entity_id', 64)->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });

        Schema::create('restaurant_menu_import_issues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained('restaurant_menu_import_batches')->cascadeOnDelete();
            $table->foreignId('candidate_id')->nullable()->constrained('restaurant_menu_import_candidates')->cascadeOnDelete();
            $table->string('business_id', 36)->index();
            $table->string('severity', 20)->default('error')->index(); // error, warning, information
            $table->string('issue_code', 80)->index();
            $table->string('field_name', 100)->nullable();
            $table->text('original_value')->nullable();
            $table->text('message');
            $table->text('corrective_action')->nullable();
            $table->string('source_reference', 255)->nullable();
            $table->boolean('is_resolved')->default(false);
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('restaurant_menu_import_corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained('restaurant_menu_import_batches')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('restaurant_menu_import_candidates')->cascadeOnDelete();
            $table->string('business_id', 36)->index();
            $table->string('field_name', 100);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->text('evidence_note')->nullable();
            $table->unsignedBigInteger('corrected_by')->nullable();
            $table->timestamps();
        });

        Schema::create('restaurant_menu_publication_records', function (Blueprint $table): void {
            $table->id();
            $table->string('publication_uid', 36)->unique();
            $table->string('business_id', 36)->index();
            $table->foreignId('batch_id')->nullable()->constrained('restaurant_menu_import_batches')->nullOnDelete();
            $table->string('snapshot_id', 36)->index();
            $table->unsignedInteger('menu_version');
            $table->json('branch_scope')->nullable();
            $table->json('included_records')->nullable();
            $table->json('excluded_records')->nullable();
            $table->string('manifest_digest', 128);
            $table->text('publication_reason');
            $table->string('status', 40)->default('published_in_cloud')->index();
            $table->boolean('is_rollback')->default(false);
            $table->unsignedBigInteger('rolled_back_from_id')->nullable();
            $table->unsignedBigInteger('published_by')->nullable();
            $table->timestamp('published_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_menu_publication_records');
        Schema::dropIfExists('restaurant_menu_import_corrections');
        Schema::dropIfExists('restaurant_menu_import_issues');
        Schema::dropIfExists('restaurant_menu_import_candidates');
        Schema::dropIfExists('restaurant_menu_import_sources');
        Schema::dropIfExists('restaurant_menu_import_batches');
    }
};
