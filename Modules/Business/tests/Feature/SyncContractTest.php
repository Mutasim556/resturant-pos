<?php

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Sync\SyncAckStatus;
use Modules\Business\Sync\SyncConflictCode;
use Modules\Business\Sync\SyncCursor;
use Modules\Business\Sync\SyncDirection;
use Modules\Business\Sync\SyncEntityRegistry;
use Modules\Business\Sync\SyncEventValidator;
use Modules\Business\Sync\SyncOwnership;
use Modules\Business\Sync\SyncRetryPolicy;

uses(Tests\TestCase::class);

function validEnvelope(array $overrides = []): array
{
    return array_merge([
        'event_id' => (string) Str::ulid(),
        'event_type' => 'business.branch.updated',
        'envelope_version' => 1,
        'payload_schema_version' => 1,
        'source_node_id' => (string) Str::ulid(),
        'business_id' => (string) Str::ulid(),
        'branch_id' => (string) Str::ulid(),
        'stream_id' => 'branch-config',
        'stream_sequence' => 1,
        'aggregate_type' => 'branch',
        'aggregate_id' => (string) Str::ulid(),
        'aggregate_version' => 1,
        'occurred_at' => '2026-12-14T10:00:00Z',
        'recorded_at' => '2026-12-14T10:00:01Z',
        'payload' => ['name' => 'Southampton'],
    ], $overrides);
}

test('valid cloud-owned event envelope passes validation', function () {
    $validator = new SyncEventValidator();
    $validator->validate(validEnvelope(), SyncDirection::CLOUD_TO_BRANCH);
    expect(true)->toBeTrue();
});

test('unknown event type, unsupported version, and wrong ownership direction are rejected', function () {
    $validator = new SyncEventValidator();

    expect(fn () => $validator->validate(validEnvelope(['event_type' => 'unknown.event']), SyncDirection::CLOUD_TO_BRANCH))
        ->toThrow(ValidationException::class);

    expect(fn () => $validator->validate(validEnvelope(['envelope_version' => 99]), SyncDirection::CLOUD_TO_BRANCH))
        ->toThrow(ValidationException::class);

    expect(fn () => $validator->validate(validEnvelope(), SyncDirection::BRANCH_TO_CLOUD))
        ->toThrow(ValidationException::class);
});

test('non-utc timestamps, float currency, and sensitive fields are rejected', function () {
    $validator = new SyncEventValidator();

    expect(fn () => $validator->validate(validEnvelope(['occurred_at' => '2026-12-14 10:00:00']), SyncDirection::CLOUD_TO_BRANCH))
        ->toThrow(ValidationException::class);

    expect(fn () => $validator->validate(validEnvelope(['payload' => ['total_amount' => 10.99]]), SyncDirection::CLOUD_TO_BRANCH))
        ->toThrow(ValidationException::class);

    expect(fn () => $validator->validate(validEnvelope(['payload' => ['password' => 'secret']]), SyncDirection::CLOUD_TO_BRANCH))
        ->toThrow(ValidationException::class);
});

test('entity registry, cursor, retry policy, and ack statuses are consistent', function () {
    expect(SyncEntityRegistry::get('device_credential')['ownership'])->toBe(SyncOwnership::NOT_SYNCHRONISED)
        ->and(SyncEntityRegistry::get('pos_order')['ownership'])->toBe(SyncOwnership::BRANCH_OWNED)
        ->and(SyncRetryPolicy::isRetryable(SyncConflictCode::DEPENDENCY_MISSING))->toBeTrue()
        ->and(SyncRetryPolicy::isRetryable(SyncConflictCode::CREDENTIAL_REVOKED))->toBeFalse()
        ->and(SyncRetryPolicy::delayForAttempt(1))->toBe(2)
        ->and(SyncAckStatus::APPLIED->value)->toBe('APPLIED');

    $cursor = new SyncCursor('node-1', 'biz-1', 'br-1', 'stream-1', 42);
    expect($cursor->toOpaqueToken())->not->toBeEmpty();
});
