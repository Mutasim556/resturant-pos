<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects unauthenticated users from restaurant pos route', function () {
    $this->get('/restaurant/pos')->assertRedirect('/login');
});

it('renders the restaurant pos workspace for authenticated users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/restaurant/pos')
        ->assertOk();
});
