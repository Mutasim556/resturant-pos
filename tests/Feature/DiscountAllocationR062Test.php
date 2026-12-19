<?php

use Illuminate\Validation\ValidationException;
use Modules\Business\Services\DiscountAllocationEngine;
use Modules\Business\Services\RefundBasisService;

test('Fixture A, B & C: Proportional allocation, penny residual tie-break, and exclusions', function () {
    $engine = new DiscountAllocationEngine();

    // Fixture A: £30.00 and £20.00 with £10.00 discount
    $snapA = $engine->buildSnapshot([
        ['id' => 'A', 'original_gross_pence' => 3000, 'tax_rate_bps' => 2000, 'tax_treatment' => 'STANDARD'],
        ['id' => 'B', 'original_gross_pence' => 2000, 'tax_rate_bps' => 2000, 'tax_treatment' => 'STANDARD'],
    ], 1000, 0);

    expect($snapA['lines'][0]['final_gross_pence'])->toBe(2400)
        ->and($snapA['lines'][1]['final_gross_pence'])->toBe(1600)
        ->and($snapA['final_gross_pence'])->toBe(4000);

    // Fixture B: Three £1.00 lines, £0.01 discount -> Line A gets £0.01 regardless of input order
    $alloc1 = $engine->allocateLargestRemainder(1, [
        ['id' => 'A', 'weight_pence' => 100],
        ['id' => 'B', 'weight_pence' => 100],
        ['id' => 'C', 'weight_pence' => 100],
    ]);
    $alloc2 = $engine->allocateLargestRemainder(1, [
        ['id' => 'C', 'weight_pence' => 100],
        ['id' => 'B', 'weight_pence' => 100],
        ['id' => 'A', 'weight_pence' => 100],
    ]);
    expect($alloc1)->toBe(['A' => 1, 'B' => 0, 'C' => 0])
        ->and($alloc2)->toBe(['C' => 0, 'B' => 0, 'A' => 1]);

    // Fixture C: Modifier & fee exclusion (£40 eligible, £8 excluded, £4 discount)
    $snapC = $engine->buildSnapshot([
        ['id' => 'FOOD', 'original_gross_pence' => 4000, 'eligible' => true, 'tax_rate_bps' => 2000, 'tax_treatment' => 'STANDARD'],
        ['id' => 'DELIV', 'original_gross_pence' => 800, 'eligible' => false, 'tax_rate_bps' => 0, 'tax_treatment' => 'ZERO'],
    ], 400, 0);
    expect($snapC['lines'][0]['final_gross_pence'])->toBe(3600)
        ->and($snapC['lines'][1]['final_gross_pence'])->toBe(800)
        ->and($snapC['final_gross_pence'])->toBe(4400);
});

