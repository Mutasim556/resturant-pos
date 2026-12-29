<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('toggles operator-scoped POS favourites and prevents duplicates', function () {
    $user = User::factory()->create();
    $productId = 101;
    DB::table('restaurant_products')->insert([
        'id' => $productId,
        'business_id' => 1,
        'category_id' => 1,
        'name' => 'Cheese Naan',
        'slug' => 'cheese-naan',
        'sku' => 'NAAN-CHS',
        'product_type' => 'simple',
        'base_price_pence' => 299,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user)
        ->postJson('/restaurant/pos/favourites/toggle', ['product_id' => $productId])
        ->assertOk()
        ->assertJson(['favourited' => true, 'favourite_product_ids' => [$productId]]);

    $this->actingAs($user)
        ->postJson('/restaurant/pos/favourites/toggle', ['product_id' => $productId])
        ->assertOk()
        ->assertJson(['favourited' => false, 'favourite_product_ids' => []]);
});

it('resolves exact barcode preserving leading zeros and rejects sold-out or unknown barcodes', function () {
    $user = User::factory()->create();
    $p1 = 102;
    DB::table('restaurant_products')->insert([
        'id' => $p1,
        'business_id' => 1,
        'category_id' => 1,
        'name' => 'Garlic Naan',
        'slug' => 'garlic-naan',
        'sku' => 'NAAN-GRL',
        'barcode' => '00123456',
        'product_type' => 'simple',
        'base_price_pence' => 299,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('restaurant_products')->insert([
        'id' => 103,
        'business_id' => 1,
        'category_id' => 1,
        'name' => 'Pitta Bread',
        'slug' => 'pitta-bread',
        'sku' => 'PITTA-01',
        'barcode' => '00999999',
        'product_type' => 'simple',
        'base_price_pence' => 149,
        'status' => 'sold_out',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user)
        ->getJson('/restaurant/pos/barcode?code=00123456')
        ->assertOk()
        ->assertJson(['status' => 'FOUND', 'product_id' => $p1]);

    $this->actingAs($user)
        ->getJson('/restaurant/pos/barcode?code=00999999')
        ->assertStatus(422)
        ->assertJson(['status' => 'SOLD_OUT']);

    $this->actingAs($user)
        ->getJson('/restaurant/pos/barcode?code=99999999')
        ->assertStatus(404)
        ->assertJson(['status' => 'NOT_FOUND']);
});
