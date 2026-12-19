<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\SyncDestinationDelivery;
use Modules\Business\Models\SyncTransportCursor;
use Modules\Business\Services\NodeTrustService;
use Modules\Business\Services\SyncTransportService;
use Modules\Business\Services\TransactionalOutboxService;
use Modules\Business\Sync\SyncAckStatus;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function makeTransportNodeContext(): array
{
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-SYNC',
        'display_name' => 'Sync Bistro',
        'legal_name' => 'Sync Bistro Ltd',
        'slug' => 'sync-bistro',
        'owner_user_id' => $user->id,
    ]);
    $branch = Branch::query()->create([
        'business_id' => $business->id,
        'code' => 'BR-SYNC',
        'name' => 'Main Branch',
        'status' => 'active',
    ]);
    $counter = BillingCounter::query()->create([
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

    $trust = app(NodeTrustService::class);
    $registered = $trust->registerNode($business, $branch, $user, 'Branch Local 1', 'NODE-BR-001');

    return [$business, $branch, $counter, $registered['node'], $registered['raw_credential']];
}

it('rejects unauthenticated and replayed sync transport requests', function (): void {
    [$business, $branch, $counter, $node, $secret] = makeTransportNodeContext();

    $this->getJson('/api/sync/v1/capabilities')->assertStatus(401);

    $headers = [
        'X-Node-Code' => $node->code,
        'Authorization' => 'Bearer ' . $secret,
        'X-Request-Sequence' => '1',
    ];

    $this->getJson('/api/sync/v1/capabilities', $headers)
        ->assertOk()
        ->assertJsonPath('node_code', $node->code)
        ->assertJsonPath('max_batch_events', 100);

    // Replay with same sequence must be rejected
    $this->getJson('/api/sync/v1/capabilities', $headers)->assertStatus(409);
});

it('pulls outbox events and records per-destination acknowledgements and cursors', function (): void {
    [$business, $branch, $counter, $node, $secret] = makeTransportNodeContext();

    $outbox = DB::transaction(fn () => app(TransactionalOutboxService::class)->record(
        eventType: 'infrastructure.counter.updated',
        businessId: (string) $business->id,
        branchId: (string) $branch->id,
        aggregateId: (string) $counter->id,
        aggregateVersion: 2,
        payload: ['name' => 'Pulled Counter'],
    ));

    $pullRes = $this->postJson('/api/sync/v1/pull', ['cursor' => 0], [
        'X-Node-Code' => $node->code,
        'Authorization' => 'Bearer ' . $secret,
        'X-Request-Sequence' => '1',
    ]);

    $pullRes->assertOk()
        ->assertJsonCount(1, 'events')
        ->assertJsonPath('events.0.event_id', $outbox->event_id);

    $ackRes = $this->postJson('/api/sync/v1/acknowledge', [
        'stream_id' => $outbox->stream_id,
        'cursor' => $outbox->id,
        'acknowledgements' => [
            ['event_id' => $outbox->event_id, 'ack_status' => SyncAckStatus::APPLIED->value],
        ],
    ], [
        'X-Node-Code' => $node->code,
        'Authorization' => 'Bearer ' . $secret,
        'X-Request-Sequence' => '2',
    ]);

    $ackRes->assertOk()->assertJsonPath('acknowledged_count', 1);
    expect(SyncDestinationDelivery::query()->where('event_id', $outbox->event_id)->where('destination_node_id', $node->code)->exists())->toBeTrue();
    expect(SyncTransportCursor::query()->where('destination_node_id', $node->code)->first()->application_cursor)->toBe((int) $outbox->id);
});

it('computes bounded exponential backoff with jitter', function (): void {
    $transport = app(SyncTransportService::class);
    $delay1 = $transport->computeBackoffSeconds(1);
    $delay5 = $transport->computeBackoffSeconds(5);
    $delay20 = $transport->computeBackoffSeconds(20);

    expect($delay1)->toBeGreaterThanOrEqual(2)->toBeLessThanOrEqual(3);
    expect($delay5)->toBeGreaterThanOrEqual(32)->toBeLessThanOrEqual(39);
    expect($delay20)->toBe(300);
});
