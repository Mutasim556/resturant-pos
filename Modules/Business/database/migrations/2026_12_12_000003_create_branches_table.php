<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('display_name')->nullable();
            $table->text('description')->nullable();
            $table->string('email')->nullable();
            $table->string('telephone', 32)->nullable();
            $table->string('secondary_telephone', 32)->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city', 120)->nullable();
            $table->string('county', 120)->nullable();
            $table->string('postcode', 16)->nullable();
            $table->string('country', 120)->default('United Kingdom');
            $table->string('timezone', 64)->default('Europe/London');
            $table->string('status', 24)->default('active');
            $table->boolean('is_main_branch')->default(false);
            $table->date('opened_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'archived_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
