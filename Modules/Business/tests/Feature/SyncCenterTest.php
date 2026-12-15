<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Business\Models\SyncConflict;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('renders sync and conflict centre and resolves open conflicts', function (): void {
    $admin = User::factory()->create(['is_admin' => true, 'status' => 'active']);

    $conflict = SyncConflict::query()->create([
        'incoming_event_id' => (string) Str::ulid(),
        'source_node_id' => 'NODE-CLOUD-001',
        'business_id' => '1',
        'conflict_type' => 'DUPLICATE_EVENT_ID_PAYLOAD_MISMATCH',
        'aggregate_type' => 'billing_counter',
        'aggregate_id' => '1',
        'status' => 'OPEN',
        'detected_at' => now('UTC'),
    ]);

    $this->actingAs($admin)
        ->get('/restaurant/infrastructure/sync-center')
        ->assertOk();

    $this->actingAs($admin)
        ->post("/restaurant/infrastructure/sync-center/conflicts/{$conflict->id}/resolve", [
            'resolution_reason' => 'Verified by admin',
        ])
        ->assertRedirect();

    expect($conflict->fresh()->status)->toBe('RESOLVED');
});
