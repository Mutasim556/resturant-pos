<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantManualDiscountAudit;
use Modules\Business\Models\RestaurantManualDiscountPolicy;
use Modules\Business\Services\ManualDiscountEngine;

uses(RefreshDatabase::class);

function setupR060Fixture(): array
{
    $cashier = User::factory()->create(['is_admin' => false, 'status' => 'active']);
    $supervisor = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'SNG',
        'display_name' => 'Spice N Grill',
        'legal_name' => 'Spice N Grill Ltd',
        'currency' => 'GBP',
        'timezone' => 'Europe/London',
    ]);

    $policy = RestaurantManualDiscountPolicy::query()->create([
        'policy_uid' => (string) Str::ulid(),
        'business_id' => (string) $business->id,
        'name' => 'Illustrative Test Policy',
        'allow_percentage' => true,
        'cashier_max_percentage_bps' => 1000, // 10%
        'allow_fixed_amount' => true,
        'cashier_max_fixed_pence' => 500, // £5.00
        'supervisor_max_percentage_bps' => 2500, // 25%
        'supervisor_max_fixed_pence' => 2000, // £20.00
        'approval_expiry_seconds' => 300,
        'allow_self_approval' => false,
        'allow_promotion_stacking' => false,
        'offline_enabled' => true,
        'offline_max_percentage_bps' => 500, // 5%
        'offline_max_fixed_pence' => 250, // £2.50
        'status' => 'active',
        'version_number' => 1,
    ]);

    return [$cashier, $supervisor, $business, $policy];
}

test('Fixture A & B: Within-limit percentage and fixed discounts apply immediately without approval', function () {
    [$cashier, , $business] = setupR060Fixture();
    $engine = new ManualDiscountEngine();

    $reqA = $engine->requestDiscount([
        'business_id' => (string) $business->id,
        'requested_by' => $cashier->id,
        'cart_reference' => 'CART-A',
        'discount_type' => 'percentage',
        'requested_value' => 1000, // 10%
        'eligible_subtotal_pence' => 5000,
        'reason_category' => 'Customer service recovery',
    ]);

    expect($reqA->status)->toBe(ManualDiscountEngine::STATUS_APPLIED)
        ->and($reqA->requires_approval)->toBeFalse()
        ->and($reqA->effective_discount_pence)->toBe(500);

    $reqB = $engine->requestDiscount([
        'business_id' => (string) $business->id,
        'requested_by' => $cashier->id,
        'cart_reference' => 'CART-B',
        'discount_type' => 'fixed_amount',
        'requested_value' => 300, // £3.00
        'eligible_subtotal_pence' => 5000,
        'reason_category' => 'Order issue',
    ]);

    expect($reqB->status)->toBe(ManualDiscountEngine::STATUS_APPLIED)
        ->and($reqB->effective_discount_pence)->toBe(300);
});

test('Fixture C, D & H: Over-limit escalation, supervisor approval, and context invalidation', function () {
    [$cashier, $supervisor, $business] = setupR060Fixture();
    $engine = new ManualDiscountEngine();

    $ctx = [
        'business_id' => (string) $business->id,
        'requested_by' => $cashier->id,
        'cart_reference' => 'CART-C',
        'cart_version' => 1,
        'discount_type' => 'percentage',
        'requested_value' => 1500, // 15%
        'eligible_subtotal_pence' => 5000,
        'reason_category' => 'Manager-authorised adjustment',
    ];

    $req = $engine->requestDiscount($ctx);
    expect($req->status)->toBe(ManualDiscountEngine::STATUS_PENDING_APPROVAL)
        ->and($req->requires_approval)->toBeTrue()
        ->and($req->effective_discount_pence)->toBe(750);

    // Self-approval must fail
    expect(fn () => $engine->approveRequest($req, $cashier->id))
        ->toThrow(ValidationException::class);

    // Supervisor approves
    $approved = $engine->approveRequest($req, $supervisor->id);
    expect($approved->status)->toBe(ManualDiscountEngine::STATUS_APPROVED);

    // Fixture H: Changing eligible subtotal invalidates approval
    $changedCtx = array_merge($ctx, ['eligible_subtotal_pence' => 6000]);
    $invalidated = $engine->applyApprovedRequest($approved, $changedCtx);
    expect($invalidated->status)->toBe(ManualDiscountEngine::STATUS_INVALIDATED);
});

