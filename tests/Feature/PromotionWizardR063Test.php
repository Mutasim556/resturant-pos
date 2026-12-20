<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantPromotion;
use Modules\Business\Services\PricingContractEngine;
use Modules\Business\Services\PromotionStackingEngine;

uses(RefreshDatabase::class);

test('SNG-SAVE20 worked fixture, threshold boundaries, and missing coupon rejection', function () {
    $engine = new PromotionStackingEngine(new PricingContractEngine());
    $save20 = [
        'id' => '1',
        'code' => 'SNG-SAVE20',
        'name' => 'Spice N Grill — Spend & Save',
        'combination_policy' => 'NON_STACKABLE',
        'conditions' => ['min_spend_pence' => 3000, 'max_spend_pence' => 10000, 'coupon_required' => true],
        'required_coupons' => ['SAVE20'],
        'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
        'caps' => ['max_discount_pence' => 1000],
    ];

    // Worked fixture: 8 x £9.49 = £75.92 -> 20% = £15.184 -> capped £10.00 -> £65.92
    $resWorked = $engine->evaluate(
        ['lines' => [['line_id' => 'L1', 'base_price_pence' => 949, 'quantity' => 8]]],
        [$save20],
        ['coupon_codes' => ['SAVE20']]
    );
    expect($resWorked['original_subtotal_pence'])->toBe(7592)
        ->and($resWorked['total_effective_savings_pence'])->toBe(1000)
        ->and($resWorked['final_discounted_subtotal_pence'])->toBe(6592);

    // Fixture A: £29.99 below minimum £30.00
    $resA = $engine->evaluate(
        ['lines' => [['line_id' => 'L1', 'base_price_pence' => 2999, 'quantity' => 1]]],
        [$save20],
        ['coupon_codes' => ['SAVE20']]
    );
    expect($resA['total_effective_savings_pence'])->toBe(0)
        ->and($resA['rejected_promotions'][0]['reason_code'])->toBe('MIN_SPEND_NOT_MET');

    // Fixture B: £30.00 exact minimum -> £6.00 discount -> £24.00
    $resB = $engine->evaluate(
        ['lines' => [['line_id' => 'L1', 'base_price_pence' => 3000, 'quantity' => 1]]],
        [$save20],
        ['coupon_codes' => ['SAVE20']]
    );
    expect($resB['total_effective_savings_pence'])->toBe(600)
        ->and($resB['final_discounted_subtotal_pence'])->toBe(2400);

    // Fixture E: Missing coupon
    $resE = $engine->evaluate(
        ['lines' => [['line_id' => 'L1', 'base_price_pence' => 5000, 'quantity' => 1]]],
        [$save20],
        ['coupon_codes' => []]
    );
    expect($resE['total_effective_savings_pence'])->toBe(0)
        ->and($resE['rejected_promotions'][0]['reason_code'])->toBe('COUPON_REQUIRED');
});

test('Promotion lifecycle: publish, pause, resume, revision immutability, and RBAC', function () {
    $admin = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $cashier = User::factory()->create(['is_admin' => false, 'status' => 'active']);
    Business::query()->create([
        'code' => 'SNG',
        'display_name' => 'Spice N Grill',
        'legal_name' => 'Spice N Grill Ltd',
        'currency' => 'GBP',
        'timezone' => 'Europe/London',
    ]);

    $this->actingAs($admin)->post('/restaurant/pricing/promotions', [
        'code' => 'SNG-SAVE20',
        'internal_name' => 'Spice N Grill — Spend & Save',
        'promotion_type' => 'product_percentage',
        'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
        'caps' => ['max_discount_pence' => 1000],
        'priority' => 100,
        'is_stackable' => false,
    ])->assertRedirect('/restaurant/pricing/promotions');

    $promo = RestaurantPromotion::query()->where('code', 'SNG-SAVE20')->firstOrFail();

    // Cashier cannot publish
    $this->actingAs($cashier)
        ->post("/restaurant/pricing/promotions/{$promo->id}/publish")
        ->assertForbidden();

    // Admin publishes v1
    $this->actingAs($admin)
        ->post("/restaurant/pricing/promotions/{$promo->id}/publish")
        ->assertRedirect('/restaurant/pricing/promotions');

    expect($promo->fresh()->status)->toBe('active')
        ->and($promo->fresh()->published_version_number)->toBe(1)
        ->and($promo->versions()->where('version_number', 1)->first()->is_immutable)->toBeTrue();

    // Pause & Resume
    $this->actingAs($admin)->post("/restaurant/pricing/promotions/{$promo->id}/pause");
    expect($promo->fresh()->status)->toBe('paused');

    $this->actingAs($admin)->post("/restaurant/pricing/promotions/{$promo->id}/resume");
    expect($promo->fresh()->status)->toBe('active');

    // Create Revision v2 without mutating v1
    $this->actingAs($admin)->post("/restaurant/pricing/promotions/{$promo->id}/revision");
    expect($promo->fresh()->current_version_number)->toBe(2)
        ->and($promo->versions()->where('version_number', 2)->first()->is_immutable)->toBeFalse()
        ->and($promo->versions()->where('version_number', 1)->first()->is_immutable)->toBeTrue();
});
