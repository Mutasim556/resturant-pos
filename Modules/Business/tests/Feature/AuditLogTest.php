<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Business\Models\AuditEvent;
use Modules\Business\Models\Business;
use Modules\Business\Services\AuditService;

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

test('guests and unauthorised users cannot access audit logs or export', function () {
    $this->get('/restaurant/audit-logs')->assertRedirect('/login');
    $this->actingAs($this->staffUser)->get('/restaurant/audit-logs')->assertForbidden();
    $this->actingAs($this->staffUser)->get('/restaurant/audit-logs/export')->assertForbidden();
});

test('audit service records events and recursively redacts sensitive fields', function () {
    $service = app(AuditService::class);

    $event = $service->record([
        'business_id' => $this->business->id,
        'actor_user_id' => $this->admin->id,
        'module' => 'auth',
        'event_type' => 'auth.login.success',
        'action' => 'login',
        'severity' => 'information',
        'description' => 'Administrator signed in',
        'new_values' => [
            'email' => 'admin@restaurant.test',
            'password' => 'Admin@123456',
            'nested' => [
                'pairing_code' => 'SECRET12',
                'api_token' => 'tok_123',
            ],
        ],
    ]);

    expect($event->new_values['email'])->toBe('admin@restaurant.test')
        ->and($event->new_values['password'])->toBe('[REDACTED]')
        ->and($event->new_values['nested']['pairing_code'])->toBe('[REDACTED]')
        ->and($event->new_values['nested']['api_token'])->toBe('[REDACTED]');
});

test('authorised admin can view audit logs and export csv with formula injection protection', function () {
    AuditEvent::query()->create([
        'business_id' => $this->business->id,
        'actor_user_id' => $this->admin->id,
        'module' => 'settings',
        'event_type' => 'admin.settings.updated',
        'action' => 'updated',
        'severity' => 'notice',
        'event_status' => 'success',
        'description' => '=CMD|calc',
        'occurred_at' => now('UTC'),
        'created_at' => now('UTC'),
    ]);

    $this->actingAs($this->admin)->get('/restaurant/audit-logs')->assertOk();

    $response = $this->actingAs($this->admin)->get('/restaurant/audit-logs/export');
    $response->assertOk();
    $content = $response->streamedContent();
    expect($content)->toContain("'=CMD|calc");
});