test('Fixture D, F, G & M: Mixed-rate VAT, unit partitions, compatible stacking, and unresolved tax', function () {
    $engine = new DiscountAllocationEngine();

    // Fixture D: £12.00 @ 20%, £8.00 @ 0%, £5.00 discount -> £15.00 gross, £13.50 net, £1.50 VAT
    $snapD = $engine->buildSnapshot([
        ['id' => 'A', 'original_gross_pence' => 1200, 'tax_rate_bps' => 2000, 'tax_treatment' => 'STANDARD'],
        ['id' => 'B', 'original_gross_pence' => 800, 'tax_rate_bps' => 0, 'tax_treatment' => 'ZERO'],
    ], 500, 0);

    expect($snapD['final_gross_pence'])->toBe(1500)
        ->and($snapD['net_pence'])->toBe(1350)
        ->and($snapD['vat_pence'])->toBe(150);

    // Fixture F: 3 units @ £1.00, £0.01 discount -> [99, 100, 100]
    $snapF = $engine->buildSnapshot([
        ['id' => 'U', 'quantity' => 3, 'original_gross_pence' => 300, 'tax_rate_bps' => 2000, 'tax_treatment' => 'STANDARD'],
    ], 1, 0);
    expect($snapF['lines'][0]['unit_values_pence'])->toBe([99, 100, 100])
        ->and(array_sum($snapF['lines'][0]['unit_values_pence']))->toBe(299);

    // Fixture G: Compatible stacking (£10 auto + £4 manual on £50)
    $snapG = $engine->buildSnapshot([
        ['id' => 'A', 'original_gross_pence' => 5000, 'tax_rate_bps' => 2000, 'tax_treatment' => 'STANDARD'],
    ], 1000, 400);
    expect($snapG['auto_discount_pence'])->toBe(1000)
        ->and($snapG['manual_discount_pence'])->toBe(400)
        ->and($snapG['final_gross_pence'])->toBe(3600);

    // Fixture M: Unresolved tax
    $snapM = $engine->buildSnapshot([
        ['id' => 'A', 'original_gross_pence' => 1000, 'tax_treatment' => 'UNRESOLVED'],
    ], 200, 0);
    expect($snapM['final_gross_pence'])->toBe(800)
        ->and($snapM['net_pence'])->toBeNull()
        ->and($snapM['vat_pence'])->toBeNull()
        ->and($snapM['reconciliation_status'])->toBe('UNRESOLVED_TAX');
});

test('Fixture H, I, J, L & N: Full, partial, excess, repeated quantity refunds, and missing payment evidence', function () {
    $alloc = new DiscountAllocationEngine();
    $refund = new RefundBasisService();

    $snap = $alloc->buildSnapshot([
        ['id' => 'A', 'quantity' => 1, 'original_gross_pence' => 3000, 'tax_rate_bps' => 2000, 'tax_treatment' => 'STANDARD'],
        ['id' => 'B', 'quantity' => 1, 'original_gross_pence' => 2000, 'tax_rate_bps' => 2000, 'tax_treatment' => 'STANDARD'],
    ], 1000, 0);

    // Fixture H: Full refund basis = £40.00
    $resH = $refund->calculate($snap, ['A' => 1, 'B' => 1], 4000, 0);
    expect($resH['calculated_item_basis_pence'])->toBe(4000)
        ->and($resH['remaining_paid_authority_pence'])->toBe(0);

    // Fixture I: Partial refund Product A = £24.00
    $resI = $refund->calculate($snap, ['A' => 1], 4000, 0);
    expect($resI['calculated_item_basis_pence'])->toBe(2400)
        ->and($resI['remaining_paid_authority_pence'])->toBe(1600);

    // Fixture J: Excess refund request (£15.00 when only £10.00 remains)
    expect(fn () => $refund->calculate($snap, ['B' => 1], 4000, 3000))
        ->toThrow(ValidationException::class);

    // Fixture L: Repeated quantity refunds on [99, 100, 100]
    $snapL = $alloc->buildSnapshot([
        ['id' => 'U', 'quantity' => 3, 'original_gross_pence' => 300, 'tax_rate_bps' => 2000, 'tax_treatment' => 'STANDARD'],
    ], 1, 0);
    $r1 = $refund->calculate($snapL, ['U' => 1], 299, 0, ['U' => 0]);
    $r2 = $refund->calculate($snapL, ['U' => 1], 299, 99, ['U' => 1]);
    $r3 = $refund->calculate($snapL, ['U' => 1], 299, 199, ['U' => 2]);
    expect($r1['calculated_item_basis_pence'] + $r2['calculated_item_basis_pence'] + $r3['calculated_item_basis_pence'])->toBe(299);
    expect(fn () => $refund->calculate($snapL, ['U' => 1], 299, 299, ['U' => 3]))
        ->toThrow(ValidationException::class);

    // Fixture N: Missing payment evidence
    $resN = $refund->calculate($snap, ['A' => 1], null, 0);
    expect($resN['calculated_item_basis_pence'])->toBe(2400)
        ->and($resN['refundable_payment_status'])->toBe('UNRESOLVED_PAYMENT_EVIDENCE');
});
