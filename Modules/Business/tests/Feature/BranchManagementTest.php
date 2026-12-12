<?php

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Services\BranchScheduleService;

uses(Tests\TestCase::class, RefreshDatabase::class);

function branchAdmin(): User
{
    return User::factory()->create(['email' => 'admin@restaurant.local']);
}

test('guests and non-admins cannot access branches', function () {
    $this->get('/restaurant/branches')->assertRedirect('/login');

    $user = User::factory()->create(['email' => 'staff@restaurant.local']);
    $this->actingAs($user)->get('/restaurant/branches')->assertForbidden();
    $this->actingAs($user)->post('/restaurant/branches', ['name' => 'Test'])->assertForbidden();
});

test('admin can create branch, enforce unique code, and reassign main branch', function () {
    $admin = branchAdmin();

    $this->actingAs($admin)->post('/restaurant/branches', [
        'name' => 'Southampton Central',
        'code' => 'sot-001',
        'postcode' => 'so14 0jd',
        'country' => 'United Kingdom',
        'timezone' => 'Europe/London',
        'status' => 'active',
    ])->assertRedirect();

    $first = Branch::query()->where('code', 'SOT-001')->firstOrFail();
    expect($first->is_main_branch)->toBeTrue()
        ->and($first->postcode)->toBe('SO14 0JD');

    // Duplicate code rejected
    $this->actingAs($admin)->post('/restaurant/branches', [
        'name' => 'Duplicate',
        'code' => 'SOT-001',
        'country' => 'United Kingdom',
        'timezone' => 'Europe/London',
        'status' => 'active',
    ])->assertSessionHasErrors('code');

    // Second branch + set-main
    $this->actingAs($admin)->post('/restaurant/branches', [
        'name' => 'Portsmouth',
        'code' => 'POR-002',
        'country' => 'United Kingdom',
        'timezone' => 'Europe/London',
        'status' => 'active',
    ])->assertRedirect();

    $second = Branch::query()->where('code', 'POR-002')->firstOrFail();
    $this->actingAs($admin)->post("/restaurant/branches/{$second->id}/set-main")->assertRedirect();

    expect($first->fresh()->is_main_branch)->toBeFalse()
        ->and($second->fresh()->is_main_branch)->toBeTrue();
});

test('branch schedule service evaluates weekly, overnight, and special hours in Europe/London', function () {
    $admin = branchAdmin();
    $this->actingAs($admin)->post('/restaurant/branches', [
        'name' => 'Schedule Branch',
        'code' => 'SCH-001',
        'country' => 'United Kingdom',
        'timezone' => 'Europe/London',
        'status' => 'active',
    ])->assertRedirect();

    $branch = Branch::query()->where('code', 'SCH-001')->firstOrFail();
    $branch->operatingHours()->create([
        'day_of_week' => 5, // Friday
        'is_closed' => false,
        'is_24_hours' => false,
        'open_time' => '17:00',
        'close_time' => '02:00',
        'crosses_midnight' => true,
        'session_index' => 0,
    ]);
    $branch->load(['operatingHours', 'specialHours']);

    $service = app(BranchScheduleService::class);
    // Saturday 01:00 Europe/London (within Friday's overnight 17:00 -> 02:00)
    $sat1am = CarbonImmutable::parse('2026-12-12 01:00:00', 'Europe/London');
    expect($service->evaluateStatus($branch, $sat1am))->toBe('OPEN');

    // Special closure overrides
    $branch->specialHours()->create([
        'date' => '2026-12-12',
        'description' => 'Maintenance',
        'is_closed' => true,
        'is_active' => true,
    ]);
    $branch->refresh()->load(['operatingHours', 'specialHours']);
    expect($service->evaluateStatus($branch, $sat1am))->toBe('CLOSED');
});

test('branch can be archived, restored, and switched in context', function () {
    $admin = branchAdmin();
    $this->actingAs($admin)->post('/restaurant/branches', [
        'name' => 'Context Branch',
        'code' => 'CTX-001',
        'country' => 'United Kingdom',
        'timezone' => 'Europe/London',
        'status' => 'active',
    ])->assertRedirect();

    $branch = Branch::query()->where('code', 'CTX-001')->firstOrFail();

    $this->actingAs($admin)->post('/restaurant/context/branch', ['branch_id' => $branch->id])
        ->assertSessionHas('active_branch_id', $branch->id);

    $this->actingAs($admin)->post("/restaurant/branches/{$branch->id}/archive")->assertRedirect();
    expect($branch->fresh()->status)->toBe('archived');

    $this->actingAs($admin)->post("/restaurant/branches/{$branch->id}/restore")->assertRedirect();
    expect($branch->fresh()->status)->toBe('inactive');
});
