<?php

use Modules\Business\Services\VATCalculationService;

it('passes all shared VAT parity vectors (CASE A through CASE I)', function () {
    $fixtures = json_decode(file_get_contents(base_path('tests/Fixtures/Pricing/vat_parity_vectors.json')), true);
    $vat = app(VATCalculationService::class);

    foreach ($fixtures['line_cases'] as $case) {
        $res = $vat->calculateInclusiveLine($case['gross_pence'], $case['rate_bps'], $case['treatment']);
        expect($res['net_pence'])->toBe($case['expected_net'], $case['id']);
        expect($res['vat_pence'])->toBe($case['expected_vat'], $case['id']);
        expect($res['net_pence'] + $res['vat_pence'])->toBe($case['gross_pence']);
    }

    foreach ($fixtures['mixed_cases'] as $case) {
        $res = $vat->allocateMixedSupplies($case['total_gross_pence'], $case['supplies']);
        if (isset($case['expected_net'])) {
            expect($res['net_pence'])->toBe($case['expected_net'], $case['id']);
            expect($res['vat_pence'])->toBe($case['expected_vat'], $case['id']);
        }
        if (isset($case['expected_gross_allocations'])) {
            expect(array_column($res['supplies'], 'gross_pence'))->toBe($case['expected_gross_allocations']);
        }
    }
});

it('calculates partial and final refunds and rejects excessive refunds (CASE J)', function () {
    $vat = app(VATCalculationService::class);

    $first = $vat->calculateRefund(1200, 1000, 200, 2000, 'standard_rated', 600, 0, 0, 0);
    expect($first['refund_net_pence'])->toBe(500);
    expect($first['refund_vat_pence'])->toBe(100);
    expect($first['remaining_gross_pence'])->toBe(600);

    $second = $vat->calculateRefund(1200, 1000, 200, 2000, 'standard_rated', 600, 600, 500, 100);
    expect($second['refund_net_pence'])->toBe(500);
    expect($second['refund_vat_pence'])->toBe(100);
    expect($second['remaining_gross_pence'])->toBe(0);

    expect(fn () => $vat->calculateRefund(1200, 1000, 200, 2000, 'standard_rated', 100, 1200, 1000, 200))
        ->toThrow(InvalidArgumentException::class, 'REFUND_EXCEEDS_ORIGINAL');
});

it('rejects unknown tax treatment without returning zero VAT', function () {
    $vat = app(VATCalculationService::class);
    expect(fn () => $vat->calculateInclusiveLine(549, 0, 'unknown'))
        ->toThrow(InvalidArgumentException::class, 'UNRESOLVED_TAX_TREATMENT');
});
