<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sync_stream_sequences')) {
            Schema::create('sync_stream_sequences', function (Blueprint $table): void {
                $table->string('stream_id', 120)->primary();
                $table->unsignedBigInteger('last_sequence')->default(0);
                $table->timestamp('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable('sync_outbox_events')) {
            Schema::create('sync_outbox_events', function (Blueprint $table): void {
            $table->id();
            $table->char('event_id', 26)->unique();
            $table->string('event_type', 120);
            $table->unsignedTinyInteger('envelope_version')->default(1);
            $table->unsignedTinyInteger('payload_schema_version')->default(1);
            $table->string('source_node_id', 64);
            $table->string('business_id', 36);
            $table->string('branch_id', 36)->nullable();
            $table->string('stream_id', 120);
            $table->unsignedBigInteger('stream_sequence');
            $table->string('aggregate_type', 80);
            $table->string('aggregate_id', 64);
            $table->unsignedBigInteger('aggregate_version');
            $table->unsignedBigInteger('previous_version')->nullable();
            $table->string('correlation_id', 64)->nullable();
            $table->string('causation_id', 64)->nullable();
            $table->json('dependencies')->nullable();
            $table->json('payload');
            $table->char('payload_hash', 64);
            $table->dateTime('occurred_at', 3);
            $table->dateTime('recorded_at', 3);

            // Mutable delivery state
            $table->string('status', 32)->default('PENDING');
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->string('claimed_by', 80)->nullable();
            $table->timestamp('lease_expires_at')->nullable();
            $table->char('claim_token', 36)->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->string('last_error_code', 64)->nullable();
            $table->string('last_error_summary', 500)->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            $table->unique(['stream_id', 'stream_sequence'], 'uq_outbox_stream_seq');
            $table->index(['status', 'next_attempt_at'], 'idx_outbox_status_next_attempt');
            $table->index(['business_id', 'status'], 'idx_outbox_business_status');
            $table->index(['branch_id', 'status'], 'idx_outbox_branch_status');
            $table->index(['aggregate_type', 'aggregate_id'], 'idx_outbox_aggregate');
            $table->index(['status', 'lease_expires_at'], 'idx_outbox_status_lease');
                $table->index('recorded_at', 'idx_outbox_recorded_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_outbox_events');
        Schema::dropIfExists('sync_stream_sequences');
    }
};
