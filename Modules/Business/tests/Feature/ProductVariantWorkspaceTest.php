<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;
use Modules\Business\Services\CategoryService;
use Modules\Business\Services\ProductService;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates a variable product with multiple variants atomically and rolls back on duplicate variant SKU', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-VAR',
        'display_name' => 'Variant Bistro',
        'legal_name' => 'Variant Bistro Ltd',
        'slug' => 'variant-bistro',
        'owner_user_id' => $user->id,
    ]);
    $category = app(CategoryService::class)->create($business, $user, ['name' => 'Chicken & Wings']);

    $prdService = app(ProductService::class);
    $wings = $prdService->create($business, $user, [
        'name' => 'Grilled Wings',
        'category_id' => $category->id,
        'sku' => 'WNG-001',
        'pricing_mode' => 'variable',
        'variants' => [
            ['name' => '5 Pieces', 'sku' => 'WNG-005', 'price_pence' => 599],
            ['name' => '10 Pieces', 'sku' => 'WNG-010', 'price_pence' => 949],
            ['name' => '20 Pieces', 'sku' => 'WNG-020', 'price_pence' => 1799],
        ],
    ]);

    expect($wings->variants)->toHaveCount(3);
    expect($wings->variants[0]->price_pence)->toBe(599);

    // Duplicate variant SKU must roll back the entire parent + variant creation
    expect(fn () => $prdService->create($business, $user, [
        'name' => 'Failed Wings',
        'category_id' => $category->id,
        'sku' => 'WNG-999',
        'pricing_mode' => 'variable',
        'variants' => [
            ['name' => '5 Pieces', 'sku' => 'WNG-NEW-1', 'price_pence' => 599],
            ['name' => 'Duplicate', 'sku' => 'WNG-005', 'price_pence' => 949],
        ],
    ]))->toThrow(ValidationException::class);

    expect(RestaurantProduct::query()->where('sku', 'WNG-999')->exists())->toBeFalse();
    expect(RestaurantProductVariant::query()->where('sku', 'WNG-NEW-1')->exists())->toBeFalse();
});
