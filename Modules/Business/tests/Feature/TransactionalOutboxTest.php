<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\SyncOutboxEvent;
use Modules\Business\Services\BillingCounterService;
use Modules\Business\Services\OutboxRecoveryService;
use Modules\Business\Services\TransactionalOutboxService;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('commits billing counter update and outbox event atomically', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create(['code' => 'BIZ-001', 'display_name' => 'Outbox Bistro', 'legal_name' => 'Outbox Bistro Ltd', 'slug' => 'outbox-bistro', 'owner_user_id' => $user->id]);
    $branch = Branch::query()->create(['business_id' => $business->id, 'code' => 'BR-001', 'name' => 'Main', 'status' => 'active']);
    $counter = BillingCounter::query()->create([
        'business_id' => $business->id,
        'branch_id' => $branch->id,
        'code' => 'CTR-001',
        'name' => 'Front Till',
        'counter_type' => 'main_billing',
        'status' => 'active',
        'colour_variant' => 'sage',
        'version' => 1,
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);

    $updated = app(BillingCounterService::class)->update($counter, $user, [
        'name' => 'Front Till Updated',
        'version' => 1,
    ]);

    expect($updated->version)->toBe(2);

    $event = SyncOutboxEvent::query()->where('aggregate_id', (string) $counter->id)->first();
    expect($event)->not->toBeNull();
    expect($event->event_type)->toBe('infrastructure.counter.updated');
    expect($event->aggregate_version)->toBe(2);
    expect($event->status)->toBe(SyncOutboxEvent::STATUS_PENDING);
    expect(app(TransactionalOutboxService::class)->verifyIntegrity($event))->toBeTrue();
});

it('rolls back business mutation and leaves zero orphan outbox events on failure', function (): void {
    $user = User::factory()->create(['is_admin' => true, 'status' => 'active']);
    $business = Business::query()->create(['code' => 'BIZ-002', 'display_name' => 'Rollback Bistro', 'legal_name' => 'Rollback Bistro Ltd', 'slug' => 'rollback-bistro', 'owner_user_id' => $user->id]);
    $branch = Branch::query()->create(['business_id' => $business->id, 'code' => 'BR-002', 'name' => 'Main', 'status' => 'active']);

    $beforeCount = SyncOutboxEvent::query()->count();

    expect(function () use ($business, $branch): void {
        DB::transaction(function () use ($business, $branch): void {
            app(TransactionalOutboxService::class)->record(
                eventType: 'infrastructure.counter.updated',
                businessId: (string) $business->id,
                branchId: (string) $branch->id,
                aggregateId: 'ctr-rollback',
                aggregateVersion: 1,
                payload: ['password' => 'secret-leak'],
            );
        });
    })->toThrow(ValidationException::class);

    expect(SyncOutboxEvent::query()->count())->toBe($beforeCount);
});

it('rejects outbox recording outside an active database transaction', function (): void {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    expect(function (): void {
        app(TransactionalOutboxService::class)->record(
            eventType: 'infrastructure.counter.updated',
            businessId: '1',
            branchId: '1',
            aggregateId: 'ctr-no-tx',
            aggregateVersion: 1,
            payload: ['name' => 'No Tx'],
        );
    })->toThrow(RuntimeException::class);
});

it('claims, recovers expired leases, and fences stale workers without mutating event_id', function (): void {
    $event = DB::transaction(function (): SyncOutboxEvent {
        return app(TransactionalOutboxService::class)->record(
            eventType: 'infrastructure.counter.updated',
            businessId: '1',
            branchId: '1',
            aggregateId: 'ctr-claim',
            aggregateVersion: 1,
            payload: ['name' => 'Claimable'],
        );
    });

    $recovery = app(OutboxRecoveryService::class);
    $claimed = $recovery->claimBatch('worker-1', 10, 60);
    expect($claimed)->toHaveCount(1);

    $staleToken = $claimed->first()->claim_token;

    // Simulate expired lease
    SyncOutboxEvent::query()->where('id', $event->id)->update([
        'lease_expires_at' => now('UTC')->subSeconds(10),
    ]);

    expect($recovery->recoverExpiredClaims())->toBe(1);

    // Stale worker cannot acknowledge after lease recovery
    expect($recovery->markAcknowledgedWithFence($event->id, $staleToken))->toBeFalse();

    $reloaded = SyncOutboxEvent::query()->find($event->id);
    expect($reloaded->event_id)->toBe($event->event_id);
    expect($reloaded->status)->toBe(SyncOutboxEvent::STATUS_RETRY_SCHEDULED);
});
