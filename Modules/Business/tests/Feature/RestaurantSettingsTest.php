<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Services\EffectiveSettingsService;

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

    $this->branchA = Branch::query()->create([
        'business_id' => $this->business->id,
        'code' => 'SOT',
        'name' => 'Southampton',
        'timezone' => 'Europe/London',
        'status' => 'active',
        'is_main_branch' => true,
    ]);

    $this->counterA1 = BillingCounter::query()->create([
        'business_id' => $this->business->id,
        'branch_id' => $this->branchA->id,
        'code' => 'CTR-001',
        'name' => 'Front Counter',
        'counter_type' => 'main_billing',
        'status' => 'active',
        'version' => 1,
    ]);
});

test('guests and unauthorised users cannot access restaurant settings', function () {
    $this->get('/restaurant/settings')->assertRedirect('/login');
    $this->actingAs($this->staffUser)->get('/restaurant/settings')->assertForbidden();
    $this->actingAs($this->staffUser)->patch('/restaurant/settings', [])->assertForbidden();
});

test('unknown setting keys and planned settings are rejected', function () {
    $this->actingAs($this->admin)
        ->patch('/restaurant/settings', [
            'scope_type' => 'business',
            'scope_id' => $this->business->id,
            'setting_key' => 'restaurant.unknown.key',
            'value' => true,
        ])
        ->assertSessionHasErrors('setting_key');

    $this->actingAs($this->admin)
        ->patch('/restaurant/settings', [
            'scope_type' => 'business',
            'scope_id' => $this->business->id,
            'setting_key' => 'restaurant.kitchen.show_waiting_time',
            'value' => false,
        ])
        ->assertSessionHasErrors('setting_key');
});

test('false boolean override is preserved and restrictive parent policy cannot be bypassed', function () {
    $service = app(EffectiveSettingsService::class);

    // Disable takeaway at Branch A
    $this->actingAs($this->admin)
        ->patch('/restaurant/settings', [
            'scope_type' => 'branch',
            'scope_id' => $this->branchA->id,
            'setting_key' => 'restaurant.service_channels.takeaway_enabled',
            'value' => false,
        ])
        ->assertRedirect();

    $branchResolved = $service->resolveAll($this->business, 'branch', $this->branchA->id);
    expect($branchResolved['restaurant.service_channels.takeaway_enabled']['value'])->toBeFalse()
        ->and($branchResolved['restaurant.service_channels.takeaway_enabled']['is_override'])->toBeTrue();

    // Counter A1 cannot re-enable takeaway when disabled at Branch A
    $this->actingAs($this->admin)
        ->patch('/restaurant/settings', [
            'scope_type' => 'counter',
            'scope_id' => $this->counterA1->id,
            'setting_key' => 'restaurant.service_channels.takeaway_enabled',
            'value' => true,
        ])
        ->assertSessionHasErrors('value');

    // Resetting Branch A override restores inherited true
    $this->actingAs($this->admin)
        ->post('/restaurant/settings/reset', [
            'scope_type' => 'branch',
            'scope_id' => $this->branchA->id,
            'setting_key' => 'restaurant.service_channels.takeaway_enabled',
        ])
        ->assertRedirect();

    $afterReset = $service->resolveAll($this->business, 'branch', $this->branchA->id);
    expect($afterReset['restaurant.service_channels.takeaway_enabled']['value'])->toBeTrue()
        ->and($afterReset['restaurant.service_channels.takeaway_enabled']['is_override'])->toBeFalse();
});
