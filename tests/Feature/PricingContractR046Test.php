<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Business\Models\Business;
use Modules\Business\Services\MoneyPence;
use Modules\Business\Services\PricingContractEngine;

uses(RefreshDatabase::class);

it('parses valid GBP strings to exact integer pence and rejects invalid precision', function () {
    expect(MoneyPence::parseGbpToPence('5'))->toBe(500);
    expect(MoneyPence::parseGbpToPence('5.4'))->toBe(540);
    expect(MoneyPence::parseGbpToPence('5.49'))->toBe(549);
    expect(MoneyPence::parseGbpToPence('0.69'))->toBe(69);
    expect(MoneyPence::parseGbpToPence('£27.99'))->toBe(2799);

    expect(fn () => MoneyPence::parseGbpToPence('5.999'))->toThrow(InvalidArgumentException::class);
    expect(fn () => MoneyPence::parseGbpToPence('-5.49'))->toThrow(InvalidArgumentException::class);
    expect(fn () => MoneyPence::parseGbpToPence('NaN'))->toThrow(InvalidArgumentException::class);
});

it('passes all shared JSON parity vectors in Laravel', function () {
    $fixtures = json_decode(file_get_contents(base_path('tests/Fixtures/Pricing/parity_vectors.json')), true);
    $engine = app(PricingContractEngine::class);

    foreach ($fixtures['valid_cases'] as $case) {
        $result = $engine->calculate($case['request']);
        expect($result['basket_subtotal_pence'])->toBe($case['expected_basket_subtotal_pence'], $case['id']);
    }

    foreach ($fixtures['invalid_cases'] as $case) {
        expect(fn () => $engine->calculate($case['request']))
            ->toThrow(InvalidArgumentException::class, $case['expected_error_substring']);
    }
});

it('renders the pricing simulator and calculates via backend endpoint', function () {
    Business::query()->create([
        'code' => 'SNG-R046',
        'display_name' => 'Spice N Grill R046',
        'legal_name' => 'Spice N Grill R046 Ltd',
        'country_code' => 'GB',
        'currency_code' => 'GBP',
        'timezone' => 'Europe/London',
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/restaurant/pricing/simulator')
        ->assertStatus(200);

    $this->actingAs($user)
        ->postJson('/restaurant/pricing/simulator/calculate', [
            'currency' => 'GBP',
            'lines' => [[
                'product_name' => 'Burger',
                'base_price_pence' => 549,
                'quantity' => 3,
                'modifiers' => [
                    ['name' => 'Extra Cheese', 'unit_price_pence' => 100, 'quantity' => 2],
                    ['name' => 'Extra Sauce', 'unit_price_pence' => 69, 'quantity' => 1],
                ],
            ]],
        ])
        ->assertStatus(200)
        ->assertJsonPath('basket_subtotal_pence', 2454);
});
