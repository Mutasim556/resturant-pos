<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shift_z_reports')) {
            Schema::create('shift_z_reports', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('cash_shift_id')->index();
                $table->string('business_date', 16);
                $table->string('z_number', 64);
                $table->bigInteger('expected_cash_pence');
                $table->bigInteger('counted_cash_pence');
                $table->bigInteger('variance_pence');
                $table->json('totals_json');
                $table->string('snapshot_hash', 64);
                $table->unsignedBigInteger('variance_approved_by_id')->nullable();
                $table->string('variance_reason_code', 64)->nullable();
                $table->string('variance_reason_note', 255)->nullable();
                $table->unsignedBigInteger('locked_by_user_id')->nullable();
                $table->timestamp('locked_at')->useCurrent();
                $table->string('close_key', 128);
                $table->timestamps();

                $table->unique(['branch_id', 'close_key']);
            });
        }

        if (! Schema::hasTable('shift_z_report_audits')) {
            Schema::create('shift_z_report_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('shift_z_report_id')->nullable()->index();
                $table->unsignedBigInteger('cash_shift_id')->index();
                $table->string('event_type', 64);
                $table->bigInteger('variance_pence')->default(0);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->unsignedBigInteger('approver_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_z_report_audits');
        Schema::dropIfExists('shift_z_reports');
    }
};
