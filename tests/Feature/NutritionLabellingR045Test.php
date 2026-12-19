<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantFoodLabelVersion;
use Modules\Business\Services\FoodLabellingService;
use Modules\Business\Services\NutritionCalculationService;

uses(RefreshDatabase::class);

it('calculates exact ingredient kcal (200 kcal/100g x 150g = 300 kcal)', function () {
    $calc = app(NutritionCalculationService::class);
    $res = $calc->calculate([
        ['name' => 'Chicken Breast', 'quantity' => 150, 'unit' => 'g', 'energy_kcal_per_100' => 200],
    ]);

    expect($res['is_complete'])->toBeTrue();
    expect($res['energy_kcal'])->toBe(300.0);
});

it('keeps total unknown when any component lacks nutrition evidence', function () {
    $calc = app(NutritionCalculationService::class);
    $res = $calc->calculate([
        ['name' => 'Chicken Breast', 'quantity' => 150, 'unit' => 'g', 'energy_kcal_per_100' => 200],
        ['name' => 'Secret Sauce', 'quantity' => 30, 'unit' => 'g', 'energy_kcal_per_100' => null],
    ]);

    expect($res['is_complete'])->toBeFalse();
    expect($res['energy_kcal'])->toBeNull();
    expect($res['known_subtotal_kcal'])->toBe(300.0);
});

it('calculates modifier and combo totals with repeated extras (450 + 2x80 + 320 + 140 = 1070 kcal)', function () {
    $calc = app(NutritionCalculationService::class);
    $res = $calc->calculate([
        ['name' => 'Base Burger', 'quantity' => 1, 'unit' => 'portion', 'energy_kcal_per_portion' => 450],
        ['name' => 'Extra Cheese', 'quantity' => 1, 'unit' => 'portion', 'repeat_count' => 2, 'energy_kcal_per_portion' => 80],
        ['name' => 'Fries', 'quantity' => 1, 'unit' => 'portion', 'energy_kcal_per_portion' => 320],
        ['name' => 'Drink', 'quantity' => 1, 'unit' => 'portion', 'energy_kcal_per_portion' => 140],
    ]);

    expect($res['is_complete'])->toBeTrue();
    expect($res['energy_kcal'])->toBe(1070.0);
});

it('determines food classification for non-prepacked, ppds, and prepacked', function () {
    $calc = app(NutritionCalculationService::class);

    expect($calc->determineClassification(['is_packaged' => true, 'packaged_before_selection' => false]))->toBe('non_prepacked');
    expect($calc->determineClassification(['is_packaged' => true, 'packaged_before_selection' => true, 'packaging_location' => 'Southampton', 'selling_location' => 'Southampton']))->toBe('ppds');
    expect($calc->determineClassification(['is_packaged' => true, 'packaged_before_selection' => true, 'packaging_location' => 'Central Kitchen', 'selling_location' => 'Southampton']))->toBe('prepacked');
});

it('emphasises every allergen occurrence and blocks unverified label approval', function () {
    $service = app(FoodLabellingService::class);
    $html = $service->emphasiseAllergens('Wheat flour, milk, butter (milk), sesame', ['milk', 'wheat']);

    expect($html)->toContain('<strong>Wheat</strong>');
    expect(substr_count($html, '<strong>milk</strong>'))->toBe(2);

    $label = RestaurantFoodLabelVersion::query()->create([
        'label_uid' => (string) \Illuminate\Support\Str::ulid(),
        'business_id' => 'test-biz',
        'food_name' => 'Incomplete Wrap',
        'ingredients_declaration_html' => '',
        'is_draft_not_for_sale' => true,
        'status' => 'draft',
        'version_number' => 1,
    ]);

    expect(fn () => $service->approveLabel($label))->toThrow(ValidationException::class);
});

it('renders the nutrition and labelling dashboard for an authenticated user', function () {
    Business::query()->create([
        'code' => 'SNG-R045',
        'display_name' => 'Spice N Grill R045',
        'legal_name' => 'Spice N Grill R045 Ltd',
        'country_code' => 'GB',
        'currency_code' => 'GBP',
        'timezone' => 'Europe/London',
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/restaurant/food-safety/nutrition')
        ->assertStatus(200);
});
