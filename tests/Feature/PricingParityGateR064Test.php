<?php

use Modules\Business\Services\DiscountAllocationEngine;
use Modules\Business\Services\PricingContractEngine;
use Modules\Business\Services\PromotionStackingEngine;

test('R064 PHP Pricing Parity Gate matches all canonical shared JSON fixtures', function () {
    $json = json_decode(
        file_get_contents(base_path('tests/Fixtures/pricing/parity_gate_fixtures.json')),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $pricingEngine = new PricingContractEngine();
    $stackingEngine = new PromotionStackingEngine($pricingEngine);
    $allocationEngine = new DiscountAllocationEngine();

    foreach ($json['fixtures'] as $fixture) {
        if ($fixture['category'] === 'pricing') {
            $res = $pricingEngine->calculate($fixture['basket']);
            expect($res['basket_subtotal_pence'])->toBe($fixture['expected']['basket_subtotal_pence'], $fixture['id']);
        } elseif ($fixture['category'] === 'stacking') {
            $res = $stackingEngine->evaluate($fixture['basket'], $fixture['promotions']);
            expect($res['total_effective_savings_pence'])->toBe($fixture['expected']['total_effective_savings_pence'], $fixture['id'])
                ->and($res['final_discounted_subtotal_pence'])->toBe($fixture['expected']['final_discounted_subtotal_pence'], $fixture['id']);
        } elseif ($fixture['category'] === 'allocation') {
            $res = $allocationEngine->allocateLargestRemainder($fixture['total_discount_pence'], $fixture['components']);
            foreach ($fixture['expected'] as $k => $v) {
                expect($res[$k])->toBe($v, "{$fixture['id']}.{$k}");
            }
        }
    }
});
