<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;
use Modules\Business\Models\Permission;
use Modules\Business\Models\RbacAuditLog;
use Modules\Business\Models\Role;
use Modules\Business\Services\EffectivePermissionService;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    $this->withoutVite();

    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $this->admin = User::factory()->create(['email' => 'admin@restaurant.test']);
    $this->admin->forceFill(['is_admin' => true, 'status' => 'active'])->save();

    $this->staffUser = User::factory()->create(['email' => 'staff@restaurant.test']);

    $this->business = Business::query()->create([
        'code' => 'SPICE',
        'display_name' => 'Spice N Grill',
        'legal_name' => 'Spice N Grill Ltd',
        'timezone' => 'Europe/London',
        'status' => 'active',
    ]);
});

test('guests and unauthorised users cannot access roles management', function () {
    $this->get('/restaurant/roles')->assertRedirect('/login');
    $this->actingAs($this->staffUser)->get('/restaurant/roles')->assertForbidden();
    $this->actingAs($this->staffUser)->post('/restaurant/roles', ['name' => 'Hack'])->assertForbidden();
});

test('administrator can create a custom role with valid available permissions', function () {
    $perm = Permission::query()->where('name', 'admin.employees.view')->firstOrFail();

    $this->actingAs($this->admin)
        ->post('/restaurant/roles', [
            'name' => 'Shift Lead',
            'description' => 'Can view employees',
            'colour_variant' => 'blue',
            'permission_ids' => [$perm->id],
        ])
        ->assertRedirect('/restaurant/roles');

    $role = Role::query()->where('slug', 'shift-lead')->first();
    expect($role)->not->toBeNull()
        ->and($role->is_system_role)->toBeFalse()
        ->and($role->permissions()->pluck('name')->all())->toBe(['admin.employees.view']);

    expect(RbacAuditLog::query()->where('action', 'role.created')->where('role_id', $role->id)->exists())->toBeTrue();
});

test('unavailable future permissions cannot be granted to a role', function () {
    $futurePerm = Permission::query()->where('is_available', false)->firstOrFail();

    $this->actingAs($this->admin)
        ->post('/restaurant/roles', [
            'name' => 'Future Role',
            'permission_ids' => [$futurePerm->id],
        ])
        ->assertSessionHasErrors('permission_ids');
});

test('system administrator role cannot be deactivated', function () {
    $adminRole = Role::query()->where('slug', 'administrator')->firstOrFail();

    $this->actingAs($this->admin)
        ->patch("/restaurant/roles/{$adminRole->id}/status", ['status' => 'inactive'])
        ->assertSessionHasErrors('status');
});

test('assigning a role grants effective permissions and revoking invalidates cache', function () {
    $perm = Permission::query()->where('name', 'admin.employees.view')->firstOrFail();

    $role = Role::query()->create([
        'business_id' => $this->business->id,
        'name' => 'HR Viewer',
        'slug' => 'hr-viewer',
        'is_system_role' => false,
        'status' => 'active',
        'version' => 1,
    ]);
    $role->permissions()->sync([$perm->id]);

    $employee = Employee::query()->create([
        'business_id' => $this->business->id,
        'user_id' => $this->staffUser->id,
        'employee_code' => 'EMP-020',
        'first_name' => 'Staff',
        'last_name' => 'User',
        'job_title' => 'Cashier',
        'employment_type' => 'full_time',
        'employment_status' => 'active',
    ]);

    $this->actingAs($this->staffUser)->get('/restaurant/employees')->assertForbidden();

    $this->actingAs($this->admin)
        ->patch("/restaurant/employees/{$employee->id}/roles", ['role_ids' => [$role->id]])
        ->assertRedirect();

    $this->actingAs($this->staffUser)->get('/restaurant/employees')->assertOk();

    // Revoke role
    $this->actingAs($this->admin)
        ->patch("/restaurant/employees/{$employee->id}/roles", ['role_ids' => []])
        ->assertRedirect();

    expect(app(EffectivePermissionService::class)->hasPermission($this->staffUser, 'admin.employees.view'))->toBeFalse();
    $this->actingAs($this->staffUser)->get('/restaurant/employees')->assertForbidden();
});

test('role cloning copies eligible permissions into a new custom role', function () {
    $source = Role::query()->where('slug', 'administrator')->firstOrFail();

    $this->actingAs($this->admin)
        ->post("/restaurant/roles/{$source->id}/clone", ['name' => 'Deputy Admin'])
        ->assertRedirect('/restaurant/roles');

    $cloned = Role::query()->where('slug', 'deputy-admin')->first();
    expect($cloned)->not->toBeNull()
        ->and($cloned->is_system_role)->toBeFalse()
        ->and($cloned->permissions()->count())->toBeGreaterThan(0);
});
