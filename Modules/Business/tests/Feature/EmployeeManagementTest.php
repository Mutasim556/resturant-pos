<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    $this->withoutVite();
    Storage::fake('local');

    $this->admin = User::factory()->create(['email' => 'admin@restaurant.test']);
    $this->admin->forceFill(['is_admin' => true, 'status' => 'active'])->save();

    $this->employeeUser = User::factory()->create(['email' => 'staff@restaurant.test']);

    $this->business = Business::query()->create([
        'code' => 'SPICE',
        'display_name' => 'Spice N Grill',
        'legal_name' => 'Spice N Grill Ltd',
        'timezone' => 'Europe/London',
        'status' => 'active',
    ]);

    $this->branch = Branch::query()->create([
        'business_id' => $this->business->id,
        'code' => 'MAIN',
        'name' => 'Southampton Main',
        'timezone' => 'Europe/London',
        'status' => 'active',
        'is_main_branch' => true,
    ]);
});

test('guests and non-admin users cannot access employee management', function () {
    $this->get('/restaurant/employees')->assertRedirect('/login');
    $this->actingAs($this->employeeUser)->get('/restaurant/employees')->assertForbidden();
    $this->actingAs($this->employeeUser)->post('/restaurant/employees', [])->assertForbidden();
});

test('authorised admin can create an employee without login and with auto-generated code', function () {
    $this->actingAs($this->admin)
        ->post('/restaurant/employees', [
            'first_name' => 'Ayesha',
            'last_name' => 'Khan',
            'work_email' => 'ayesha@restaurant.test',
            'telephone' => '07700900111',
            'job_title' => 'Cashier',
            'employment_type' => 'full_time',
            'employment_status' => 'active',
            'primary_branch_id' => $this->branch->id,
            'create_login' => false,
        ])
        ->assertRedirect('/restaurant/employees');

    $employee = Employee::query()->first();
    expect($employee)->not->toBeNull()
        ->and($employee->employee_code)->toBe('EMP-001')
        ->and($employee->business_id)->toBe($this->business->id)
        ->and($employee->user_id)->toBeNull()
        ->and($employee->primary_branch_id)->toBe($this->branch->id);
});

test('authorised admin can create an employee with a hashed login account', function () {
    $this->actingAs($this->admin)
        ->post('/restaurant/employees', [
            'employee_code' => 'EMP-010',
            'first_name' => 'Tariq',
            'last_name' => 'Mahmud',
            'job_title' => 'Restaurant Manager',
            'employment_type' => 'full_time',
            'employment_status' => 'active',
            'create_login' => true,
            'login_email' => 'tariq@restaurant.test',
            'login_password' => 'SecurePass123',
            'login_enabled' => true,
        ])
        ->assertRedirect('/restaurant/employees');

    $employee = Employee::query()->where('employee_code', 'EMP-010')->firstOrFail();
    $user = $employee->user;

    expect($user)->not->toBeNull()
        ->and($user->is_admin)->toBeFalse()
        ->and($user->status)->toBe('active')
        ->and(Hash::check('SecurePass123', $user->password))->toBeTrue();
});

test('duplicate employee code within the same business is rejected', function () {
    Employee::query()->create([
        'business_id' => $this->business->id,
        'employee_code' => 'EMP-001',
        'first_name' => 'First',
        'last_name' => 'Staff',
        'job_title' => 'Chef',
        'employment_type' => 'full_time',
        'employment_status' => 'active',
    ]);

    $this->actingAs($this->admin)
        ->post('/restaurant/employees', [
            'employee_code' => 'EMP-001',
            'first_name' => 'Second',
            'last_name' => 'Staff',
            'job_title' => 'Chef',
            'employment_type' => 'full_time',
            'employment_status' => 'active',
        ])
        ->assertSessionHasErrors('employee_code');
});

test('employee update enforces optimistic locking version check', function () {
    $employee = Employee::query()->create([
        'business_id' => $this->business->id,
        'employee_code' => 'EMP-002',
        'first_name' => 'Bilal',
        'last_name' => 'Ahmed',
        'job_title' => 'Cashier',
        'employment_type' => 'part_time',
        'employment_status' => 'active',
        'version' => 2,
    ]);

    $this->actingAs($this->admin)
        ->patch("/restaurant/employees/{$employee->id}", [
            'version' => 1,
            'employee_code' => 'EMP-002',
            'first_name' => 'Bilal',
            'last_name' => 'Updated',
            'job_title' => 'Cashier',
            'employment_type' => 'part_time',
            'employment_status' => 'active',
        ])
        ->assertSessionHasErrors('version');
});

test('employee photo upload and private retrieval work and reject non-admins', function () {
    $employee = Employee::query()->create([
        'business_id' => $this->business->id,
        'employee_code' => 'EMP-003',
        'first_name' => 'Nadia',
        'last_name' => 'Begum',
        'job_title' => 'Supervisor',
        'employment_type' => 'full_time',
        'employment_status' => 'active',
    ]);

    $file = UploadedFile::fake()->image('avatar.png', 200, 200);

    $this->actingAs($this->admin)
        ->post("/restaurant/employees/{$employee->id}/photo", ['photo' => $file])
        ->assertRedirect();

    $employee->refresh();
    expect($employee->profile_photo_path)->not->toBeNull();
    Storage::disk('local')->assertExists($employee->profile_photo_path);

    $this->actingAs($this->employeeUser)
        ->get("/restaurant/employees/{$employee->id}/photo")
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->get("/restaurant/employees/{$employee->id}/photo")
        ->assertOk();
});

test('archiving an employee disables linked login and preserves record', function () {
    $linkedUser = User::factory()->create(['email' => 'cashier@restaurant.test']);
    $employee = Employee::query()->create([
        'business_id' => $this->business->id,
        'user_id' => $linkedUser->id,
        'employee_code' => 'EMP-004',
        'first_name' => 'Sam',
        'last_name' => 'Taylor',
        'job_title' => 'Cashier',
        'employment_type' => 'casual',
        'employment_status' => 'active',
    ]);

    $this->actingAs($this->admin)
        ->post("/restaurant/employees/{$employee->id}/archive")
        ->assertRedirect();

    $employee->refresh();
    $linkedUser->refresh();

    expect($employee->employment_status)->toBe('archived')
        ->and($employee->archived_at)->not->toBeNull()
        ->and($linkedUser->status)->toBe('disabled');
});

test('final active administrator cannot be archived or disabled via employee management', function () {
    $adminEmployee = Employee::query()->create([
        'business_id' => $this->business->id,
        'user_id' => $this->admin->id,
        'employee_code' => 'EMP-000',
        'first_name' => 'Restaurant',
        'last_name' => 'Admin',
        'job_title' => 'Restaurant Manager',
        'employment_type' => 'full_time',
        'employment_status' => 'active',
    ]);

    $this->actingAs($this->admin)
        ->post("/restaurant/employees/{$adminEmployee->id}/archive")
        ->assertSessionHasErrors('employee');

    $this->actingAs($this->admin)
        ->patch("/restaurant/employees/{$adminEmployee->id}/account/status", ['status' => 'disabled'])
        ->assertSessionHasErrors('status');
});
