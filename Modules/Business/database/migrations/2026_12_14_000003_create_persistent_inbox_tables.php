<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sync_inbox_events')) {
            Schema::create('sync_inbox_events', function (Blueprint $table): void {
                $table->id();
                $table->char('event_id', 26)->unique();
                $table->string('source_node_id', 64);
                $table->string('business_id', 36);
                $table->string('branch_id', 36)->nullable();
                $table->string('stream_id', 120);
                $table->unsignedBigInteger('stream_sequence');
                $table->string('event_type', 120);
                $table->unsignedTinyInteger('envelope_version')->default(1);
                $table->unsignedTinyInteger('payload_schema_version')->default(1);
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
                $table->dateTime('received_at', 3);
                $table->dateTime('applied_at', 3)->nullable();

                $table->string('status', 32)->default('RECEIVED');
                $table->unsignedInteger('attempt_count')->default(0);
                $table->timestamp('next_attempt_at')->nullable();
                $table->string('claimed_by', 80)->nullable();
                $table->char('claim_token', 36)->nullable();
                $table->timestamp('lease_expires_at')->nullable();
                $table->string('last_error_code', 64)->nullable();
                $table->string('last_error_summary', 500)->nullable();
                $table->timestamps();

                $table->unique(['stream_id', 'stream_sequence'], 'uq_inbox_stream_seq');
                $table->index(['status', 'next_attempt_at'], 'idx_inbox_status_next_attempt');
                $table->index(['business_id', 'status'], 'idx_inbox_business_status');
                $table->index(['aggregate_type', 'aggregate_id'], 'idx_inbox_aggregate');
                $table->index(['status', 'lease_expires_at'], 'idx_inbox_status_lease');
            });
        }

        if (! Schema::hasTable('sync_conflicts')) {
            Schema::create('sync_conflicts', function (Blueprint $table): void {
                $table->id();
                $table->char('incoming_event_id', 26);
                $table->string('source_node_id', 64);
                $table->string('business_id', 36);
                $table->string('branch_id', 36)->nullable();
                $table->string('conflict_type', 64);
                $table->string('aggregate_type', 80);
                $table->string('aggregate_id', 64);
                $table->unsignedBigInteger('incoming_version')->nullable();
                $table->unsignedBigInteger('current_version')->nullable();
                $table->char('original_integrity_digest', 64)->nullable();
                $table->char('conflicting_integrity_digest', 64)->nullable();
                $table->string('status', 32)->default('OPEN');
                $table->timestamp('detected_at');
                $table->timestamp('resolved_at')->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->string('resolution_reason', 255)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['incoming_event_id', 'status'], 'idx_conflict_event_status');
                $table->index(['business_id', 'status'], 'idx_conflict_business_status');
            });
        }

        if (! Schema::hasTable('sync_stream_checkpoints')) {
            Schema::create('sync_stream_checkpoints', function (Blueprint $table): void {
                $table->string('stream_id', 120)->primary();
                $table->unsignedBigInteger('last_applied_sequence')->default(0);
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_stream_checkpoints');
        Schema::dropIfExists('sync_conflicts');
        Schema::dropIfExists('sync_inbox_events');
    }
};
