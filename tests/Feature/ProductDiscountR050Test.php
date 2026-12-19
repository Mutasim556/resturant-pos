<?php

use Modules\Business\Services\ProductDiscountEvaluator;

it('passes all shared product discount parity vectors (CASE A through CASE L)', function () {
    $fixtures = json_decode(file_get_contents(base_path('tests/Fixtures/Pricing/product_discount_vectors.json')), true);
    $evaluator = app(ProductDiscountEvaluator::class);

    foreach ($fixtures['cases'] as $case) {
        $res = $evaluator->evaluate($case['campaign'], $case['lines']);
        expect($res['total_discount_pence'])->toBe($case['expected_discount_pence'], $case['id']);
        expect($res['discounted_subtotal_pence'])->toBe($case['expected_subtotal_pence'], $case['id']);
    }
});

it('handles variant targeting, duplicate target protection, and explicit exclusions', function () {
    $evaluator = app(ProductDiscountEvaluator::class);

    $res = $evaluator->evaluate([
        'targets' => ['product_ids' => [1], 'variant_ids' => [103], 'excluded_variant_ids' => [102]],
        'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
    ], [
        ['product_id' => 1, 'variant_id' => 101, 'base_price_pence' => 599, 'quantity' => 1],
        ['product_id' => 1, 'variant_id' => 102, 'base_price_pence' => 949, 'quantity' => 1],
        ['product_id' => 1, 'variant_id' => 103, 'base_price_pence' => 1799, 'quantity' => 1],
    ]);

    expect($res['lines'][0]['is_eligible'])->toBeTrue();
    expect($res['lines'][1]['is_eligible'])->toBeFalse();
    expect($res['lines'][1]['applied_discount_pence'])->toBe(0);
    expect($res['lines'][2]['applied_discount_pence'])->toBe(360); // 20% of 1799 = 359.8 -> 360p (single reward)
});

it('rejects unsupported future conditions such as min_spend_pence', function () {
    $evaluator = app(ProductDiscountEvaluator::class);

    expect(fn () => $evaluator->evaluate([
        'targets' => ['product_ids' => [1]],
        'conditions' => ['min_spend_pence' => 3000],
        'rewards' => ['type' => 'percentage', 'percentage_bps' => 1000],
    ], [['product_id' => 1, 'base_price_pence' => 949, 'quantity' => 1]]))
        ->toThrow(InvalidArgumentException::class, 'UNSUPPORTED_CAPABILITY');
});
