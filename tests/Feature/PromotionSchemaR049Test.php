<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantPromotion;
use Modules\Business\Models\RestaurantPromotionVersion;
use Modules\Business\Services\PromotionRuleValidator;

uses(RefreshDatabase::class);

it('validates declarative promotion rules and rejects invalid bounds or unknown conditions', function () {
    $validator = app(PromotionRuleValidator::class);

    $valid = $validator->validateVersionPayload('biz-1', [
        'schema_version' => '1.0.0',
        'rewards' => ['type' => 'percentage', 'percentage_bps' => 2000],
        'conditions' => ['min_spend_pence' => 3000, 'max_spend_pence' => 10000, 'rules' => [['type' => 'channel', 'value' => 'pos']]],
    ]);
    expect($valid['is_structurally_valid'])->toBeTrue();

    expect(fn () => $validator->validateVersionPayload('biz-1', [
        'rewards' => ['type' => 'percentage', 'percentage_bps' => 15000],
    ]))->toThrow(ValidationException::class);

    expect(fn () => $validator->validateVersionPayload('biz-1', [
        'conditions' => ['min_spend_pence' => 10000, 'max_spend_pence' => 3000],
    ]))->toThrow(ValidationException::class);

    expect(fn () => $validator->validateVersionPayload('biz-1', [
        'conditions' => ['rules' => [['type' => 'eval_js']]],
    ]))->toThrow(ValidationException::class);
});

it('blocks immutable version mutation and unsupported operational publication', function () {
    $validator = app(PromotionRuleValidator::class);

    $promo = RestaurantPromotion::query()->create([
        'promotion_uid' => (string) \Illuminate\Support\Str::ulid(),
        'business_id' => 'biz-1',
        'code' => 'WEEKEND-20',
        'internal_name' => 'Weekend Special',
        'promotion_type' => 'order_percentage',
        'status' => 'draft',
    ]);

    $version = RestaurantPromotionVersion::query()->create([
        'version_uid' => (string) \Illuminate\Support\Str::ulid(),
        'promotion_id' => $promo->id,
        'business_id' => 'biz-1',
        'version_number' => 1,
        'is_immutable' => true,
    ]);

    expect(fn () => $validator->assertMutable($version))->toThrow(ValidationException::class);
    expect(fn () => $validator->assertPublishable($version))->toThrow(ValidationException::class);
});

it('renders the promotions dashboard for an authenticated user', function () {
    Business::query()->create([
        'code' => 'SNG-R049',
        'display_name' => 'Spice N Grill R049',
        'legal_name' => 'Spice N Grill R049 Ltd',
        'country_code' => 'GB',
        'currency_code' => 'GBP',
        'timezone' => 'Europe/London',
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/restaurant/pricing/promotions')
        ->assertStatus(200);
});
