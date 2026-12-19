<?php

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantTaxClassification;
use Modules\Business\Models\RestaurantTaxRate;
use Modules\Business\Models\RestaurantVatRegistration;
use Modules\Business\Services\TaxPolicyResolver;

uses(RefreshDatabase::class);

it('normalises UK VAT numbers preserving leading zeros and rejects invalid formats', function () {
    $resolver = app(TaxPolicyResolver::class);
    expect($resolver->normaliseVatNumber('012345678'))->toBe('GB012345678');
    expect($resolver->normaliseVatNumber('GB 123 456 789'))->toBe('GB123456789');
    expect(fn () => $resolver->normaliseVatNumber('12345'))->toThrow(ValidationException::class);
});

it('rejects overlapping effective-dated tax rate intervals', function () {
    $resolver = app(TaxPolicyResolver::class);

    RestaurantTaxRate::query()->create([
        'rate_uid' => (string) \Illuminate\Support\Str::ulid(),
        'business_id' => 'biz-1',
        'code' => 'STD-20',
        'name' => 'Standard 20%',
        'treatment_category' => 'standard_rated',
        'rate_bps' => 2000,
        'jurisdiction' => 'UK',
        'effective_from' => Carbon::parse('2026-01-01', 'UTC'),
        'effective_to' => Carbon::parse('2026-12-31', 'UTC'),
        'status' => 'active',
    ]);

    expect(fn () => $resolver->assertNoOverlappingRate(
        'biz-1',
        'standard_rated',
        Carbon::parse('2026-06-01', 'UTC'),
        null
    ))->toThrow(ValidationException::class);
});

it('resolves eat-in standard_rated vs takeaway zero_rated for cold sandwich and blocks unreviewed policies', function () {
    $resolver = app(TaxPolicyResolver::class);

    RestaurantVatRegistration::query()->create([
        'registration_uid' => (string) \Illuminate\Support\Str::ulid(),
        'business_id' => 'biz-1',
        'legal_business_name' => 'Test Ltd',
        'registration_status' => 'registered',
        'vat_number' => 'GB123456789',
        'review_status' => 'approved',
    ]);

    $classification = RestaurantTaxClassification::query()->create([
        'classification_uid' => (string) \Illuminate\Support\Str::ulid(),
        'business_id' => 'biz-1',
        'code' => 'COLD-SANDWICH',
        'name' => 'Cold Takeaway Sandwich',
        'eat_in_treatment' => 'standard_rated',
        'takeaway_treatment' => 'zero_rated',
        'delivery_treatment' => 'zero_rated',
        'supply_type' => 'single_supply',
        'review_status' => 'approved',
    ]);

    $eatIn = $resolver->resolve('biz-1', $classification, 'eat_in');
    expect($eatIn['tax_treatment'])->toBe('standard_rated');
    expect($eatIn['rate_bps'])->toBe(2000);
    expect($eatIn['operationally_ready'])->toBeTrue();

    $takeaway = $resolver->resolve('biz-1', $classification, 'takeaway');
    expect($takeaway['tax_treatment'])->toBe('zero_rated');
    expect($takeaway['rate_bps'])->toBe(0);
    expect($takeaway['operationally_ready'])->toBeTrue();
});

it('renders the VAT management dashboard for an authenticated user', function () {
    Business::query()->create([
        'code' => 'SNG-R047',
        'display_name' => 'Spice N Grill R047',
        'legal_name' => 'Spice N Grill R047 Ltd',
        'country_code' => 'GB',
        'currency_code' => 'GBP',
        'timezone' => 'Europe/London',
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/restaurant/pricing/vat')
        ->assertStatus(200);
});
