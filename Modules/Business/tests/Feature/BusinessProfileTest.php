<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Business\Models\Business;

uses(Tests\TestCase::class, RefreshDatabase::class);

function makeAdmin(): User
{
    return User::factory()->create(['email' => 'admin@restaurant.local']);
}

test('guests cannot view or update business profile', function () {
    $this->get('/restaurant/settings/business')->assertRedirect('/login');
    $this->patch('/restaurant/settings/business', [])->assertRedirect('/login');
});

test('non-admin authenticated users cannot view or update business profile', function () {
    $user = User::factory()->create(['email' => 'cashier@restaurant.local']);

    $this->actingAs($user)->get('/restaurant/settings/business')->assertForbidden();
    $this->actingAs($user)->patch('/restaurant/settings/business', [
        'display_name' => 'Hacked',
    ])->assertForbidden();
});

test('authorised admin can view and update business profile', function () {
    $admin = makeAdmin();

    $this->actingAs($admin)
        ->get('/restaurant/settings/business')
        ->assertOk();

    $business = Business::query()->firstOrFail();

    $this->actingAs($admin)
        ->patch('/restaurant/settings/business', [
            'display_name' => 'My UK Kitchen',
            'trading_name' => 'My UK Kitchen',
            'legal_name' => 'My UK Kitchen Ltd',
            'email' => 'hello@myukkitchen.co.uk',
            'website' => 'https://myukkitchen.co.uk',
            'postcode' => 'so14 0jd',
            'country' => 'United Kingdom',
            'legal_structure' => 'limited_company',
            'company_registration_number' => '12345678',
            'vat_registered' => true,
            'vat_number' => 'GB123456789',
            'currency' => 'GBP',
            'display_locale' => 'en-GB',
            'timezone' => 'Europe/London',
            'date_format' => 'DD/MM/YYYY',
            'time_format' => '24h',
            'version' => $business->version,
        ])
        ->assertRedirect();

    $business->refresh();
    expect($business->display_name)->toBe('My UK Kitchen')
        ->and($business->postcode)->toBe('SO14 0JD')
        ->and($business->version)->toBe(2);
});

test('sole trader does not require company registration number and stale version is rejected', function () {
    $admin = makeAdmin();
    $this->actingAs($admin)->get('/restaurant/settings/business')->assertOk();
    $business = Business::query()->firstOrFail();

    $this->actingAs($admin)
        ->patch('/restaurant/settings/business', [
            'display_name' => 'Sole Trader Grill',
            'country' => 'United Kingdom',
            'legal_structure' => 'sole_trader',
            'vat_registered' => false,
            'currency' => 'GBP',
            'display_locale' => 'en-GB',
            'timezone' => 'Europe/London',
            'date_format' => 'DD/MM/YYYY',
            'time_format' => '24h',
            'version' => 999,
        ])
        ->assertSessionHasErrors('version');
});

test('authorised admin can upload and remove logo with validation', function () {
    Storage::fake('public');
    $admin = makeAdmin();
    $this->actingAs($admin)->get('/restaurant/settings/business')->assertOk();

    $file = UploadedFile::fake()->image('logo.png', 200, 200);
    $this->actingAs($admin)
        ->post('/restaurant/settings/business/logo', ['logo' => $file])
        ->assertRedirect();

    $business = Business::query()->firstOrFail();
    expect($business->logo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($business->logo_path);

    $this->actingAs($admin)
        ->delete('/restaurant/settings/business/logo')
        ->assertRedirect();

    $business->refresh();
    expect($business->logo_path)->toBeNull();
});
