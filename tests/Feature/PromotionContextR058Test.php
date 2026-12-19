<?php

declare(strict_types=1);

use Modules\Business\Services\PromotionContextEvaluator;

it('matches all shared R058 context eligibility parity vectors', function () {
    $vectors = json_decode(
        file_get_contents(base_path('tests/Fixtures/Pricing/promotion_context_vectors.json')),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $evaluator = app(PromotionContextEvaluator::class);
    foreach ($vectors as $vector) {
        $result = $evaluator->evaluateContext($vector['conditions'], $vector['context']);
        foreach ($vector['expected'] as $key => $expectedValue) {
            expect($result[$key])->toBe($expectedValue, "Context case [{$vector['name']}] mismatch on [{$key}]");
        }
    }
});

it('evaluates combined website delivery VIP £75 basket with £10 cap and rejects terminal branch mismatch', function () {
    $evaluator = app(PromotionContextEvaluator::class);

    // Case P: Combined financial reward (£75 basket, 20% capped at £10)
    $res = $evaluator->evaluateWithBasket(
        [['line_id' => 'feast', 'unit_price_pence' => 7500, 'quantity' => 1, 'eligible' => true]],
        [
            'reward_type' => 'percentage',
            'reward_value' => 2000,
            'min_spend_pence' => 3000,
            'max_discount_pence' => 1000,
            'context_conditions' => [
                'included_branch_ids' => ['soton'],
                'included_channels' => ['website'],
                'included_order_types' => ['delivery'],
                'included_customer_group_ids' => ['vip'],
                'requires_delivery_serviceability' => true,
            ],
        ],
        [
            'branch_id' => 'soton',
            'sales_channel' => 'website',
            'order_type' => 'delivery',
            'verified_customer_id' => 'cust-vip-1',
            'identity_verified' => true,
            'membership_verified' => true,
            'customer_group_ids' => ['vip'],
            'delivery_provider_available' => true,
            'delivery_serviceable' => true,
        ]
    );
    expect($res['eligible'])->toBeTrue();
    expect($res['final_discount_pence'])->toBe(1000);
    expect($res['final_subtotal_pence'])->toBe(6500);

    // Case C: Terminal branch mismatch rejected
    $termMismatch = $evaluator->evaluateContext(
        ['included_terminal_ids' => ['term-1']],
        ['branch_id' => 'soton', 'terminal_id' => 'term-1', 'terminal_branch_id' => 'other-branch']
    );
    expect($termMismatch['eligible'])->toBeFalse();
    expect($termMismatch['reason_code'])->toBe('TERMINAL_BRANCH_MISMATCH');
});
