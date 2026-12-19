<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Business\Models\SyncOutboxEvent;
use Modules\Business\Sync\SyncDirection;
use Modules\Business\Sync\SyncEventRegistry;
use Modules\Business\Sync\SyncEventValidator;
use Modules\Business\Sync\SyncMutationOrigin;
use RuntimeException;

class TransactionalOutboxService
{
    public function __construct(
        private readonly SyncStreamSequenceService $sequenceService,
        private readonly SyncEventValidator $validator,
    ) {}

    /**
     * Record an immutable outbox event atomically within the caller's active database transaction.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>|null  $dependencies
     */
    public function record(
        string $eventType,
        string $businessId,
        ?string $branchId,
        string $aggregateId,
        int $aggregateVersion,
        array $payload,
        ?int $previousVersion = null,
        ?string $correlationId = null,
        ?string $causationId = null,
        ?array $dependencies = null,
    ): ?SyncOutboxEvent {
        if (SyncMutationOrigin::isApplyingRemoteEvent()) {
            return null;
        }

        if (DB::transactionLevel() === 0) {
            throw new RuntimeException('TransactionalOutboxService::record must be called inside an active database transaction.');
        }

        $def = SyncEventRegistry::get($eventType);
        if (! $def) {
            throw new RuntimeException("Unknown sync event_type [{$eventType}].");
        }

        if (! ($def['available'] ?? false)) {
            throw new RuntimeException("Sync event_type [{$eventType}] is not yet available in this phase.");
        }

        $mode = (string) config('restaurant-node.mode', 'cloud');
        $expectedDirection = $mode === 'cloud'
            ? SyncDirection::CLOUD_TO_BRANCH
            : SyncDirection::BRANCH_TO_CLOUD;

        $sourceNodeId = (string) config('restaurant-node.node_code', $mode === 'cloud' ? 'NODE-CLOUD-001' : 'NODE-LOCAL-001');
        $streamId = $branchId
            ? "business:{$businessId}:branch:{$branchId}:{$def['aggregate_type']}"
            : "business:{$businessId}:{$def['aggregate_type']}";

        $streamSequence = $this->sequenceService->allocateNext($streamId);
        $eventId = (string) Str::ulid();
        $nowUtc = now('UTC')->format('Y-m-d\TH:i:s.v\Z');

        $envelope = [
            'event_id' => $eventId,
            'event_type' => $eventType,
            'envelope_version' => 1,
            'payload_schema_version' => $def['payload_versions'][0] ?? 1,
            'source_node_id' => $sourceNodeId,
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'stream_id' => $streamId,
            'stream_sequence' => $streamSequence,
            'aggregate_type' => $def['aggregate_type'],
            'aggregate_id' => $aggregateId,
            'aggregate_version' => $aggregateVersion,
            'occurred_at' => $nowUtc,
            'recorded_at' => $nowUtc,
            'payload' => $payload,
        ];

        $this->validator->validate($envelope, $expectedDirection);

        $payloadHash = $this->computeCanonicalHash($payload);

        return SyncOutboxEvent::query()->create([
            'event_id' => $eventId,
            'event_type' => $eventType,
            'envelope_version' => $envelope['envelope_version'],
            'payload_schema_version' => $envelope['payload_schema_version'],
            'source_node_id' => $sourceNodeId,
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'stream_id' => $streamId,
            'stream_sequence' => $streamSequence,
            'aggregate_type' => $def['aggregate_type'],
            'aggregate_id' => $aggregateId,
            'aggregate_version' => $aggregateVersion,
            'previous_version' => $previousVersion,
            'correlation_id' => $correlationId,
            'causation_id' => $causationId,
            'dependencies' => $dependencies,
            'payload' => $payload,
            'payload_hash' => $payloadHash,
            'occurred_at' => now('UTC'),
            'recorded_at' => now('UTC'),
            'status' => SyncOutboxEvent::STATUS_PENDING,
            'attempt_count' => 0,
        ]);
    }

    /**
     * Compute a deterministic SHA-256 hash over canonicalized payload JSON.
     *
     * @param  array<string, mixed>  $payload
     */
    public function computeCanonicalHash(array $payload): string
    {
        $normalized = $this->ksortRecursive($payload);

        return hash('sha256', json_encode($normalized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function verifyIntegrity(SyncOutboxEvent $event): bool
    {
        return hash_equals($event->payload_hash, $this->computeCanonicalHash($event->payload ?? []));
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function ksortRecursive(array $data): array
    {
        if (! array_is_list($data)) {
            ksort($data);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->ksortRecursive($value);
            }
        }

        return $data;
    }
}
