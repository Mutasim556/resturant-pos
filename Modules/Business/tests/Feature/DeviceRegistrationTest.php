<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Device;
use Modules\Business\Models\DeviceRegistration;
use Modules\Business\Services\DeviceRegistrationService;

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

    $this->branch = Branch::query()->create([
        'business_id' => $this->business->id,
        'code' => 'SOT',
        'name' => 'Southampton',
        'timezone' => 'Europe/London',
        'status' => 'active',
        'is_main_branch' => true,
    ]);

    $this->counter = BillingCounter::query()->create([
        'business_id' => $this->business->id,
        'branch_id' => $this->branch->id,
        'code' => 'CTR-001',
        'name' => 'Front Counter',
        'counter_type' => 'main_billing',
        'status' => 'active',
        'version' => 1,
    ]);
});

test('guests and unauthorised users cannot access device management', function () {
    $this->get('/restaurant/devices')->assertRedirect('/login');
    $this->actingAs($this->staffUser)->get('/restaurant/devices')->assertForbidden();
    $this->actingAs($this->staffUser)->post('/restaurant/devices', [])->assertForbidden();
});

test('full secure pairing, approval, credential issuance, and revocation lifecycle works', function () {
    $service = app(DeviceRegistrationService::class);
    $created = $service->createRegistration($this->business, $this->admin, [
        'branch_id' => $this->branch->id,
        'counter_id' => $this->counter->id,
        'name' => 'Front POS 1',
        'device_type' => 'pos_terminal',
    ]);

    $device = $created['device'];
    $pairingCode = $created['pairing_code'];

    expect($device->code)->toBe('DEV-001')
        ->and($device->status)->toBe('pending_registration')
        ->and($created['registration']->pairing_code_digest)->not->toBe($pairingCode);

    // Target device submits pairing code
    $paired = $service->submitPairingCode($pairingCode, ['platform' => 'Windows']);
    expect($device->fresh()->status)->toBe('pending_approval');

    // Single-use: submitting same pairing code again fails
    expect(fn () => $service->submitPairingCode($pairingCode))->toThrow(\Illuminate\Validation\ValidationException::class);

    // Another client without client_proof cannot complete registration
    $this->actingAs($this->admin)->post("/restaurant/devices/{$device->id}/approve")->assertRedirect();
    expect($device->fresh()->status)->toBe('registered');

    expect(fn () => $service->completeRegistration($paired['registration']->id, 'wrong-proof'))
        ->toThrow(\Illuminate\Validation\ValidationException::class);

    // Intended client completes registration
    $rawCredential = $service->completeRegistration($paired['registration']->id, $paired['client_proof']);
    expect($service->verifyCredential($rawCredential)?->id)->toBe($device->id);

    // Suspend -> credential rejected -> restore -> credential works -> revoke -> credential permanently rejected
    $this->actingAs($this->admin)->post("/restaurant/devices/{$device->id}/suspend")->assertRedirect();
    expect($service->verifyCredential($rawCredential))->toBeNull();

    $this->actingAs($this->admin)->post("/restaurant/devices/{$device->id}/restore-access")->assertRedirect();
    expect($service->verifyCredential($rawCredential)?->id)->toBe($device->id);

    $this->actingAs($this->admin)->post("/restaurant/devices/{$device->id}/revoke")->assertRedirect();
    expect($service->verifyCredential($rawCredential))->toBeNull()
        ->and($device->fresh()->status)->toBe('revoked');
});

test('expired pairing code is rejected', function () {
    $service = app(DeviceRegistrationService::class);
    $created = $service->createRegistration($this->business, $this->admin, [
        'branch_id' => $this->branch->id,
        'name' => 'Expired POS',
        'device_type' => 'pos_terminal',
    ]);

    DeviceRegistration::query()
        ->where('id', $created['registration']->id)
        ->update(['expires_at' => now('UTC')->subMinute()]);

    expect(fn () => $service->submitPairingCode($created['pairing_code']))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});
