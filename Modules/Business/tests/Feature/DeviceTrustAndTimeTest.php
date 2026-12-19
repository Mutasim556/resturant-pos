<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\NodeCredential;
use Modules\Business\Services\NodeTrustService;
use Modules\Business\Services\RequestSequenceService;
use Modules\Business\Services\TrustedTimeService;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    $this->withoutVite();

    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $this->admin = User::factory()->create(['email' => 'admin@restaurant.test']);
    $this->admin->forceFill(['is_admin' => true, 'status' => 'active'])->save();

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
});

test('server node registration, rotation, expiry, and revocation work', function () {
    $trust = app(NodeTrustService::class);
    $created = $trust->registerNode($this->business, $this->branch, $this->admin, 'Southampton Local Server', 'NODE-SOT-001');
    $node = $created['node'];
    $raw1 = $created['raw_credential'];

    expect($trust->verifyCredential($raw1)?->id)->toBe($node->id);

    // Rotation invalidates old credential and issues new generation
    $raw2 = $trust->rotateCredential($node, $this->admin);
    expect($trust->verifyCredential($raw1))->toBeNull()
        ->and($trust->verifyCredential($raw2)?->id)->toBe($node->id)
        ->and($node->fresh()->credential_generation)->toBe(2);

    // Expiry rejects credential
    NodeCredential::query()->where('server_node_id', $node->id)->where('status', 'active')
        ->update(['expires_at' => now('UTC')->subMinute()]);
    expect($trust->verifyCredential($raw2))->toBeNull();

    // Restore expiry and test permanent revocation
    NodeCredential::query()->where('server_node_id', $node->id)->where('status', 'active')
        ->update(['expires_at' => now('UTC')->addDays(30)]);
    $trust->revokeNode($node, $this->admin);
    expect($trust->verifyCredential($raw2))->toBeNull()
        ->and($node->fresh()->status)->toBe('revoked');
});

test('monotonic sequence rejects replays and isolates credential generations', function () {
    $seq = app(RequestSequenceService::class);

    $seq->accept('server_node', 'NODE-1', 1, 1);
    $seq->accept('server_node', 'NODE-1', 1, 2);

    expect(fn () => $seq->accept('server_node', 'NODE-1', 1, 2))
        ->toThrow(ValidationException::class);

    expect(fn () => $seq->accept('server_node', 'NODE-1', 1, 1))
        ->toThrow(ValidationException::class);

    // New credential generation starts its own sequence stream
    $seq->accept('server_node', 'NODE-1', 2, 1);
});

test('trusted time service detects clock skew thresholds and evaluates schedule trust', function () {
    $time = app(TrustedTimeService::class);
    $base = Carbon::parse('2026-06-15 12:00:00', 'UTC');

    $healthy = $time->recordObservation($base, $base->copy()->addSeconds(5));
    expect($healthy->health_state)->toBe('healthy')
        ->and($time->isScheduleEvaluationTrusted())->toBeTrue();

    $degraded = $time->recordObservation($base->copy()->addSeconds(45), $base);
    expect($degraded->health_state)->toBe('degraded')
        ->and($time->isScheduleEvaluationTrusted())->toBeTrue();

    $untrusted = $time->recordObservation($base->copy()->addSeconds(180), $base);
    expect($untrusted->health_state)->toBe('untrusted')
        ->and($time->isScheduleEvaluationTrusted())->toBeFalse();
});
