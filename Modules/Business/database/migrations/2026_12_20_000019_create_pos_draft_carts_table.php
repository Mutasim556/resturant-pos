<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('restaurant_pos_draft_carts')) {
            Schema::create('restaurant_pos_draft_carts', function (Blueprint $table) {
                $table->id();
                $table->ulid('draft_uid')->unique();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedInteger('version')->default(1);
                $table->string('status', 32)->default('draft');
                $table->longText('lines_json')->nullable();
                $table->unsignedInteger('subtotal_pence')->default(0);
                $table->timestamps();

                $table->unique(['business_id', 'user_id', 'status'], 'uq_pos_operator_active_draft');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_pos_draft_carts');
    }
};
