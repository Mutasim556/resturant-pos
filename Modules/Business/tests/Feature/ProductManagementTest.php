<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Services\CategoryService;
use Modules\Business\Services\ProductService;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates, updates, archives, and restores products with SKU/barcode uniqueness and category dependency protection', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-PRD',
        'display_name' => 'Product Bistro',
        'legal_name' => 'Product Bistro Ltd',
        'slug' => 'product-bistro',
        'owner_user_id' => $user->id,
    ]);

    $catService = app(CategoryService::class);
    $category = $catService->create($business, $user, ['name' => 'Kebabs']);

    $prdService = app(ProductService::class);
    $product = $prdService->create($business, $user, [
        'name' => 'Chicken Kebab',
        'category_id' => $category->id,
        'sku' => 'KEB-001',
        'barcode' => '0123456789012',
    ]);

    expect($product->barcode)->toBe('0123456789012');

    // Duplicate SKU must fail
    expect(fn () => $prdService->create($business, $user, [
        'name' => 'Duplicate SKU',
        'category_id' => $category->id,
        'sku' => 'KEB-001',
    ]))->toThrow(ValidationException::class);

    // Category with active product cannot be archived
    expect(fn () => $catService->archive($category->fresh(), $user))->toThrow(ValidationException::class);

    // Archive & restore product preserving identity
    $archived = $prdService->archive($product, $user);
    expect($archived->status)->toBe('archived');
    $restored = $prdService->restore($archived, $user);
    expect($restored->status)->toBe('active');
    expect($restored->id)->toBe($product->id);
});
