<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Business\Services\CouponCodeNormalizer;
use Modules\Business\Services\CouponEligibilityEvaluator;
use Modules\Business\Services\CouponReservationService;

uses(RefreshDatabase::class);

function insertTestCoupon(array $overrides = []): int
{
    return (int) DB::table('restaurant_coupons')->insertGetId(array_merge([
        'uuid' => (string) Str::uuid(),
        'business_id' => 999001,
        'display_code' => 'WELCOME10',
        'normalized_code' => 'WELCOME10',
        'name' => 'Test Coupon',
        'code_mode' => 'manual',
        'lifecycle_status' => 'published',
        'total_limit' => 100,
        'per_customer_limit' => null,
        'requires_verified_identity' => false,
        'requires_first_order' => false,
        'committed_count' => 0,
        'reserved_count' => 0,
        'version' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides));
}

it('normalises coupon codes and rejects invalid formats', function () {
    $normalizer = app(CouponCodeNormalizer::class);

    expect($normalizer->normalize('  welcome10  '))->toBe('WELCOME10');
    expect($normalizer->normalize('Save_5-UK'))->toBe('SAVE_5-UK');

    expect(fn () => $normalizer->normalize('WELCOME 10'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $normalizer->normalize(''))->toThrow(InvalidArgumentException::class);
});

it('evaluates non-mutating coupon preview without consuming quota', function () {
    insertTestCoupon([
        'display_code' => 'SAVE5',
        'normalized_code' => 'SAVE5',
        'total_limit' => 1,
        'committed_count' => 0,
        'reserved_count' => 0,
    ]);

    $evaluator = app(CouponEligibilityEvaluator::class);
    $lines = [['line_id' => 'kebab', 'unit_price_pence' => 5000, 'quantity' => 1, 'eligible' => true]];
    $rule = ['reward_type' => 'fixed_amount', 'reward_value' => 500, 'min_spend_pence' => 3000, 'lifecycle_status' => 'published'];

    for ($i = 0; $i < 5; $i++) {
        $res = $evaluator->evaluatePreview(999001, ' save5 ', $lines, $rule);
        expect($res['eligible'])->toBeTrue();
        expect($res['final_discount_pence'])->toBe(500);
        expect($res['preview_only'])->toBeTrue();
    }

    $coupon = DB::table('restaurant_coupons')->where('business_id', 999001)->where('normalized_code', 'SAVE5')->first();
    expect((int) $coupon->reserved_count)->toBe(0);
    expect((int) $coupon->committed_count)->toBe(0);
});

it('enforces last remaining quota, idempotent retry, commit, release, and first-order claim', function () {
    insertTestCoupon([
        'display_code' => 'LAST1',
        'normalized_code' => 'LAST1',
        'total_limit' => 100,
        'committed_count' => 99,
        'reserved_count' => 0,
    ]);

    $service = app(CouponReservationService::class);

    // First counter gets the last remaining use
    $r1 = $service->reserve(999001, 'last1', 'idem-counter-1', ['counter_id' => 'C1']);
    expect($r1['success'])->toBeTrue();
    expect($r1['idempotent_replay'])->toBeFalse();

    // Idempotent retry with same key returns same reservation
    $r1Retry = $service->reserve(999001, 'LAST1', 'idem-counter-1', ['counter_id' => 'C1']);
    expect($r1Retry['success'])->toBeTrue();
    expect($r1Retry['idempotent_replay'])->toBeTrue();
    expect($r1Retry['reservation_uuid'])->toBe($r1['reservation_uuid']);

    // Second counter fails because quota is exhausted
    $r2 = $service->reserve(999001, 'LAST1', 'idem-counter-2', ['counter_id' => 'C2']);
    expect($r2['success'])->toBeFalse();
    expect($r2['reason_code'])->toBe('COUPON_QUOTA_EXHAUSTED');

    // Release restores capacity once
    $rel = $service->release(999001, $r1['reservation_uuid'], 'cancelled');
    expect($rel['success'])->toBeTrue();
    $rel2 = $service->release(999001, $r1['reservation_uuid'], 'cancelled');
    expect($rel2['idempotent_replay'])->toBeTrue();

    // Reserve again and commit
    $r3 = $service->reserve(999001, 'LAST1', 'idem-counter-3', ['counter_id' => 'C1']);
    expect($r3['success'])->toBeTrue();
    $commit = $service->commit(999001, $r3['reservation_uuid']);
    expect($commit['success'])->toBeTrue();

    $coupon = DB::table('restaurant_coupons')->where('business_id', 999001)->where('normalized_code', 'LAST1')->first();
    expect((int) $coupon->committed_count)->toBe(100);
    expect((int) $coupon->reserved_count)->toBe(0);
});

it('blocks first-order claims across different codes for the same verified customer', function () {
    insertTestCoupon([
        'display_code' => 'FIRSTA',
        'normalized_code' => 'FIRSTA',
        'requires_verified_identity' => true,
        'requires_first_order' => true,
    ]);
    insertTestCoupon([
        'display_code' => 'FIRSTB',
        'normalized_code' => 'FIRSTB',
        'requires_verified_identity' => true,
        'requires_first_order' => true,
    ]);

    $service = app(CouponReservationService::class);
    $r1 = $service->reserve(999001, 'FIRSTA', 'idem-fo-1', ['customer_id' => 'cust-123']);
    expect($r1['success'])->toBeTrue();

    $r2 = $service->reserve(999001, 'FIRSTB', 'idem-fo-2', ['customer_id' => 'cust-123']);
    expect($r2['success'])->toBeFalse();
    expect($r2['reason_code'])->toBe('FIRST_ORDER_ALREADY_CLAIMED');
});
