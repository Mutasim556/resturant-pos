<?php

declare(strict_types=1);

use Modules\Business\Services\PromotionCapEvaluator;

it('matches all shared R053 promotion cap parity vectors', function () {
    $vectors = json_decode(
        file_get_contents(base_path('tests/Fixtures/Pricing/promotion_cap_vectors.json')),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $evaluator = app(PromotionCapEvaluator::class);

    foreach ($vectors as $vector) {
        $result = $evaluator->evaluate($vector['lines'], $vector['rule']);

        foreach ($vector['expected'] as $key => $expectedValue) {
            expect($result[$key])->toBe(
                $expectedValue,
                "Vector [{$vector['name']}] mismatch on [{$key}]"
            );
        }
    }
});

it('rejects negative caps and out-of-range percentage ceilings', function () {
    $evaluator = app(PromotionCapEvaluator::class);

    expect(fn () => $evaluator->evaluate(
        [['line_id' => 'a', 'unit_price_pence' => 1000, 'quantity' => 1]],
        ['reward_type' => 'percentage', 'reward_value' => 1000, 'max_discount_pence' => -1]
    ))->toThrow(InvalidArgumentException::class);

    expect(fn () => $evaluator->evaluate(
        [['line_id' => 'a', 'unit_price_pence' => 1000, 'quantity' => 1]],
        ['reward_type' => 'percentage', 'reward_value' => 1000, 'max_effective_percentage_bps' => 10001]
    ))->toThrow(InvalidArgumentException::class);

    expect(fn () => $evaluator->evaluate(
        [['line_id' => 'a', 'unit_price_pence' => 1000, 'quantity' => 1]],
        ['reward_type' => 'percentage', 'reward_value' => 1000, 'max_discounted_quantity' => -2]
    ))->toThrow(InvalidArgumentException::class);
});
