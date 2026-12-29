<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('receipt_reprint_audits')) {
            Schema::create('receipt_reprint_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('operation_ulid', 64);
                $table->string('format', 16)->default('80mm');
                $table->unsignedInteger('reprint_number');
                $table->string('reason_code', 64)->default('CUSTOMER_COPY');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->string('snapshot_hash', 64);
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['branch_id', 'operation_ulid']);
            });
        }

        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'reprint_count')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedInteger('reprint_count')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'reprint_count')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('reprint_count');
            });
        }
        Schema::dropIfExists('receipt_reprint_audits');
    }
};
