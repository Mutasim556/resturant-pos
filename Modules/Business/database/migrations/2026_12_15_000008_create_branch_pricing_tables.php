<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_price_entries')) {
            Schema::create('restaurant_price_entries', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->ulid('business_id')->index();
                $table->string('target_type', 32); // product | variant | modifier_option | combo | serving_size
                $table->ulid('target_id')->index();
                $table->ulid('branch_id')->nullable()->index();
                $table->string('order_origin', 24)->nullable(); // pos | website | third_party
                $table->string('fulfilment_method', 24)->nullable(); // dine_in | takeaway | collection | delivery
                $table->unsignedInteger('price_pence');
                $table->string('currency_code', 3)->default('GBP');
                $table->timestamp('effective_from')->nullable()->index();
                $table->timestamp('effective_until')->nullable()->index();
                $table->string('reason', 255)->nullable();
                $table->string('status', 24)->default('published')->index(); // draft | published | withdrawn | archived
                $table->unsignedInteger('version')->default(1);
                $table->timestamp('published_at')->nullable();
                $table->ulid('created_by')->nullable();
                $table->ulid('updated_by')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'target_type', 'target_id'], 'rpe_target_lookup_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_price_entries');
    }
};
