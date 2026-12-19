<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Services\CategoryService;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates hierarchical categories, reorders siblings, and prevents cycles', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-CAT',
        'display_name' => 'Category Bistro',
        'legal_name' => 'Category Bistro Ltd',
        'slug' => 'category-bistro',
        'owner_user_id' => $user->id,
    ]);

    $service = app(CategoryService::class);
    $kebabs = $service->create($business, $user, ['name' => 'Kebabs', 'colour_theme' => 'sage']);
    $grilled = $service->create($business, $user, ['name' => 'Grilled Kebabs', 'parent_id' => $kebabs->id]);
    $signature = $service->create($business, $user, ['name' => 'Signature Kebabs', 'parent_id' => $kebabs->id]);

    expect($grilled->parent_id)->toBe($kebabs->id);
    expect($signature->sort_order)->toBe(2);

    // Cycle prevention: moving Kebabs under its descendant Grilled Kebabs must fail
    expect(fn () => $service->update($kebabs, $user, [
        'parent_id' => $grilled->id,
        'version' => $kebabs->version,
    ]))->toThrow(ValidationException::class);

    // Reorder siblings
    $service->reorder($business, $kebabs->id, [$signature->id, $grilled->id]);
    expect($signature->fresh()->sort_order)->toBe(1);
    expect($grilled->fresh()->sort_order)->toBe(2);

    // Dependency protection: cannot archive parent with active children
    expect(fn () => $service->archive($kebabs->fresh(), $user))->toThrow(ValidationException::class);

    // Archive leaf child and restore it preserving identity
    $archived = $service->archive($grilled->fresh(), $user);
    expect($archived->status)->toBe('archived');
    $restored = $service->restore($archived, $user);
    expect($restored->status)->toBe('active');
    expect($restored->id)->toBe($grilled->id);
});