test('Fixture E, F, G, I & L: Denial, supervisor ceiling, insufficient balance, promo conflict, offline bounds', function () {
    [$cashier, $supervisor, $business] = setupR060Fixture();
    $engine = new ManualDiscountEngine();

    // Fixture E: Denial preserves audit
    $reqE = $engine->requestDiscount([
        'business_id' => (string) $business->id,
        'requested_by' => $cashier->id,
        'cart_reference' => 'CART-E',
        'discount_type' => 'percentage',
        'requested_value' => 1500,
        'eligible_subtotal_pence' => 5000,
        'reason_category' => 'Order issue',
    ]);
    $denied = $engine->denyRequest($reqE, $supervisor->id, 'Not justified');
    expect($denied->status)->toBe(ManualDiscountEngine::STATUS_DENIED);
    expect(RestaurantManualDiscountAudit::query()->where('request_id', $reqE->id)->where('event_type', 'APPROVAL_DENIED')->exists())->toBeTrue();

    // Fixture F: Supervisor ceiling (30% > 25%)
    expect(fn () => $engine->requestDiscount([
        'business_id' => (string) $business->id,
        'requested_by' => $cashier->id,
        'cart_reference' => 'CART-F',
        'discount_type' => 'percentage',
        'requested_value' => 3000,
        'eligible_subtotal_pence' => 5000,
        'reason_category' => 'Order issue',
    ]))->toThrow(ValidationException::class);

    // Fixture G: Insufficient eligible balance (£5.00 on £3.00)
    expect(fn () => $engine->requestDiscount([
        'business_id' => (string) $business->id,
        'requested_by' => $cashier->id,
        'cart_reference' => 'CART-G',
        'discount_type' => 'fixed_amount',
        'requested_value' => 500,
        'eligible_subtotal_pence' => 300,
        'reason_category' => 'Order issue',
    ]))->toThrow(ValidationException::class);

    // Fixture I: Promotion conflict
    expect(fn () => $engine->requestDiscount([
        'business_id' => (string) $business->id,
        'requested_by' => $cashier->id,
        'cart_reference' => 'CART-I',
        'discount_type' => 'fixed_amount',
        'requested_value' => 500,
        'eligible_subtotal_pence' => 5000,
        'reason_category' => 'Order issue',
        'auto_promotion_discount_pence' => 1000,
    ]))->toThrow(ValidationException::class);

    // Fixture L: Offline grant limit (10% > 5% offline limit)
    expect(fn () => $engine->requestDiscount([
        'business_id' => (string) $business->id,
        'requested_by' => $cashier->id,
        'cart_reference' => 'CART-L',
        'discount_type' => 'percentage',
        'requested_value' => 1000,
        'eligible_subtotal_pence' => 5000,
        'reason_category' => 'Order issue',
        'is_offline' => true,
    ]))->toThrow(ValidationException::class);
});

test('Missing policy fails closed and Other reason requires text', function () {
    $cashier = User::factory()->create();
    $business = Business::query()->create([
        'code' => 'NOPOL',
        'display_name' => 'No Policy',
        'legal_name' => 'No Policy Ltd',
        'currency' => 'GBP',
        'timezone' => 'Europe/London',
    ]);
    $engine = new ManualDiscountEngine();

    expect(fn () => $engine->requestDiscount([
        'business_id' => (string) $business->id,
        'requested_by' => $cashier->id,
        'discount_type' => 'percentage',
        'requested_value' => 500,
        'eligible_subtotal_pence' => 5000,
        'reason_category' => 'Other',
        'reason_text' => '   ',
    ]))->toThrow(ValidationException::class);

    expect(fn () => $engine->requestDiscount([
        'business_id' => (string) $business->id,
        'requested_by' => $cashier->id,
        'discount_type' => 'percentage',
        'requested_value' => 500,
        'eligible_subtotal_pence' => 5000,
        'reason_category' => 'Order issue',
    ]))->toThrow(ValidationException::class);
});
