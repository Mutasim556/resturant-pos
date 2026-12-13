<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;

uses(RefreshDatabase::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    $this->withoutVite();
});

test('admin user seeder creates the expected administrator account', function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::query()->where('email', 'admin@restaurant.test')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->name)->toBe('Restaurant Admin')
        ->and($admin->email)->toBe('admin@restaurant.test')
        ->and($admin->is_admin)->toBeTrue()
        ->and($admin->status)->toBe('active')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and($admin->password)->not->toBe('Admin@123456')
        ->and(Hash::check('Admin@123456', $admin->password))->toBeTrue();
});

test('repeated seeding is idempotent and does not reset an existing password', function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::query()->where('email', 'admin@restaurant.test')->firstOrFail();
    $customHash = Hash::make('CustomSecurePass!99');
    $admin->forceFill(['password' => $customHash])->save();

    $this->seed(AdminUserSeeder::class);

    expect(User::query()->where('email', 'admin@restaurant.test')->count())->toBe(1);

    $admin->refresh();
    expect(Hash::check('CustomSecurePass!99', $admin->password))->toBeTrue();
});

test('seeder refuses to silently promote an existing ordinary user', function () {
    User::factory()->create([
        'name' => 'Ordinary Staff',
        'email' => 'admin@restaurant.test',
    ]);

    expect(fn () => $this->seed(AdminUserSeeder::class))
        ->toThrow(RuntimeException::class);

    $user = User::query()->where('email', 'admin@restaurant.test')->firstOrFail();
    expect($user->is_admin)->toBeFalse();
});

test('seeder preserves existing business and branch records', function () {
    $business = Business::query()->create([
        'code' => 'EXISTING',
        'display_name' => 'Existing Kitchen',
        'legal_name' => 'Existing Kitchen Ltd',
        'timezone' => 'Europe/London',
        'status' => 'active',
    ]);

    $branch = Branch::query()->create([
        'business_id' => $business->id,
        'name' => 'Main Branch',
        'code' => 'MAIN',
        'timezone' => 'Europe/London',
        'status' => 'active',
        'is_default' => true,
    ]);

    $this->seed(AdminUserSeeder::class);

    expect(Business::query()->count())->toBe(1)
        ->and(Branch::query()->count())->toBe(1)
        ->and(Business::query()->first()->display_name)->toBe('Existing Kitchen')
        ->and(Branch::query()->first()->code)->toBe('MAIN');
});

test('administrator can authenticate, access management routes, and logout', function () {
    $this->seed(AdminUserSeeder::class);

    $this->post('/login', [
        'email' => 'admin@restaurant.test',
        'password' => 'Admin@123456',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();

    $this->get('/dashboard')->assertOk();
    $this->get('/settings/profile')->assertOk();

    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

test('invalid administrator credentials are rejected', function () {
    $this->seed(AdminUserSeeder::class);

    $this->post('/login', [
        'email' => 'admin@restaurant.test',
        'password' => 'WrongPassword!',
    ]);

    $this->assertGuest();
});

test('administrator can access business profile and branches while ordinary users are forbidden', function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::query()->where('email', 'admin@restaurant.test')->firstOrFail();
    $employee = User::factory()->create();

    $this->actingAs($employee)->get('/restaurant/settings/business')->assertForbidden();
    $this->actingAs($employee)->get('/restaurant/branches')->assertForbidden();

    $this->actingAs($admin)->get('/restaurant/settings/business')->assertOk();
    $this->actingAs($admin)->get('/restaurant/branches')->assertOk();
});

test('production refuses unsafe default development credentials', function () {
    $originalEnv = app()->environment();
    app()->detectEnvironment(fn () => 'production');
    config()->set('admin.password', 'Admin@123456');

    try {
        expect(fn () => $this->seed(AdminUserSeeder::class))
            ->toThrow(RuntimeException::class);
    } finally {
        app()->detectEnvironment(fn () => $originalEnv);
    }
});
