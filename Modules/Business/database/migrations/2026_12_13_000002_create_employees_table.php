<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('primary_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('employee_code', 32);
            $table->string('first_name', 120);
            $table->string('last_name', 120);
            $table->string('display_name', 160)->nullable();
            $table->string('work_email')->nullable();
            $table->string('telephone', 32)->nullable();
            $table->string('secondary_telephone', 32)->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('job_title', 120);
            $table->string('employment_type', 32)->default('full_time');
            $table->string('employment_status', 32)->default('active');
            $table->date('joined_at')->nullable();
            $table->date('left_at')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['business_id', 'employee_code']);
            $table->unique(['business_id', 'user_id']);
            $table->index(['business_id', 'employment_status']);
            $table->index(['business_id', 'job_title']);
        });

        Schema::create('branch_employee', function (Blueprint $table): void {
            $table->foreignUlid('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignUlid('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->primary(['branch_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_employee');
        Schema::dropIfExists('employees');
    }
};
