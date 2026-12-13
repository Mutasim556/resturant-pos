<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;
use Modules\Business\Models\EmployeeBranchAssignment;
use Modules\Business\Services\EffectiveBranchAccessService;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    $this->withoutVite();

    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $this->admin = User::factory()->create(['email' => 'admin@restaurant.test']);
    $this->admin->forceFill(['is_admin' => true, 'status' => 'active'])->save();

    $this->staffUser = User::factory()->create(['email' => 'cashier@restaurant.test']);

    $this->business = Business::query()->create([
        'code' => 'SPICE',
        'display_name' => 'Spice N Grill',
        'legal_name' => 'Spice N Grill Ltd',
        'timezone' => 'Europe/London',
        'status' => 'active',
    ]);

    $this->branchA = Branch::query()->create([
        'business_id' => $this->business->id,
        'code' => 'SOT',
        'name' => 'Southampton',
        'timezone' => 'Europe/London',
        'status' => 'active',
        'is_main_branch' => true,
    ]);

    $this->branchB = Branch::query()->create([
        'business_id' => $this->business->id,
        'code' => 'POR',
        'name' => 'Portsmouth',
        'timezone' => 'Europe/London',
        'status' => 'active',
        'is_main_branch' => false,
    ]);

    $this->employee = Employee::query()->create([
        'business_id' => $this->business->id,
        'user_id' => $this->staffUser->id,
        'employee_code' => 'EMP-001',
        'first_name' => 'James',
        'last_name' => 'Wilson',
        'job_title' => 'Cashier',
        'employment_type' => 'full_time',
        'employment_status' => 'active',
    ]);
});

test('guests and unauthorised users cannot access branch assignments', function () {
    $this->get('/restaurant/branch-assignments')->assertRedirect('/login');
    $this->actingAs($this->staffUser)->get('/restaurant/branch-assignments')->assertForbidden();
    $this->actingAs($this->staffUser)->post('/restaurant/branch-assignments', [])->assertForbidden();
});

test('authorised admin can assign single and multiple branches and designate primary branch', function () {
    $this->actingAs($this->admin)
        ->post('/restaurant/branch-assignments', [
            'employee_id' => $this->employee->id,
            'branch_ids' => [$this->branchA->id, $this->branchB->id],
            'primary_branch_id' => $this->branchA->id,
            'assignment_type' => 'permanent',
        ])
        ->assertRedirect();

    $access = app(EffectiveBranchAccessService::class);
    expect($access->canAccessBranch($this->staffUser, $this->branchA))->toBeTrue()
        ->and($access->canAccessBranch($this->staffUser, $this->branchB))->toBeTrue()
        ->and($this->employee->fresh()->primary_branch_id)->toBe($this->branchA->id);
});

test('primary branch transfer updates primary and can revoke previous branch access', function () {
    $this->actingAs($this->admin)->post('/restaurant/branch-assignments', [
        'employee_id' => $this->employee->id,
        'branch_ids' => [$this->branchA->id],
        'primary_branch_id' => $this->branchA->id,
        'assignment_type' => 'permanent',
    ]);

    $this->actingAs($this->admin)
        ->post("/restaurant/branch-assignments/employees/{$this->employee->id}/transfer", [
            'branch_id' => $this->branchB->id,
            'keep_previous_access' => false,
            'reason' => 'Relocation',
        ])
        ->assertRedirect();

    $access = app(EffectiveBranchAccessService::class);
    expect($this->employee->fresh()->primary_branch_id)->toBe($this->branchB->id)
        ->and($access->canAccessBranch($this->staffUser, $this->branchA))->toBeFalse()
        ->and($access->canAccessBranch($this->staffUser, $this->branchB))->toBeTrue();
});

test('temporary branch assignment expires automatically when ends_at has passed', function () {
    EmployeeBranchAssignment::query()->create([
        'business_id' => $this->business->id,
        'employee_id' => $this->employee->id,
        'branch_id' => $this->branchB->id,
        'assignment_type' => 'temporary',
        'is_primary' => false,
        'status' => 'active',
        'starts_at' => now('UTC')->subHours(4),
        'ends_at' => now('UTC')->subMinute(),
    ]);

    $access = app(EffectiveBranchAccessService::class);
    expect($access->canAccessBranch($this->staffUser, $this->branchB))->toBeFalse();
});

test('revoking an assignment immediately denies branch access', function () {
    $this->actingAs($this->admin)->post('/restaurant/branch-assignments', [
        'employee_id' => $this->employee->id,
        'branch_ids' => [$this->branchA->id],
        'primary_branch_id' => $this->branchA->id,
        'assignment_type' => 'permanent',
    ]);

    $assignment = EmployeeBranchAssignment::query()->firstOrFail();

    $this->actingAs($this->admin)
        ->post("/restaurant/branch-assignments/{$assignment->id}/revoke", ['reason' => 'No longer needed'])
        ->assertRedirect();

    $access = app(EffectiveBranchAccessService::class);
    expect($access->canAccessBranch($this->staffUser, $this->branchA))->toBeFalse()
        ->and($assignment->fresh()->status)->toBe('revoked');
});
