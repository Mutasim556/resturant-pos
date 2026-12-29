<?php

declare(strict_types=1);

use Modules\Business\Services\ProductPricePresentationResolver;

it('resolves variant ranges, single variants, identical variants, unpriced, and intentionally free products', function () {
    $resolver = app(ProductPricePresentationResolver::class);

    // Fixture A: 479, 1149, 1649 -> £4.79–£16.49
    $a = $resolver->resolve(0, [
        ['price_pence' => 479, 'is_available' => false],
        ['price_pence' => 1149, 'is_available' => false],
        ['price_pence' => 1649, 'is_available' => false],
    ]);
    expect($a['display'])->toBe('£4.79–£16.49');
    expect($a['min_display'])->toBe('£4.79');
    expect($a['max_display'])->toBe('£16.49');
    expect($a['available_variants_count'])->toBe(0);
    expect($a['total_variants_count'])->toBe(3);

    // Fixture B: single priced variant 479 -> £4.79
    $b = $resolver->resolve(null, [['price_pence' => 479, 'is_available' => true]]);
    expect($b['display'])->toBe('£4.79');

    // Fixture C: three identical variants 499 -> £4.99 (not £4.99–£4.99)
    $c = $resolver->resolve(null, [
        ['price_pence' => 499],
        ['price_pence' => 499],
        ['price_pence' => 499],
    ]);
    expect($c['display'])->toBe('£4.99');

    // Fixture D: no configured price -> Price not configured
    $d = $resolver->resolve(null, []);
    expect($d['display'])->toBe('Price not configured');

    // Fixture E: intentionally free
    $e = $resolver->resolve(0, [], true);
    expect($e['display'])->toBe('Free');
});
