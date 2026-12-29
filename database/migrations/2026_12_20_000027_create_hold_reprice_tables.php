<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hold_reprice_evaluations')) {
            Schema::create('hold_reprice_evaluations', function (Blueprint $table) {
                $table->id();
                $table->string('evaluation_ulid', 64)->unique();
                $table->string('hold_draft_uid', 64)->index();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('base_hold_version')->default(0);
                $table->timestamp('evaluated_at')->nullable();
                $table->string('status', 32)->default('PENDING_CONFIRMATION');
                $table->longText('saved_snapshot_json')->nullable();
                $table->longText('repriced_snapshot_json')->nullable();
                $table->longText('diffs_json')->nullable();
                $table->unsignedInteger('blockers_count')->default(0);
                $table->unsignedBigInteger('confirmed_by_user_id')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hold_reprice_audits')) {
            Schema::create('hold_reprice_audits', function (Blueprint $table) {
                $table->id();
                $table->string('audit_ulid', 64)->unique();
                $table->string('hold_draft_uid', 64)->index();
                $table->string('evaluation_ulid', 64)->nullable();
                $table->string('action', 64);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->unsignedBigInteger('fence_version')->default(0);
                $table->bigInteger('delta_pence')->default(0);
                $table->json('reason_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
