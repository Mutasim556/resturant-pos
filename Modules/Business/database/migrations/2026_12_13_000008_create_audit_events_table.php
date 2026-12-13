<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $table->foreignUlid('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignUlid('counter_id')->nullable()->constrained('billing_counters')->nullOnDelete();
            $table->foreignUlid('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('module', 64);
            $table->string('event_type', 120);
            $table->string('action', 64);
            $table->string('subject_type', 120)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->string('event_status', 24)->default('success');
            $table->string('severity', 24)->default('information');
            $table->string('description', 500);
            $table->json('previous_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('metadata')->nullable();
            $table->text('reason')->nullable();
            $table->string('correlation_id', 64)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['business_id', 'occurred_at'], 'ae_biz_occurred_idx');
            $table->index(['business_id', 'event_type'], 'ae_biz_type_idx');
            $table->index(['actor_user_id', 'occurred_at'], 'ae_actor_occurred_idx');
            $table->index(['severity', 'occurred_at'], 'ae_sev_occurred_idx');
            $table->index('correlation_id', 'ae_corr_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
