<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Business\Services\DeploymentReadinessService;
use Modules\Business\Services\NodeCapabilityService;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    $this->withoutVite();

    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $this->admin = User::factory()->create(['email' => 'admin@restaurant.test']);
    $this->admin->forceFill(['is_admin' => true, 'status' => 'active'])->save();

    $this->staffUser = User::factory()->create(['email' => 'staff@restaurant.test']);
});

test('guests and unauthorised users cannot access server infrastructure', function () {
    $this->get('/restaurant/infrastructure')->assertRedirect('/login');
    $this->actingAs($this->staffUser)->get('/restaurant/infrastructure')->assertForbidden();
    $this->actingAs($this->admin)->get('/restaurant/infrastructure')->assertOk();
});

test('invalid deployment mode and missing branch_id in branch_local mode fail readiness', function () {
    config()->set('restaurant-node.mode', 'invalid_mode');
    $report = app(DeploymentReadinessService::class)->evaluate();
    expect($report['ready'])->toBeFalse()
        ->and($report['checks']['node_mode']['ok'])->toBeFalse();

    config()->set('restaurant-node.mode', 'branch_local');
    config()->set('restaurant-node.branch_id', '');
    $branchReport = app(DeploymentReadinessService::class)->evaluate();
    expect($branchReport['ready'])->toBeFalse()
        ->and($branchReport['checks']['branch_context']['ok'])->toBeFalse();

    config()->set('restaurant-node.branch_id', '01JBRANCH00000000000000000');
    $validBranchReport = app(DeploymentReadinessService::class)->evaluate();
    expect($validBranchReport['ready'])->toBeTrue();
});

test('node capabilities reflect deployment mode and planned features remain disabled', function () {
    config()->set('restaurant-node.mode', 'cloud');
    $caps = app(NodeCapabilityService::class);
    expect($caps->hasCapability('central_business_admin'))->toBeTrue()
        ->and($caps->hasCapability('cloud_sync'))->toBeFalse();

    config()->set('restaurant-node.mode', 'branch_local');
    expect($caps->hasCapability('central_business_admin'))->toBeFalse()
        ->and($caps->hasCapability('local_employee_auth'))->toBeTrue();
});

test('restaurant:node-check command returns success when ready', function () {
    config()->set('restaurant-node.mode', 'cloud');
    $this->artisan('restaurant:node-check')->assertExitCode(0);
});
