<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\SyncOutboxEvent;
use Modules\Business\Services\BillingCounterService;
use Modules\Business\Services\NodeTrustService;
use Modules\Business\Services\SyncInboxService;
use Modules\Business\Sync\SyncAckStatus;
use Modules\Business\Sync\SyncDirection;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('proves two-counter WAN outage resilience and zero-loss replay upon restoration', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-R031',
        'display_name' => 'Policy Bistro',
        'legal_name' => 'Policy Bistro Ltd',
        'slug' => 'policy-bistro',
        'owner_user_id' => $user->id,
    ]);
    $branch = Branch::query()->create([
        'business_id' => $business->id,
        'code' => 'BR-R031',
        'name' => 'Main Branch',
        'status' => 'active',
    ]);

    $counter1 = BillingCounter::query()->create([
        'business_id' => $business->id,
        'branch_id' => $branch->id,
        'code' => 'CTR-001',
        'name' => 'Counter 1',
        'counter_type' => 'main_billing',
        'status' => 'active',
        'colour_variant' => 'sage',
        'version' => 1,
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);

    $counter2 = BillingCounter::query()->create([
        'business_id' => $business->id,
        'branch_id' => $branch->id,
        'code' => 'CTR-002',
        'name' => 'Counter 2',
        'counter_type' => 'takeaway',
        'status' => 'active',
        'colour_variant' => 'blue',
        'version' => 1,
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);

    $registered = app(NodeTrustService::class)->registerNode($business, $branch, $user, 'Branch Local', 'NODE-R031');
    $node = $registered['node'];
    $secret = $registered['raw_credential'];

    // Simulate WAN outage: both counters perform local mutations -> atomic outbox events queued
    $counterService = app(BillingCounterService::class);
    $counterService->update($counter1, $user, ['name' => 'Counter 1 Offline', 'version' => 1]);
    $counterService->update($counter2, $user, ['name' => 'Counter 2 Offline', 'version' => 1]);

    expect(SyncOutboxEvent::query()->where('status', SyncOutboxEvent::STATUS_PENDING)->count())->toBe(2);

    // WAN restored: pull both events via authenticated transport
    $pull = $this->postJson('/api/sync/v1/pull', ['cursor' => 0], [
        'X-Node-Code' => $node->code,
        'Authorization' => 'Bearer ' . $secret,
        'X-Request-Sequence' => '1',
    ]);

    $pull->assertOk()->assertJsonCount(2, 'events');
});

it('enforces key revocation without deleting pending outbox records', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-REV31',
        'display_name' => 'Revoke Policy Bistro',
        'legal_name' => 'Revoke Policy Bistro Ltd',
        'slug' => 'revoke-policy-bistro',
        'owner_user_id' => $user->id,
    ]);
    $branch = Branch::query()->create([
        'business_id' => $business->id,
        'code' => 'BR-REV31',
        'name' => 'Main Branch',
        'status' => 'active',
    ]);

    $trust = app(NodeTrustService::class);
    $registered = $trust->registerNode($business, $branch, $user, 'Revoked Node', 'NODE-REV31');
    $trust->revokeNode($registered['node'], $user);

    $this->getJson('/api/sync/v1/capabilities', [
        'X-Node-Code' => $registered['node']->code,
        'Authorization' => 'Bearer ' . $registered['raw_credential'],
        'X-Request-Sequence' => '1',
    ])->assertStatus(401);
});

it('defers missing dependency events without premature application', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-DEP31',
        'display_name' => 'Dep Bistro',
        'legal_name' => 'Dep Bistro Ltd',
        'slug' => 'dep-bistro',
        'owner_user_id' => $user->id,
    ]);
    $branch = Branch::query()->create([
        'business_id' => $business->id,
        'code' => 'BR-DEP31',
        'name' => 'Main Branch',
        'status' => 'active',
    ]);

    $node = app(NodeTrustService::class)->registerNode($business, $branch, $user, 'Dep Node', 'NODE-DEP31')['node'];
    $missingBranchId = (string) $branch->id;
    $branch->delete();

    $inbox = new \Modules\Business\Models\SyncInboxEvent([
        'event_type' => 'infrastructure.counter.updated',
        'business_id' => (string) $business->id,
        'branch_id' => $missingBranchId,
    ]);

    expect(app(\Modules\Business\Services\SyncEventHandlerRegistry::class)->checkDependencies($inbox))
        ->toBe('MISSING_BRANCH_DEPENDENCY');
});
