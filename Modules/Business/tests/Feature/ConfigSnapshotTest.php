<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\ConfigSnapshot;
use Modules\Business\Services\ConfigSnapshotService;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('publishes and atomically activates configuration snapshots without mixed versions', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-SNAP',
        'display_name' => 'Snapshot Bistro',
        'legal_name' => 'Snapshot Bistro Ltd',
        'slug' => 'snapshot-bistro',
        'owner_user_id' => $user->id,
    ]);
    $branch = Branch::query()->create([
        'business_id' => $business->id,
        'code' => 'BR-SNAP',
        'name' => 'Main Branch',
        'status' => 'active',
    ]);

    $service = app(ConfigSnapshotService::class);
    $v1 = $service->publish($business, $branch, ['vat_rate' => 20, 'menu_items' => 12], $user);
    $v2 = $service->publish($business, $branch, ['vat_rate' => 20, 'menu_items' => 15], $user);

    $active1 = $service->activateForBranch($v1, $branch);
    expect($active1->active_version)->toBe(1);

    $active2 = $service->activateForBranch($v2, $branch);
    expect($active2->active_version)->toBe(2);
    expect($v1->fresh()->status)->toBe(ConfigSnapshot::STATUS_SUPERSEDED);
    expect($v2->fresh()->status)->toBe(ConfigSnapshot::STATUS_ACTIVE);

    // Stale snapshot v1 cannot be activated over v2
    expect(fn () => $service->activateForBranch($v1->fresh(), $branch))->toThrow(ValidationException::class);
});

it('rejects revoked configuration snapshots', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-REV',
        'display_name' => 'Revoke Bistro',
        'legal_name' => 'Revoke Bistro Ltd',
        'slug' => 'revoke-bistro',
        'owner_user_id' => $user->id,
    ]);
    $branch = Branch::query()->create([
        'business_id' => $business->id,
        'code' => 'BR-REV',
        'name' => 'Main Branch',
        'status' => 'active',
    ]);

    $service = app(ConfigSnapshotService::class);
    $snap = $service->publish($business, $branch, ['vat_rate' => 20], $user);
    $service->revoke($snap);

    expect(fn () => $service->activateForBranch($snap->fresh(), $branch))->toThrow(ValidationException::class);
});
