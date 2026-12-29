<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('saves dine-in, takeaway, telephone collection, and delivery contexts with data minimisation and cart preservation', function () {
    $user = User::factory()->create();
    DB::table('restaurant_products')->insert([
        'id' => 301,
        'business_id' => 1,
        'category_id' => 1,
        'name' => 'Quarter Burger',
        'slug' => 'quarter-burger',
        'sku' => 'BRG-QTR',
        'product_type' => 'simple',
        'base_price_pence' => 549,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 1. Add item to draft cart
    $this->actingAs($user)
        ->postJson('/restaurant/pos/cart/save', [
            'lines' => [['line_id' => 'l1', 'product_id' => 301, 'quantity' => 1]],
        ])
        ->assertOk()
        ->assertJson(['version' => 1]);

    // 2. Save dine-in context (version -> 2)
    $this->actingAs($user)
        ->postJson('/restaurant/pos/cart/context', [
            'expected_version' => 1,
            'order_type' => 'dine_in',
            'guest_count' => 4,
            'table_reference' => 'Table 7',
        ])
        ->assertOk()
        ->assertJson([
            'status' => 'CONTEXT_SAVED',
            'version' => 2,
            'order_context' => [
                'order_type' => 'dine_in',
                'order_channel' => 'pos',
                'fulfilment_method' => 'dine_in',
                'guest_count' => 4,
                'table_reference' => 'Table 7',
            ],
        ]);

    // 3. Switch to takeaway (strips obsolete dine-in fields, preserves cart lines!)
    $takeaway = $this->actingAs($user)
        ->postJson('/restaurant/pos/cart/context', [
            'expected_version' => 2,
            'order_type' => 'takeaway',
        ])
        ->assertOk()
        ->assertJson([
            'status' => 'CONTEXT_SAVED',
            'version' => 3,
        ]);

    expect($takeaway->json('order_context'))->not->toHaveKey('table_reference');
    expect($takeaway->json('order_context'))->not->toHaveKey('guest_count');

    $draft = DB::table('restaurant_pos_draft_carts')->where('user_id', $user->id)->first();
    expect((int) $draft->subtotal_pence)->toBe(549);

    // 4. Telephone without fulfilment rejected
    $this->actingAs($user)
        ->postJson('/restaurant/pos/cart/context', [
            'expected_version' => 3,
            'order_type' => 'telephone',
        ])
        ->assertStatus(422)
        ->assertJson(['status' => 'FULFILMENT_REQUIRED']);

    // 5. Telephone + collection succeeds
    $this->actingAs($user)
        ->postJson('/restaurant/pos/cart/context', [
            'expected_version' => 3,
            'order_type' => 'telephone',
            'fulfilment_method' => 'collection',
            'guest_reference' => 'Guest-A',
        ])
        ->assertOk()
        ->assertJson([
            'status' => 'CONTEXT_SAVED',
            'version' => 4,
            'order_context' => [
                'order_type' => 'telephone',
                'order_channel' => 'telephone',
                'fulfilment_method' => 'collection',
            ],
        ]);

    // 6. Delivery without address/postcode rejected
    $this->actingAs($user)
        ->postJson('/restaurant/pos/cart/context', [
            'expected_version' => 4,
            'order_type' => 'delivery',
        ])
        ->assertStatus(422)
        ->assertJson(['status' => 'DELIVERY_DETAILS_REQUIRED']);
});
