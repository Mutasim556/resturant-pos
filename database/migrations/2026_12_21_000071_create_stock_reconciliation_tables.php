<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stocktake_sessions')) {
            Schema::create('stocktake_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('stock_location_id');
                $table->string('session_code', 48);
                $table->string('mode', 16)->default('BLIND'); // BLIND|COUNTED
                $table->string('status', 24)->default('OPEN'); // OPEN|SUBMITTED|RECONCILED|CANCELLED
                $table->unsignedInteger('session_version')->default(1);
                $table->string('operation_ulid', 64);
                $table->unsignedBigInteger('submitted_by_id')->nullable();
                $table->unsignedBigInteger('approved_by_id')->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'stocktake_sess_branch_op_uq');
            });
        }

        if (! Schema::hasTable('stocktake_lines')) {
            Schema::create('stocktake_lines', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('stocktake_session_id');
                $table->unsignedBigInteger('ingredient_id');
                $table->bigInteger('system_qty_base')->default(0);
                $table->bigInteger('counted_qty_base')->default(0);
                $table->bigInteger('variance_qty_base')->default(0);
                $table->integer('variance_bps')->default(0);
                $table->boolean('threshold_breached')->default(false);
                $table->timestamps();

                $table->index(['stocktake_session_id'], 'stocktake_lines_sess_idx');
            });
        }

        if (! Schema::hasTable('stock_reconciliation_audits')) {
            Schema::create('stock_reconciliation_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('reference_ulid', 64);
                $table->string('event_type', 48);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['branch_id', 'created_at'], 'stock_recon_audits_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reconciliation_audits');
        Schema::dropIfExists('stocktake_lines');
        Schema::dropIfExists('stocktake_sessions');
    }
};
