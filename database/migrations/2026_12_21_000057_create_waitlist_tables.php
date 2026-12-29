<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('waitlist_entries')) {
            Schema::create('waitlist_entries', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->string('waitlist_code', 32);
                $table->unsignedInteger('party_size')->default(2);
                $table->string('guest_display_name', 100);
                $table->string('contact_masked', 64)->nullable();
                $table->unsignedInteger('est_min_minutes')->default(10);
                $table->unsignedInteger('est_max_minutes')->default(20);
                $table->string('calibration_status', 48)->default('ILLUSTRATIVE_UNVERIFIED');
                $table->string('status', 32)->default('WAITING'); // WAITING|NOTIFIED|SEATED|EXPIRED|CANCELLED
                $table->unsignedBigInteger('dining_table_id')->nullable();
                $table->string('reason_code', 64)->nullable();
                $table->unsignedInteger('waitlist_version')->default(1);
                $table->dateTime('joined_at');
                $table->dateTime('notified_at')->nullable();
                $table->dateTime('hold_expires_at')->nullable();
                $table->string('operation_ulid', 64);
                $table->timestamps();

                $table->unique(['branch_id', 'operation_ulid'], 'waitlist_entries_branch_op_uq');
                $table->index(['business_id', 'branch_id', 'status', 'joined_at'], 'waitlist_entries_queue_idx');
            });
        }

        if (! Schema::hasTable('waitlist_audits')) {
            Schema::create('waitlist_audits', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('business_id')->default(1);
                $table->unsignedBigInteger('branch_id')->default(1);
                $table->unsignedBigInteger('waitlist_entry_id');
                $table->string('operation_ulid', 64);
                $table->string('event_type', 48);
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32)->nullable();
                $table->unsignedInteger('from_version')->nullable();
                $table->unsignedInteger('to_version')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('device_id', 64)->nullable();
                $table->json('metadata_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['waitlist_entry_id', 'created_at'], 'waitlist_audits_entry_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_audits');
        Schema::dropIfExists('waitlist_entries');
    }
};
