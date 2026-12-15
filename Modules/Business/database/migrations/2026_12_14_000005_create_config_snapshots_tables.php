<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('config_snapshots')) {
            Schema::create('config_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->char('snapshot_id', 26)->unique();
                $table->string('business_id', 36);
                $table->string('branch_id', 36)->nullable();
                $table->unsignedBigInteger('version');
                $table->char('bundle_hash', 64);
                $table->json('payload');
                $table->string('status', 32)->default('PUBLISHED');
                $table->timestamp('published_at')->nullable();
                $table->timestamp('activated_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'branch_id', 'version'], 'uq_snapshot_biz_branch_ver');
                $table->index(['business_id', 'status'], 'idx_snapshot_biz_status');
            });
        }

        if (! Schema::hasTable('branch_active_snapshots')) {
            Schema::create('branch_active_snapshots', function (Blueprint $table): void {
                $table->string('branch_id', 36)->primary();
                $table->string('business_id', 36);
                $table->char('active_snapshot_id', 26);
                $table->unsignedBigInteger('active_version');
                $table->timestamp('activated_at');
                $table->timestamp('updated_at')->nullable();

                $table->index('business_id', 'idx_active_snapshot_biz');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_active_snapshots');
        Schema::dropIfExists('config_snapshots');
    }
};
