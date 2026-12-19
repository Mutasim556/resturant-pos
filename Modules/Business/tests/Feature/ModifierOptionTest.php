<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCategory;
use Modules\Business\Models\RestaurantModifierGroup;
use Modules\Business\Models\RestaurantModifierOption;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;
use Modules\Business\Services\ModifierOptionService;
use Modules\Business\Services\ModifierSelectionValidator;

uses(Tests\TestCase::class, RefreshDatabase::class);

function setupModifierOptionContext(): array
{
    $user = User::factory()->create();
    $business = Business::query()->create([
        'id' => (string) Str::ulid(),
        'code' => 'BIZ-' . Str::random(4),
        'display_name' => 'R036 Test Kitchen',
        'legal_name' => 'R036 Test Kitchen Ltd',
        'name' => 'R036 Test Kitchen',
        'slug' => 'r036-test-' . Str::random(5),
        'country_code' => 'GB',
        'currency_code' => 'GBP',
        'timezone' => 'Europe/London',
        'status' => 'active',
    ]);

    $category = RestaurantCategory::query()->create([
        'id' => (string) Str::ulid(),
        'business_id' => $business->id,
        'name' => 'Wings',
        'slug' => 'wings-' . Str::random(4),
        'code' => 'WNG-' . Str::random(4),
        'status' => RestaurantCategory::STATUS_ACTIVE,
    ]);

    $product = RestaurantProduct::query()->create([
        'id' => (string) Str::ulid(),
        'business_id' => $business->id,
        'category_id' => $category->id,
        'name' => 'Grilled Wings',
        'slug' => 'grilled-wings-' . Str::random(4),
        'sku' => 'WNG-' . Str::random(4),
        'product_type' => 'food',
        'pricing_mode' => 'variable',
        'base_price_pence' => 949,
        'status' => RestaurantProduct::STATUS_ACTIVE,
        'version' => 1,
    ]);

    $variant = RestaurantProductVariant::query()->create([
        'id' => (string) Str::ulid(),
        'business_id' => $business->id,
        'product_id' => $product->id,
        'name' => '10 Pieces',
        'sku' => 'WNG-10-' . Str::random(4),
        'price_pence' => 949,
        'is_available' => true,
        'status' => 'active',
    ]);

    return [$user, $business, $product, $variant];
}

it('validates repeatable quantities, required groups, overrides, and mutual exclusions on the server', function (): void {
    [$user, $business, $product, $variant] = setupModifierOptionContext();
    $optionService = app(ModifierOptionService::class);
    $validator = app(ModifierSelectionValidator::class);

    $heatGroup = RestaurantModifierGroup::query()->create([
        'id' => (string) Str::ulid(),
        'business_id' => $business->id,
        'name' => 'Choose Heat Level',
        'code' => 'HEAT-' . Str::random(4),
        'min_selections' => 1,
        'max_selections' => 1,
        'is_repeatable' => false,
        'status' => RestaurantModifierGroup::STATUS_ACTIVE,
    ]);

    $toppingsGroup = RestaurantModifierGroup::query()->create([
        'id' => (string) Str::ulid(),
        'business_id' => $business->id,
        'name' => 'Extra Toppings',
        'code' => 'TOP-' . Str::random(4),
        'min_selections' => 0,
        'max_selections' => 5,
        'is_repeatable' => true,
        'status' => RestaurantModifierGroup::STATUS_ACTIVE,
    ]);

    $product->modifierGroups()->sync([
        $heatGroup->id => ['business_id' => $business->id, 'sort_order' => 0],
        $toppingsGroup->id => ['business_id' => $business->id, 'sort_order' => 1],
    ]);

    $medium = $optionService->create($business, $user, [
        'modifier_group_id' => $heatGroup->id,
        'name' => 'Medium Heat',
        'classification' => 'heat_level',
        'price_pence' => 0,
        'max_quantity' => 1,
        'is_default' => true,
        'default_quantity' => 1,
    ]);

    $extraCheese = $optionService->create($business, $user, [
        'modifier_group_id' => $toppingsGroup->id,
        'name' => 'Extra Cheese',
        'classification' => 'extra',
        'price_pence' => 150,
        'max_quantity' => 3,
        'overrides' => [
            [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'price_pence_override' => 100, // £1.00 variant override
            ],
        ],
    ]);

    $noCheese = $optionService->create($business, $user, [
        'modifier_group_id' => $toppingsGroup->id,
        'name' => 'No Cheese',
        'classification' => 'removal',
        'price_pence' => 0,
        'max_quantity' => 1,
        'excluded_option_ids' => [$extraCheese->id],
    ]);

    // 1. Missing required group fails
    $missingRequired = $validator->validate($business, $product, $variant, []);
    expect($missingRequired['valid'])->toBeFalse();

    // 2. Valid selection with variant override: 949 + (2 * 100) = 1149
    $valid = $validator->validate($business, $product, $variant, [
        ['option_id' => $medium->id, 'quantity' => 1],
        ['option_id' => $extraCheese->id, 'quantity' => 2],
    ]);
    expect($valid['valid'])->toBeTrue();
    expect($valid['additional_pence'])->toBe(200);
    expect($valid['total_pence'])->toBe(1149);

    // 3. Exceeding individual max_quantity fails
    $exceedQty = $validator->validate($business, $product, $variant, [
        ['option_id' => $medium->id, 'quantity' => 1],
        ['option_id' => $extraCheese->id, 'quantity' => 4],
    ]);
    expect($exceedQty['valid'])->toBeFalse();

    // 4. Mutual exclusion fails
    $excluded = $validator->validate($business, $product, $variant, [
        ['option_id' => $medium->id, 'quantity' => 1],
        ['option_id' => $extraCheese->id, 'quantity' => 1],
        ['option_id' => $noCheese->id, 'quantity' => 1],
    ]);
    expect($excluded['valid'])->toBeFalse();

    // 5. Archiving the only option on a required group is blocked
    expect(fn () => $optionService->archive($medium, $user))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});
