<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('server_nodes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignUlid('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name', 120);
            $table->string('node_type', 24)->default('branch_local');
            $table->string('status', 32)->default('pending_registration');
            $table->unsignedInteger('credential_generation')->default(1);
            $table->timestamp('last_authenticated_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['business_id', 'code'], 'sn_biz_code_unique');
            $table->index(['branch_id', 'status'], 'sn_branch_status_idx');
        });

        Schema::create('node_credentials', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('server_node_id')->constrained('server_nodes')->cascadeOnDelete();
            $table->string('credential_digest', 128)->unique();
            $table->unsignedInteger('generation')->default(1);
            $table->string('status', 24)->default('active');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['server_node_id', 'status'], 'nc_node_status_idx');
        });

        Schema::create('request_sequences', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('principal_type', 32);
            $table->string('principal_id', 32);
            $table->unsignedInteger('credential_generation')->default(1);
            $table->unsignedBigInteger('last_sequence')->default(0);
            $table->timestamp('updated_at')->useCurrent();

            $table->unique(['principal_type', 'principal_id', 'credential_generation'], 'rs_principal_gen_unique');
        });

        Schema::create('time_observations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('server_node_id')->nullable()->constrained('server_nodes')->nullOnDelete();
            $table->dateTime('local_timestamp');
            $table->dateTime('remote_timestamp');
            $table->integer('offset_seconds');
            $table->string('health_state', 24)->default('healthy');
            $table->dateTime('observed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_observations');
        Schema::dropIfExists('request_sequences');
        Schema::dropIfExists('node_credentials');
        Schema::dropIfExists('server_nodes');
    }
};
