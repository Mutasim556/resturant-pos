<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sync_transport_cursors')) {
            Schema::create('sync_transport_cursors', function (Blueprint $table): void {
                $table->id();
                $table->string('business_id', 36);
                $table->string('branch_id', 36)->nullable();
                $table->string('source_node_id', 64);
                $table->string('destination_node_id', 64);
                $table->string('stream_id', 120);
                $table->unsignedInteger('cursor_version')->default(1);
                $table->unsignedBigInteger('ingestion_cursor')->default(0);
                $table->unsignedBigInteger('application_cursor')->default(0);
                $table->timestamp('last_confirmed_at')->nullable();
                $table->unsignedBigInteger('version')->default(1);
                $table->timestamps();

                $table->unique(['source_node_id', 'destination_node_id', 'stream_id'], 'uq_transport_cursor_scope');
                $table->index(['business_id', 'branch_id'], 'idx_transport_cursor_biz_branch');
            });
        }

        if (! Schema::hasTable('sync_destination_deliveries')) {
            Schema::create('sync_destination_deliveries', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('outbox_event_id');
                $table->char('event_id', 26);
                $table->string('destination_node_id', 64);
                $table->string('branch_id', 36)->nullable();
                $table->string('status', 32)->default('PENDING');
                $table->string('ack_status', 32)->nullable();
                $table->timestamp('acknowledged_at')->nullable();
                $table->timestamps();

                $table->unique(['event_id', 'destination_node_id'], 'uq_dest_delivery_event_node');
                $table->index(['destination_node_id', 'status'], 'idx_dest_delivery_node_status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_destination_deliveries');
        Schema::dropIfExists('sync_transport_cursors');
    }
};
