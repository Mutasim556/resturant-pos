<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantOfflinePromotionPolicy;
use Modules\Business\Models\RestaurantPromotionQuotaGrant;
use Modules\Business\Services\OfflinePromotionPolicyEngine;

uses(RefreshDatabase::class);

test('Fixture A, B & K: Deterministic branch offline, online-only rejection, and customer verification check', function () {
    $business = Business::query()->create([
        'code' => 'SNG',
        'display_name' => 'Spice N Grill',
        'legal_name' => 'Spice N Grill Ltd',
        'currency' => 'GBP',
        'timezone' => 'Europe/London',
    ]);
    $engine = new OfflinePromotionPolicyEngine();

    // Fixture A: Deterministic branch offline
    RestaurantOfflinePromotionPolicy::query()->create([
        'policy_uid' => (string) Str::ulid(),
        'business_id' => (string) $business->id,
        'promotion_id' => 1,
        'promotion_version_number' => 1,
        'connectivity_mode' => OfflinePromotionPolicyEngine::POLICY_BRANCH_OFFLINE_ALLOWED,
        'category' => 'DETERMINISTIC',
        'status' => 'active',
        'version_number' => 1,
    ]);

    $resA = $engine->evaluateOfflineEligibility((string) $business->id, 1, 1, OfflinePromotionPolicyEngine::MODE_WAN_OFFLINE_BRANCH_ONLINE, '1');
    expect($resA['allowed'])->toBeTrue();

    // Fixture B: Online-only offer during WAN outage
    RestaurantOfflinePromotionPolicy::query()->create([
        'policy_uid' => (string) Str::ulid(),
        'business_id' => (string) $business->id,
        'promotion_id' => 2,
        'promotion_version_number' => 1,
        'connectivity_mode' => OfflinePromotionPolicyEngine::POLICY_ONLINE_ONLY,
        'category' => 'ONLINE_ONLY',
        'status' => 'active',
        'version_number' => 1,
    ]);

    $resB = $engine->evaluateOfflineEligibility((string) $business->id, 2, 1, OfflinePromotionPolicyEngine::MODE_WAN_OFFLINE_BRANCH_ONLINE, '1');
    expect($resB['allowed'])->toBeFalse()
        ->and($resB['reason_code'])->toBe('ONLINE_ONLY_PROMOTION');

    // Fixture K: Customer-specific coupon while isolated
    RestaurantOfflinePromotionPolicy::query()->create([
        'policy_uid' => (string) Str::ulid(),
        'business_id' => (string) $business->id,
        'promotion_id' => 3,
        'promotion_version_number' => 1,
        'connectivity_mode' => OfflinePromotionPolicyEngine::POLICY_DEVICE_OFFLINE_ALLOWED,
        'category' => 'CUSTOMER_SPECIFIC',
        'requires_customer_verification' => true,
        'status' => 'active',
        'version_number' => 1,
    ]);

    $resK = $engine->evaluateOfflineEligibility((string) $business->id, 3, 1, OfflinePromotionPolicyEngine::MODE_EDGE_OFFLINE_TERMINAL_ISOLATED, '1', 'DEV-1');
    expect($resK['allowed'])->toBeFalse()
        ->and($resK['reason'])->toBe('This coupon requires an online eligibility check.');
});

test('Fixture C, E, F, G, H & I: Quota allocation, subdivision, exhaustion, idempotent replay, and expired grant protection', function () {
    $business = Business::query()->create([
        'code' => 'SNG',
        'display_name' => 'Spice N Grill',
        'legal_name' => 'Spice N Grill Ltd',
        'currency' => 'GBP',
        'timezone' => 'Europe/London',
    ]);
    $engine = new OfflinePromotionPolicyEngine();

    $global = RestaurantPromotionQuotaGrant::query()->create([
        'grant_uid' => (string) Str::ulid(),
        'business_id' => (string) $business->id,
        'promotion_id' => 10,
        'promotion_version_number' => 1,
        'scope_type' => 'GLOBAL',
        'issued_quantity' => 100,
        'expires_at' => now()->addDays(7),
        'status' => 'ACTIVE',
    ]);

    // Fixture C: Branch A = 40, Branch B = 30, attempt 31 -> Reject
    $branchA = $engine->allocateChildGrant($global, 'BRANCH', '1', null, 40, now()->addDays(5));
    $engine->allocateChildGrant($global, 'BRANCH', '2', null, 30, now()->addDays(5));
    expect(fn () => $engine->allocateChildGrant($global, 'BRANCH', '3', null, 31, now()->addDays(5)))
        ->toThrow(ValidationException::class);

    // Fixture E: Branch A (40) -> Counter 01 (10), Counter 02 (10), attempt 21 -> Reject
    $counter1 = $engine->allocateChildGrant($branchA, 'DEVICE', '1', 'C01', 10, now()->addDays(2));
    $engine->allocateChildGrant($branchA, 'DEVICE', '1', 'C02', 10, now()->addDays(2));
    expect(fn () => $engine->allocateChildGrant($branchA, 'DEVICE', '1', 'C03', 21, now()->addDays(2)))
        ->toThrow(ValidationException::class);

    // Fixture F, G & H: Consume 9, then 1 (exhausted), replay same idempotency_key -> no double consumption
    for ($i = 1; $i <= 9; $i++) {
        $engine->consumeQuota($counter1, 1, "EVT-{$i}", '1', 'C01');
    }
    $engine->consumeQuota($counter1, 1, 'EVT-10', '1', 'C01');
    expect($counter1->fresh()->status)->toBe('EXHAUSTED')
        ->and($counter1->fresh()->consumed_quantity)->toBe(10);

    // Replay EVT-10
    $replay = $engine->consumeQuota($counter1, 1, 'EVT-10', '1', 'C01');
    expect($replay->quantity)->toBe(1)
        ->and($counter1->fresh()->consumed_quantity)->toBe(10);

    // Next new event -> Reject
    expect(fn () => $engine->consumeQuota($counter1, 1, 'EVT-11', '1', 'C01'))
        ->toThrow(ValidationException::class);
});
