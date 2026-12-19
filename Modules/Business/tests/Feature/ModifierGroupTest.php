<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Services\CategoryService;
use Modules\Business\Services\ModifierGroupService;
use Modules\Business\Services\ProductService;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates modifier groups, enforces selection rules, assigns products, and protects required groups from archiving', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-MOD',
        'display_name' => 'Modifier Bistro',
        'legal_name' => 'Modifier Bistro Ltd',
        'slug' => 'modifier-bistro',
        'owner_user_id' => $user->id,
    ]);
    $category = app(CategoryService::class)->create($business, $user, ['name' => 'Wings']);
    $product = app(ProductService::class)->create($business, $user, ['name' => 'Grilled Wings', 'category_id' => $category->id]);

    $service = app(ModifierGroupService::class);

    // TEST A: Choose Heat Level (Required, Single, Min 1, Max 1)
    $heat = $service->create($business, $user, [
        'name' => 'Choose Heat Level',
        'selection_type' => 'single',
        'minimum_selections' => 1,
        'maximum_selections' => 1,
        'allow_repeat' => false,
        'product_ids' => [$product->id],
    ]);
    expect($heat->products)->toHaveCount(1);

    // TEST B: Choose Sauces (Optional, Multiple, Min 0, Max 3)
    $sauces = $service->create($business, $user, [
        'name' => 'Choose Sauces',
        'selection_type' => 'multiple',
        'minimum_selections' => 0,
        'maximum_selections' => 3,
        'allow_repeat' => false,
    ]);
    expect($sauces->maximum_selections)->toBe(3);

    // TEST C: Extra Toppings (Optional, Multiple, Min 0, Max 5, Repeatable)
    $toppings = $service->create($business, $user, [
        'name' => 'Extra Toppings',
        'selection_type' => 'multiple',
        'minimum_selections' => 0,
        'maximum_selections' => 5,
        'allow_repeat' => true,
    ]);
    expect($toppings->allow_repeat)->toBeTrue();

    // Invalid rules: single-selection with max > 1 must fail
    expect(fn () => $service->create($business, $user, [
        'name' => 'Invalid Single',
        'selection_type' => 'single',
        'minimum_selections' => 1,
        'maximum_selections' => 2,
    ]))->toThrow(ValidationException::class);

    // Required assigned group cannot be archived
    expect(fn () => $service->archive($heat->fresh(), $user))->toThrow(ValidationException::class);

    // Optional unassigned group can be archived and restored
    $archived = $service->archive($toppings, $user);
    expect($archived->status)->toBe('archived');
    expect($service->restore($archived, $user)->id)->toBe($toppings->id);
});
