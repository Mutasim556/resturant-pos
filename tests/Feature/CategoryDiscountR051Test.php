<?php

use Modules\Business\Services\CategoryDiscountEvaluator;

it('passes all shared category discount parity vectors (CASE A through CASE K)', function () {
    $fixtures = json_decode(file_get_contents(base_path('tests/Fixtures/Pricing/category_discount_vectors.json')), true);
    $evaluator = app(CategoryDiscountEvaluator::class);

    foreach ($fixtures['cases'] as $case) {
        $res = $evaluator->evaluate($case['campaign'], $fixtures['categories'], $case['lines']);
        expect($res['total_discount_pence'])->toBe($case['expected_discount_pence'], $case['id']);
        expect($res['discounted_subtotal_pence'])->toBe($case['expected_subtotal_pence'], $case['id']);
    }
});

it('rejects unsupported future conditions in category discounts', function () {
    $evaluator = app(CategoryDiscountEvaluator::class);

    expect(fn () => $evaluator->evaluate([
        'targets' => ['category_ids' => [1]],
        'conditions' => ['min_spend_pence' => 3000],
        'rewards' => ['type' => 'percentage', 'percentage_bps' => 1500],
    ], [['id' => 1, 'parent_id' => null]], [['product_id' => 1, 'category_id' => 1, 'base_price_pence' => 1000, 'quantity' => 1]]))
        ->toThrow(InvalidArgumentException::class, 'UNSUPPORTED_CAPABILITY');
});
