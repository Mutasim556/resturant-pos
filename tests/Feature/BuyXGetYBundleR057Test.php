<?php

declare(strict_types=1);

use Modules\Business\Services\BuyXGetYRewardEvaluator;
use Modules\Business\Services\PromotionalBundleEvaluator;

it('matches all shared R057 BXGY and Bundle parity vectors', function () {
    $fixtures = json_decode(
        file_get_contents(base_path('tests/Fixtures/Pricing/bxgy_bundle_vectors.json')),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $bxgyEvaluator = app(BuyXGetYRewardEvaluator::class);
    foreach ($fixtures['bxgy_cases'] as $case) {
        $result = $bxgyEvaluator->evaluate($case['lines'], $case['rule']);
        foreach ($case['expected'] as $key => $expectedValue) {
            expect($result[$key])->toBe($expectedValue, "BXGY case [{$case['name']}] mismatch on [{$key}]");
        }
    }

    $bundleEvaluator = app(PromotionalBundleEvaluator::class);
    foreach ($fixtures['bundle_cases'] as $case) {
        $result = $bundleEvaluator->evaluate($case['lines'], $case['rule']);
        foreach ($case['expected'] as $key => $expectedValue) {
            expect($result[$key])->toBe($expectedValue, "Bundle case [{$case['name']}] mismatch on [{$key}]");
        }
    }
});
