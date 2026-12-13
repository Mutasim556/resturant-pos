<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;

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

    $this->employee = Employee::query()->create([
        'business_id' => $this->business->id,
        'user_id' => $this->staffUser->id,
        'employee_code' => 'EMP-001',
        'first_name' => 'Demo',
        'last_name' => 'Cashier',
        'job_title' => 'Cashier',
        'employment_type' => 'full_time',
        'employment_status' => 'active',
    ]);
});

test('guests and unauthorised users cannot access billing counters', function () {
    $this->get('/restaurant/counters')->assertRedirect('/login');
    $this->actingAs($this->staffUser)->get('/restaurant/counters')->assertForbidden();
    $this->actingAs($this->staffUser)->post('/restaurant/counters', [])->assertForbidden();
});

test('authorised admin can create a billing counter with auto-generated code and employee access', function () {
    $this->actingAs($this->admin)
        ->post('/restaurant/counters', [
            'branch_id' => $this->branch->id,
            'name' => 'Front Counter 1',
            'counter_type' => 'main_billing',
            'location_description' => 'Front entrance',
            'is_default' => true,
            'employee_ids' => [$this->employee->id],
        ])
        ->assertRedirect('/restaurant/counters');

    $counter = BillingCounter::query()->first();
    expect($counter)->not->toBeNull()
        ->and($counter->code)->toBe('CTR-001')
        ->and($counter->is_default)->toBeTrue()
        ->and($counter->employeeAssignments()->where('status', 'active')->count())->toBe(1);
});

test('duplicate counter code within the same branch is rejected', function () {
    BillingCounter::query()->create([
        'business_id' => $this->business->id,
        'branch_id' => $this->branch->id,
        'code' => 'CTR-001',
        'name' => 'Existing Counter',
        'counter_type' => 'main_billing',
        'status' => 'active',
        'version' => 1,
    ]);

    $this->actingAs($this->admin)
        ->post('/restaurant/counters', [
            'branch_id' => $this->branch->id,
            'code' => 'CTR-001',
            'name' => 'Duplicate Counter',
            'counter_type' => 'takeaway',
        ])
        ->assertSessionHasErrors('code');
});

test('setting a new default counter clears the previous default', function () {
    $c1 = BillingCounter::query()->create([
        'business_id' => $this->business->id,
        'branch_id' => $this->branch->id,
        'code' => 'CTR-001',
        'name' => 'Counter 1',
        'counter_type' => 'main_billing',
        'status' => 'active',
        'is_default' => true,
        'version' => 1,
    ]);

    $c2 = BillingCounter::query()->create([
        'business_id' => $this->business->id,
        'branch_id' => $this->branch->id,
        'code' => 'CTR-002',
        'name' => 'Counter 2',
        'counter_type' => 'takeaway',
        'status' => 'active',
        'is_default' => false,
        'version' => 1,
    ]);

    $this->actingAs($this->admin)
        ->post("/restaurant/counters/{$c2->id}/set-default")
        ->assertRedirect();

    expect($c1->fresh()->is_default)->toBeFalse()
        ->and($c2->fresh()->is_default)->toBeTrue();
});

test('archiving and restoring a counter preserves record and clears default', function () {
    $counter = BillingCounter::query()->create([
        'business_id' => $this->business->id,
        'branch_id' => $this->branch->id,
        'code' => 'CTR-003',
        'name' => 'Counter 3',
        'counter_type' => 'collection',
        'status' => 'active',
        'is_default' => true,
        'version' => 1,
    ]);

    $this->actingAs($this->admin)->post("/restaurant/counters/{$counter->id}/archive")->assertRedirect();
    expect($counter->fresh()->status)->toBe('archived')
        ->and($counter->fresh()->is_default)->toBeFalse();

    $this->actingAs($this->admin)->post("/restaurant/counters/{$counter->id}/restore")->assertRedirect();
    expect($counter->fresh()->status)->toBe('active');
});
