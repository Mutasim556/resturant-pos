<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_number_sequences')) {
            Schema::create('order_number_sequences', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('device_id', 64)->default('POS-01');
                $table->date('business_date');
                $table->unsignedBigInteger('last_sequence')->default(0);
                $table->timestamp('updated_at')->useCurrent();

                $table->unique(['business_id', 'branch_id', 'device_id', 'business_date'], 'ons_scope_unique');
            });
        }

        if (! Schema::hasTable('order_numbering_audits')) {
            Schema::create('order_numbering_audits', function (Blueprint $table) {
                $table->id();
                $table->string('audit_ulid', 64)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->string('order_ulid', 64)->index();
                $table->string('order_number', 64)->index();
                $table->string('operation_ulid', 64)->nullable()->unique();
                $table->date('business_date');
                $table->string('event_type', 48);
                $table->unsignedInteger('attempt_count')->default(1);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
