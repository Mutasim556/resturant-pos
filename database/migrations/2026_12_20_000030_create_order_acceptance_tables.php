<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_acceptance_requests')) {
            Schema::create('order_acceptance_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('request_key', 100);
                $table->string('order_ulid', 64)->index();
                $table->string('order_number', 64)->index();
                $table->string('snapshot_hash', 64);
                $table->string('status', 32)->default('ACCEPTED');
                $table->longText('response_json')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'branch_id', 'request_key'], 'oar_scope_key_unique');
            });
        }

        if (! Schema::hasTable('order_acceptance_snapshots')) {
            Schema::create('order_acceptance_snapshots', function (Blueprint $table) {
                $table->id();
                $table->string('snapshot_ulid', 64)->unique();
                $table->string('order_ulid', 64)->index();
                $table->string('reprice_evaluation_id', 64)->nullable();
                $table->string('snapshot_hash', 64);
                $table->longText('payload_json');
                $table->json('totals_pence_json');
                $table->string('tax_policy_state', 48)->default('VAT_DISABLED_DEV');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('order_acceptance_audits')) {
            Schema::create('order_acceptance_audits', function (Blueprint $table) {
                $table->id();
                $table->string('audit_ulid', 64)->unique();
                $table->string('order_ulid', 64)->index();
                $table->string('request_key', 100)->nullable();
                $table->string('snapshot_hash', 64)->nullable();
                $table->string('event_type', 64);
                $table->json('gates_json');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
