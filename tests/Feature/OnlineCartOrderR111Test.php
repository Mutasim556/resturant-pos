<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Business\Services\TakeawayPickupService;
use Tests\TestCase;

class OnlineCartOrderR111Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('online_carts')) {
            $this->artisan('migrate');
        }
    }

    public function test_fixture_a_server_ignores_client_price_tampering(): void
    {
        $res = $this->postJson('/api/public/branches/southampton/cart/items', [
            'menu_item_id' => 1,
            'quantity' => 1,
            'unit_price_pence' => 1, // tampered client price
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('items.0.unit_price_pence', 799)
            ->assertJsonPath('total_payable_pence', 799);
    }

    public function test_fixture_b_out_of_area_delivery_returns_422(): void
    {
        $add = $this->postJson('/api/public/branches/southampton/cart/items', [
            'menu_item_id' => 1,
            'quantity' => 3,
        ])->assertStatus(201);

        $cartUlid = $add->json('cart.cart_ulid');

        $this->postJson('/api/public/branches/southampton/cart/fulfilment', [
            'cart_ulid' => $cartUlid,
            'fulfilment_mode' => 'DELIVERY',
            'delivery_postcode' => 'SO53 4ZZ',
        ])->assertStatus(422)
            ->assertJsonPath('error', 'OUT_OF_DELIVERY_AREA');
    }

    public function test_fixture_c_full_pickup_slot_returns_422(): void
    {
        $pkp = app(TakeawayPickupService::class)->getPickups(1, 1, '2026-12-21');
        $slot = $pkp['slots'][0];
        DB::table('pickup_slots')->where('id', $slot->id)->update(['booked_orders' => $slot->max_orders]);

        $add = $this->postJson('/api/public/branches/southampton/cart/items', [
            'menu_item_id' => 1,
            'quantity' => 1,
        ])->assertStatus(201);

        $this->postJson('/api/public/branches/southampton/cart/fulfilment', [
            'cart_ulid' => $add->json('cart.cart_ulid'),
            'fulfilment_mode' => 'PICKUP',
            'pickup_slot_id' => $slot->id,
        ])->assertStatus(422)
            ->assertJsonPath('error', 'SLOT_CAPACITY_FULL');
    }

    public function test_fixture_d_idempotent_order_submission(): void
    {
        $add = $this->postJson('/api/public/branches/southampton/cart/items', [
            'menu_item_id' => 1,
            'quantity' => 2,
        ])->assertStatus(201);

        $cartUlid = $add->json('cart.cart_ulid');

        $first = $this->postJson('/api/public/branches/southampton/cart/submit', [
            'cart_ulid' => $cartUlid,
            'operation_ulid' => 'ord_01_idemp_test',
        ])->assertStatus(201)
            ->assertJsonPath('order.status', 'DEV_PENDING_PAYMENT');

        $replay = $this->postJson('/api/public/branches/southampton/cart/submit', [
            'cart_ulid' => $cartUlid,
            'operation_ulid' => 'ord_01_idemp_test',
        ])->assertStatus(200)
            ->assertJsonPath('idempotent_replay', true)
            ->assertJsonPath('order.order_ulid', $first->json('order.order_ulid'));
    }

    public function test_fixture_e_unpublished_or_unknown_item_returns_422(): void
    {
        $this->postJson('/api/public/branches/southampton/cart/items', [
            'menu_item_id' => 999999,
            'quantity' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('error', 'ITEM_NOT_PUBLISHED');
    }
}
