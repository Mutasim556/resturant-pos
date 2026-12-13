<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_counters', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignUlid('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name', 120);
            $table->string('display_name', 160)->nullable();
            $table->text('description')->nullable();
            $table->string('counter_type', 32)->default('main_billing');
            $table->string('location_description', 255)->nullable();
            $table->string('status', 24)->default('active');
            $table->boolean('is_default')->default(false);
            $table->string('colour_variant', 32)->default('sage');
            $table->json('settings')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['business_id', 'branch_id', 'code'], 'bc_biz_branch_code_unique');
            $table->index(['branch_id', 'status'], 'bc_branch_status_idx');
            $table->index('archived_at', 'bc_archived_at_idx');
        });

        Schema::create('employee_counter_assignments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignUlid('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignUlid('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignUlid('counter_id')->constrained('billing_counters')->cascadeOnDelete();
            $table->string('status', 24)->default('active');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['counter_id', 'status'], 'eca_counter_status_idx');
            $table->index(['employee_id', 'status'], 'eca_emp_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_counter_assignments');
        Schema::dropIfExists('billing_counters');
    }
};
