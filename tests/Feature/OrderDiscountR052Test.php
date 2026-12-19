<?php

use Modules\Business\Services\OrderDiscountEvaluator;

it('passes all shared order discount parity vectors (CASE A through CASE L)', function () {
    $fixtures = json_decode(file_get_contents(base_path('tests/Fixtures/Pricing/order_discount_vectors.json')), true);
    $evaluator = app(OrderDiscountEvaluator::class);

    foreach ($fixtures['cases'] as $case) {
        $res = $evaluator->evaluate($case['campaign'], $case['lines']);
        expect($res['is_eligible'])->toBe($case['expected_eligible'], $case['id']);
        expect($res['applied_discount_pence'])->toBe($case['expected_discount_pence'], $case['id']);
        expect($res['discounted_subtotal_pence'])->toBe($case['expected_subtotal_pence'], $case['id']);
    }
});

it('rejects invalid thresholds and unsupported configurable caps (R053)', function () {
    $evaluator = app(OrderDiscountEvaluator::class);

    expect(fn () => $evaluator->evaluate([
        'conditions' => ['min_spend_pence' => 10000, 'max_spend_pence' => 3000],
        'rewards' => ['type' => 'fixed_order', 'amount_pence' => 500],
    ], [['product_id' => 1, 'base_price_pence' => 5000, 'quantity' => 1]]))
        ->toThrow(InvalidArgumentException::class, 'INVALID_SPEND_THRESHOLD');

    expect(fn () => $evaluator->evaluate([
        'caps' => ['max_discount_pence' => 1000],
        'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
    ], [['product_id' => 1, 'base_price_pence' => 5000, 'quantity' => 1]]))
        ->toThrow(InvalidArgumentException::class, 'UNSUPPORTED_CAPABILITY');
});
