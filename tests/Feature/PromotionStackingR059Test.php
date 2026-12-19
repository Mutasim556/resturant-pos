<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantPromotion;
use Modules\Business\Services\PricingContractEngine;
use Modules\Business\Services\PromotionStackingEngine;

uses(RefreshDatabase::class);

function makeStackingEngine(): PromotionStackingEngine
{
    return new PromotionStackingEngine(new PricingContractEngine());
}

test('Scenario A: Non-stackable chooses highest saving promotion', function () {
    $engine = makeStackingEngine();
    $basket = ['lines' => [['line_id' => 'L1', 'base_price_pence' => 5000, 'quantity' => 1]]];
    $promos = [
        ['id' => '1', 'code' => 'P20', 'name' => '20% Off', 'combination_policy' => 'NON_STACKABLE', 'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000]],
        ['id' => '2', 'code' => 'P10', 'name' => '10% Off', 'combination_policy' => 'NON_STACKABLE', 'rewards' => ['type' => 'percentage', 'percentage_bps' => 1000]],
    ];

    $res = $engine->evaluate($basket, $promos);

    expect($res['original_subtotal_pence'])->toBe(5000)
        ->and($res['total_effective_savings_pence'])->toBe(1000)
        ->and($res['final_discounted_subtotal_pence'])->toBe(4000)
        ->and(count($res['applied_promotions']))->toBe(1)
        ->and($res['applied_promotions'][0]['code'])->toBe('P20');
});

test('Scenario B: Stackable on remaining eligible amount', function () {
    $engine = makeStackingEngine();
    $basket = ['lines' => [['line_id' => 'L1', 'base_price_pence' => 5000, 'quantity' => 1]]];
    $promos = [
        [
            'id' => '1', 'code' => 'P20', 'priority' => 200,
            'combination_policy' => 'STACKABLE', 'discount_basis' => 'REMAINING_ELIGIBLE',
            'compatible_promotion_ids' => ['2'],
            'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
        ],
        [
            'id' => '2', 'code' => 'P10', 'priority' => 100,
            'combination_policy' => 'STACKABLE', 'discount_basis' => 'REMAINING_ELIGIBLE',
            'compatible_promotion_ids' => ['1'],
            'rewards' => ['type' => 'percentage', 'percentage_bps' => 1000],
        ],
    ];

    $res = $engine->evaluate($basket, $promos);

    expect($res['total_effective_savings_pence'])->toBe(1400)
        ->and($res['final_discounted_subtotal_pence'])->toBe(3600)
        ->and(count($res['applied_promotions']))->toBe(2);
});

test('Scenario C: Stackable on original eligible amount', function () {
    $engine = makeStackingEngine();
    $basket = ['lines' => [['line_id' => 'L1', 'base_price_pence' => 5000, 'quantity' => 1]]];
    $promos = [
        [
            'id' => '1', 'code' => 'P20', 'priority' => 200,
            'combination_policy' => 'STACKABLE', 'discount_basis' => 'ORIGINAL_ELIGIBLE',
            'compatible_promotion_ids' => ['2'],
            'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
        ],
        [
            'id' => '2', 'code' => 'P10', 'priority' => 100,
            'combination_policy' => 'STACKABLE', 'discount_basis' => 'ORIGINAL_ELIGIBLE',
            'compatible_promotion_ids' => ['1'],
            'rewards' => ['type' => 'percentage', 'percentage_bps' => 1000],
        ],
    ];

    $res = $engine->evaluate($basket, $promos);

    expect($res['total_effective_savings_pence'])->toBe(1500)
        ->and($res['final_discounted_subtotal_pence'])->toBe(3500);
});

test('Scenario D: Capped promotion enforces max_discount_pence', function () {
    $engine = makeStackingEngine();
    $basket = ['lines' => [['line_id' => 'L1', 'base_price_pence' => 7592, 'quantity' => 1]]];
    $promos = [
        [
            'id' => '1', 'code' => 'SAVE20',
            'combination_policy' => 'NON_STACKABLE',
            'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
            'caps' => ['max_discount_pence' => 1000],
        ],
    ];

    $res = $engine->evaluate($basket, $promos);

    expect($res['total_effective_savings_pence'])->toBe(1000)
        ->and($res['final_discounted_subtotal_pence'])->toBe(6592)
        ->and($res['applied_promotions'][0]['cap_applied_pence'])->toBe(518);
});

test('Scenario E: Equal savings resolved by highest priority then stable ID', function () {
    $engine = makeStackingEngine();
    $basket = ['lines' => [['line_id' => 'L1', 'base_price_pence' => 5000, 'quantity' => 1]]];
    $promos = [
        ['id' => '1', 'code' => 'A', 'priority' => 100, 'combination_policy' => 'NON_STACKABLE', 'rewards' => ['type' => 'fixed_amount', 'amount_pence' => 1000]],
        ['id' => '2', 'code' => 'B', 'priority' => 200, 'combination_policy' => 'NON_STACKABLE', 'rewards' => ['type' => 'fixed_amount', 'amount_pence' => 1000]],
    ];

    $res = $engine->evaluate($basket, $promos);
    expect($res['applied_promotions'][0]['code'])->toBe('B');
});

test('Scenario F: Discount floor prevents negative price', function () {
    $engine = makeStackingEngine();
    $basket = ['lines' => [['line_id' => 'L1', 'base_price_pence' => 300, 'quantity' => 1]]];
    $promos = [
        ['id' => '1', 'code' => 'FIVE_OFF', 'combination_policy' => 'NON_STACKABLE', 'rewards' => ['type' => 'fixed_amount', 'amount_pence' => 500]],
    ];

    $res = $engine->evaluate($basket, $promos);

    expect($res['total_effective_savings_pence'])->toBe(300)
        ->and($res['remaining_eligible_pence'])->toBe(0)
        ->and($res['final_discounted_subtotal_pence'])->toBe(0);
});

test('Scenario G: Non-reciprocal compatibility is rejected', function () {
    $engine = makeStackingEngine();
    $basket = ['lines' => [['line_id' => 'L1', 'base_price_pence' => 5000, 'quantity' => 1]]];
    $promos = [
        [
            'id' => '1', 'code' => 'A', 'priority' => 200,
            'combination_policy' => 'STACKABLE', 'compatible_promotion_ids' => ['2'],
            'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
        ],
        [
            'id' => '2', 'code' => 'B', 'priority' => 100,
            'combination_policy' => 'STACKABLE', 'compatible_promotion_ids' => [],
            'rewards' => ['type' => 'percentage', 'percentage_bps' => 1000],
        ],
    ];

    $res = $engine->evaluate($basket, $promos);

    expect(count($res['applied_promotions']))->toBe(1)
        ->and($res['applied_promotions'][0]['code'])->toBe('A')
        ->and($res['total_effective_savings_pence'])->toBe(1000);
});

test('Scenario H: Missing or invalid coupon rejects coupon-required campaign', function () {
    $engine = makeStackingEngine();
    $basket = ['lines' => [['line_id' => 'L1', 'base_price_pence' => 5000, 'quantity' => 1]]];
    $promos = [
        [
            'id' => '1', 'code' => 'VIP',
            'coupon_required' => true,
            'required_coupons' => ['VIP20'],
            'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
        ],
    ];

    $resMissing = $engine->evaluate($basket, $promos, ['coupon_codes' => []]);
    expect($resMissing['total_effective_savings_pence'])->toBe(0)
        ->and($resMissing['rejected_promotions'][0]['reason_code'])->toBe('COUPON_REQUIRED');

    $resValid = $engine->evaluate($basket, $promos, ['coupon_codes' => ['vip20']]);
    expect($resValid['total_effective_savings_pence'])->toBe(1000);
});

test('Input-order permutation invariance and modifier exclusion', function () {
    $engine = makeStackingEngine();
    $basket = [
        'lines' => [[
            'line_id' => 'L1',
            'base_price_pence' => 1000,
            'quantity' => 1,
            'modifiers' => [
                ['name' => 'Excluded Fee', 'unit_price_pence' => 500, 'quantity' => 1, 'excluded_from_promotions' => true],
            ],
        ]],
    ];
    $p1 = ['id' => '1', 'code' => 'P10', 'priority' => 100, 'combination_policy' => 'NON_STACKABLE', 'rewards' => ['type' => 'percentage', 'percentage_bps' => 1000]];
    $p2 = ['id' => '2', 'code' => 'P20', 'priority' => 200, 'combination_policy' => 'NON_STACKABLE', 'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000]];

    $resA = $engine->evaluate($basket, [$p1, $p2]);
    $resB = $engine->evaluate($basket, [$p2, $p1]);

    expect($resA['total_effective_savings_pence'])->toBe(200)
        ->and($resB['total_effective_savings_pence'])->toBe(200)
        ->and($resA['applied_promotions'][0]['code'])->toBe('P20')
        ->and($resB['applied_promotions'][0]['code'])->toBe('P20');
});

test('Promotion stacking fields persist via controller and simulator respects draft preview flag', function () {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    Business::query()->create([
        'code' => 'SNG',
        'display_name' => 'Spice N Grill',
        'legal_name' => 'Spice N Grill Ltd',
        'currency' => 'GBP',
        'timezone' => 'Europe/London',
    ]);

    $this->actingAs($user)
        ->post('/restaurant/pricing/promotions', [
            'code' => 'STACK20',
            'internal_name' => 'Stackable 20%',
            'promotion_type' => 'product_percentage',
            'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
            'caps' => ['max_discount_pence' => 1000],
            'priority' => 250,
            'is_stackable' => true,
            'combination_policy' => 'STACKABLE',
            'discount_basis' => 'REMAINING_ELIGIBLE',
            'compatible_promotion_ids' => [],
        ])
        ->assertRedirect('/restaurant/pricing/promotions');

    $promo = RestaurantPromotion::query()->where('code', 'STACK20')->first();
    expect($promo)->not->toBeNull();
    $version = $promo->versions()->first();
    expect($version->combination_policy)->toBe('STACKABLE')
        ->and($version->discount_basis)->toBe('REMAINING_ELIGIBLE')
        ->and($version->priority)->toBe(250);

    // Simulator without draft preview should not apply draft promo
    $this->actingAs($user)
        ->postJson('/restaurant/pricing/simulator/stacking', [
            'lines' => [['line_id' => 'L1', 'base_price_pence' => 5000, 'quantity' => 1]],
            'include_draft_previews' => false,
        ])
        ->assertOk()
        ->assertJsonPath('total_effective_savings_pence', 0);

    // Simulator with draft preview should apply draft promo without side effects
    $this->actingAs($user)
        ->postJson('/restaurant/pricing/simulator/stacking', [
            'lines' => [['line_id' => 'L1', 'base_price_pence' => 5000, 'quantity' => 1]],
            'include_draft_previews' => true,
        ])
        ->assertOk()
        ->assertJsonPath('total_effective_savings_pence', 1000)
        ->assertJsonPath('is_draft_preview', true);
});
