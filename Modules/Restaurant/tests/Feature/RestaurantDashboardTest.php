<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(Tests\TestCase::class, RefreshDatabase::class);

test('guests are redirected from restaurant dashboard', function () {
    $this->get('/restaurant')->assertRedirect('/login');
});

test('authenticated verified users can access restaurant dashboard', function () {
    config()->set('inertia.testing.ensure_pages_exist', false);
    expect(file_exists(base_path('Modules/Restaurant/resources/js/pages/Dashboard/Index.tsx')))->toBeTrue();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/restaurant')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Restaurant::Dashboard/Index')
            ->where('module.identifier', 'restaurant')
            ->where('module.currency', 'GBP')
            ->where('module.displayLocale', 'en-GB')
            ->where('module.scheduleTimezone', 'Europe/London')
            ->where('module.storageTimezone', 'UTC')
            ->where('status', 'initial_setup')
        );
});
