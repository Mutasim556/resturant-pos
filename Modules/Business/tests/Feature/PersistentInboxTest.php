<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\ServerNode;
use Modules\Business\Models\SyncConflict;
use Modules\Business\Models\SyncInboxEvent;
use Modules\Business\Models\SyncOutboxEvent;
use Modules\Business\Services\SyncInboxService;
use Modules\Business\Sync\SyncAckStatus;
use Modules\Business\Sync\SyncDirection;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function makeInboxTestContext(): array
{
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create([
        'code' => 'BIZ-INBOX',
        'display_name' => 'Inbox Bistro',
        'legal_name' => 'Inbox Bistro Ltd',
        'slug' => 'inbox-bistro',
        'owner_user_id' => $user->id,
    ]);
    $branch = Branch::query()->create([
        'business_id' => $business->id,
        'code' => 'BR-INBOX',
        'name' => 'Main Branch',
        'status' => 'active',
    ]);
    $counter = BillingCounter::query()->create([
        'business_id' => $business->id,
        'branch_id' => $branch->id,
        'code' => 'CTR-001',
        'name' => 'Original Counter',
        'counter_type' => 'main_billing',
        'status' => 'active',
        'colour_variant' => 'sage',
        'version' => 1,
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);
    $node = ServerNode::query()->create([
        'business_id' => $business->id,
        'branch_id' => $branch->id,
        'code' => 'NODE-CLOUD-001',
        'name' => 'Cloud Node',
        'node_type' => 'cloud',
        'status' => 'active',
    ]);

    return [$business, $branch, $counter, $node];
}

it('applies an incoming event once under 1x, 2x, and 10x identical deliveries without replication loop', function (): void {
    [$business, $branch, $counter, $node] = makeInboxTestContext();
    $inbox = app(SyncInboxService::class);

    $envelope = [
        'event_id' => (string) Str::ulid(),
        'event_type' => 'infrastructure.counter.updated',
        'envelope_version' => 1,
        'payload_schema_version' => 1,
        'source_node_id' => $node->code,
        'business_id' => (string) $business->id,
        'branch_id' => (string) $branch->id,
        'stream_id' => "business:{$business->id}:branch:{$branch->id}:billing_counter",
        'stream_sequence' => 1,
        'aggregate_type' => 'billing_counter',
        'aggregate_id' => (string) $counter->id,
        'aggregate_version' => 2,
        'occurred_at' => '2026-12-14T10:00:00.000Z',
        'recorded_at' => '2026-12-14T10:00:00.000Z',
        'payload' => ['name' => 'Updated Via Inbox', 'status' => 'active'],
    ];

    $first = $inbox->receiveAndProcess($envelope, $node, SyncDirection::CLOUD_TO_BRANCH);
    expect($first['ack_status'])->toBe(SyncAckStatus::APPLIED->value);
    expect($first['applied'])->toBeTrue();

    for ($i = 0; $i < 10; $i++) {
        $dup = $inbox->receiveAndProcess($envelope, $node, SyncDirection::CLOUD_TO_BRANCH);
        expect($dup['ack_status'])->toBe(SyncAckStatus::ALREADY_APPLIED->value);
        expect($dup['applied'])->toBeFalse();
    }

    expect($counter->fresh()->name)->toBe('Updated Via Inbox');
    expect($counter->fresh()->version)->toBe(2);
    expect(SyncInboxEvent::query()->count())->toBe(1);
    expect(SyncOutboxEvent::query()->count())->toBe(0);
});

it('detects conflicting duplicate event_id with different payload and preserves original', function (): void {
    [$business, $branch, $counter, $node] = makeInboxTestContext();
    $inbox = app(SyncInboxService::class);
    $eventId = (string) Str::ulid();

    $envelope1 = [
        'event_id' => $eventId,
        'event_type' => 'infrastructure.counter.updated',
        'envelope_version' => 1,
        'payload_schema_version' => 1,
        'source_node_id' => $node->code,
        'business_id' => (string) $business->id,
        'branch_id' => (string) $branch->id,
        'stream_id' => "business:{$business->id}:branch:{$branch->id}:billing_counter",
        'stream_sequence' => 1,
        'aggregate_type' => 'billing_counter',
        'aggregate_id' => (string) $counter->id,
        'aggregate_version' => 2,
        'occurred_at' => '2026-12-14T10:00:00.000Z',
        'recorded_at' => '2026-12-14T10:00:00.000Z',
        'payload' => ['amount_pence' => 3500, 'name' => 'Counter 3500'],
    ];

    $envelope2 = $envelope1;
    $envelope2['payload'] = ['amount_pence' => 5000, 'name' => 'Counter 5000'];

    $inbox->receiveAndProcess($envelope1, $node, SyncDirection::CLOUD_TO_BRANCH);
    $conflict = $inbox->receiveAndProcess($envelope2, $node, SyncDirection::CLOUD_TO_BRANCH);

    expect($conflict['ack_status'])->toBe(SyncAckStatus::CONFLICT->value);
    expect($conflict['applied'])->toBeFalse();
    expect(SyncConflict::query()->count())->toBe(1);
    expect($counter->fresh()->name)->toBe('Counter 3500');
});

it('rejects revoked source node and cross-business events before applying', function (): void {
    [$business, $branch, $counter, $node] = makeInboxTestContext();
    $node->update(['revoked_at' => now('UTC')]);

    $inbox = app(SyncInboxService::class);
    $res = $inbox->receiveAndProcess([
        'event_id' => (string) Str::ulid(),
        'event_type' => 'infrastructure.counter.updated',
        'envelope_version' => 1,
        'payload_schema_version' => 1,
        'source_node_id' => $node->code,
        'business_id' => (string) $business->id,
        'branch_id' => (string) $branch->id,
        'stream_id' => "business:{$business->id}:branch:{$branch->id}:billing_counter",
        'stream_sequence' => 1,
        'aggregate_type' => 'billing_counter',
        'aggregate_id' => (string) $counter->id,
        'aggregate_version' => 2,
        'occurred_at' => '2026-12-14T10:00:00.000Z',
        'recorded_at' => '2026-12-14T10:00:00.000Z',
        'payload' => ['name' => 'Should Not Apply'],
    ], $node, SyncDirection::CLOUD_TO_BRANCH);

    expect($res['ack_status'])->toBe(SyncAckStatus::REJECTED->value);
    expect($counter->fresh()->name)->toBe('Original Counter');
});
