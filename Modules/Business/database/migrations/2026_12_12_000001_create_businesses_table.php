<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('code', 32)->unique();
            $table->string('display_name');
            $table->string('legal_name')->nullable();
            $table->string('trading_name')->nullable();
            $table->text('description')->nullable();
            $table->string('business_type', 64)->nullable();
            $table->string('cuisine_type', 64)->nullable();
            $table->string('status', 24)->default('active');
            $table->string('logo_path')->nullable();
            $table->string('dark_logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('primary_colour', 16)->nullable();
            $table->string('phone_primary', 32)->nullable();
            $table->string('phone_secondary', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city', 120)->nullable();
            $table->string('county', 120)->nullable();
            $table->string('postcode', 16)->nullable();
            $table->string('country', 120)->default('United Kingdom');
            $table->string('legal_structure', 32)->default('sole_trader');
            $table->string('company_registration_number', 32)->nullable();
            $table->boolean('vat_registered')->default(false);
            $table->string('vat_number', 32)->nullable();
            $table->date('vat_effective_date')->nullable();
            $table->string('currency', 8)->default('GBP');
            $table->string('display_locale', 16)->default('en-GB');
            $table->string('timezone', 64)->default('Europe/London');
            $table->string('date_format', 24)->default('DD/MM/YYYY');
            $table->string('time_format', 16)->default('24h');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
