<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('persists separate lines for identical products with different notes and enforces optimistic concurrency', function () {
    $user = User::factory()->create();
    DB::table('restaurant_products')->insert([
        'id' => 201,
        'business_id' => 1,
        'category_id' => 1,
        'name' => 'Chicken Burger',
        'slug' => 'chicken-burger',
        'sku' => 'BRG-CHK',
        'product_type' => 'simple',
        'base_price_pence' => 549,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $res1 = $this->actingAs($user)
        ->postJson('/restaurant/pos/cart/save', [
            'lines' => [
                ['line_id' => 'l1', 'product_id' => '201', 'quantity' => 1, 'notes' => 'Extra cheese, no onions'],
                ['line_id' => 'l2', 'product_id' => '201', 'quantity' => 2, 'notes' => 'Extra sauce'],
            ],
        ])
        ->assertOk()
        ->assertJson([
            'status' => 'SAVED',
            'version' => 1,
            'subtotal_pence' => 1647,
        ]);

    expect(count($res1->json('lines')))->toBe(2);

    // Stale version rejected with 409
    $this->actingAs($user)
        ->postJson('/restaurant/pos/cart/save', [
            'expected_version' => 99,
            'lines' => [
                ['line_id' => 'l1', 'product_id' => '201', 'quantity' => 1, 'notes' => 'Updated'],
            ],
        ])
        ->assertStatus(409)
        ->assertJson(['status' => 'VERSION_CONFLICT']);

    // Clear draft cart
    $this->actingAs($user)
        ->postJson('/restaurant/pos/cart/clear')
        ->assertOk()
        ->assertJson(['status' => 'CLEARED', 'version' => 2]);
});

it('rejects sold-out products in draft cart save', function () {
    $user = User::factory()->create();
    DB::table('restaurant_products')->insert([
        'id' => 202,
        'business_id' => 1,
        'category_id' => 1,
        'name' => 'Sold Out Wings',
        'slug' => 'sold-out-wings',
        'sku' => 'WNG-SO',
        'product_type' => 'simple',
        'base_price_pence' => 599,
        'status' => 'sold_out',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user)
        ->postJson('/restaurant/pos/cart/save', [
            'lines' => [
                ['line_id' => 'l1', 'product_id' => '202', 'quantity' => 1],
            ],
        ])
        ->assertStatus(422)
        ->assertJson(['status' => 'PRODUCT_UNAVAILABLE']);
});
