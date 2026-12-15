<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\ServerNode;
use Modules\Business\Models\SyncConflict;
use Modules\Business\Models\SyncInboxEvent;
use Modules\Business\Models\SyncStreamCheckpoint;
use Modules\Business\Sync\SyncAckStatus;
use Modules\Business\Sync\SyncDirection;
use Modules\Business\Sync\SyncEventValidator;
use Modules\Business\Sync\SyncMutationOrigin;

class SyncInboxService
{
    public function __construct(
        private readonly SyncEventValidator $validator,
        private readonly TransactionalOutboxService $outboxService,
        private readonly SyncEventHandlerRegistry $handlerRegistry,
    ) {}

    /**
     * Receive, validate, deduplicate, and atomically apply an incoming sync event.
     *
     * @param  array<string, mixed>  $envelope
     * @return array{event_id: string, ack_status: string, status: string, applied: bool, message: string}
     */
    public function receiveAndProcess(array $envelope, ServerNode $authenticatedSource, SyncDirection $direction): array
    {
        if ($authenticatedSource->status !== 'active' || $authenticatedSource->revoked_at !== null) {
            return $this->reject($envelope, 'SOURCE_REVOKED', 'Authenticated source node is not active.');
        }

        if ((string) ($envelope['source_node_id'] ?? '') !== (string) $authenticatedSource->code) {
            return $this->reject($envelope, 'SOURCE_MISMATCH', 'Envelope source_node_id does not match authenticated node.');
        }

        if ((string) ($envelope['business_id'] ?? '') !== (string) $authenticatedSource->business_id) {
            return $this->reject($envelope, 'BUSINESS_SCOPE_VIOLATION', 'Cross-business event rejected.');
        }

        if ($authenticatedSource->branch_id && ($envelope['branch_id'] ?? null) !== null && (string) $envelope['branch_id'] !== (string) $authenticatedSource->branch_id) {
            return $this->reject($envelope, 'BRANCH_SCOPE_VIOLATION', 'Cross-branch event rejected.');
        }

        try {
            $this->validator->validate($envelope, $direction);
        } catch (ValidationException $e) {
            return $this->reject($envelope, 'SCHEMA_VALIDATION_FAILED', $e->getMessage());
        }

        $eventId = (string) $envelope['event_id'];
        $payloadHash = $this->outboxService->computeCanonicalHash($envelope['payload']);

        return DB::transaction(function () use ($envelope, $eventId, $payloadHash): array {
            $existing = SyncInboxEvent::query()
                ->where('event_id', $eventId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (! hash_equals($existing->payload_hash, $payloadHash)) {
                    SyncConflict::query()->create([
                        'incoming_event_id' => $eventId,
                        'source_node_id' => (string) $envelope['source_node_id'],
                        'business_id' => (string) $envelope['business_id'],
                        'branch_id' => $envelope['branch_id'] ?? null,
                        'conflict_type' => 'DUPLICATE_EVENT_ID_PAYLOAD_MISMATCH',
                        'aggregate_type' => (string) $envelope['aggregate_type'],
                        'aggregate_id' => (string) $envelope['aggregate_id'],
                        'incoming_version' => (int) $envelope['aggregate_version'],
                        'current_version' => (int) $existing->aggregate_version,
                        'original_integrity_digest' => $existing->payload_hash,
                        'conflicting_integrity_digest' => $payloadHash,
                        'status' => 'OPEN',
                        'detected_at' => now('UTC'),
                    ]);

                    return [
                        'event_id' => $eventId,
                        'ack_status' => SyncAckStatus::CONFLICT->value,
                        'status' => $existing->status,
                        'applied' => false,
                        'message' => 'Conflicting duplicate event_id detected; original event preserved.',
                    ];
                }

                if ($existing->status === SyncInboxEvent::STATUS_APPLIED) {
                    return [
                        'event_id' => $eventId,
                        'ack_status' => SyncAckStatus::ALREADY_APPLIED->value,
                        'status' => SyncInboxEvent::STATUS_APPLIED,
                        'applied' => false,
                        'message' => 'Event already applied; duplicate delivery ignored.',
                    ];
                }

                return [
                    'event_id' => $eventId,
                    'ack_status' => SyncAckStatus::RECEIVED_DURABLY->value,
                    'status' => $existing->status,
                    'applied' => false,
                    'message' => 'Event already recorded and awaiting processing.',
                ];
            }

            $inbox = SyncInboxEvent::query()->create([
                'event_id' => $eventId,
                'source_node_id' => (string) $envelope['source_node_id'],
                'business_id' => (string) $envelope['business_id'],
                'branch_id' => $envelope['branch_id'] ?? null,
                'stream_id' => (string) $envelope['stream_id'],
                'stream_sequence' => (int) $envelope['stream_sequence'],
                'event_type' => (string) $envelope['event_type'],
                'envelope_version' => (int) $envelope['envelope_version'],
                'payload_schema_version' => (int) $envelope['payload_schema_version'],
                'aggregate_type' => (string) $envelope['aggregate_type'],
                'aggregate_id' => (string) $envelope['aggregate_id'],
                'aggregate_version' => (int) $envelope['aggregate_version'],
                'previous_version' => $envelope['previous_version'] ?? null,
                'correlation_id' => $envelope['correlation_id'] ?? null,
                'causation_id' => $envelope['causation_id'] ?? null,
                'dependencies' => $envelope['dependencies'] ?? null,
                'payload' => $envelope['payload'],
                'payload_hash' => $payloadHash,
                'occurred_at' => now('UTC'),
                'recorded_at' => now('UTC'),
                'received_at' => now('UTC'),
                'status' => SyncInboxEvent::STATUS_RECEIVED,
                'attempt_count' => 1,
            ]);

            if (! $this->handlerRegistry->supports($inbox->event_type)) {
                return [
                    'event_id' => $eventId,
                    'ack_status' => SyncAckStatus::RECEIVED_DURABLY->value,
                    'status' => $inbox->status,
                    'applied' => false,
                    'message' => 'Event durably received; no executable handler registered.',
                ];
            }

            $missingDep = $this->handlerRegistry->checkDependencies($inbox);
            if ($missingDep !== null) {
                $inbox->update([
                    'status' => SyncInboxEvent::STATUS_PENDING_DEPENDENCY,
                    'last_error_code' => $missingDep,
                ]);

                return [
                    'event_id' => $eventId,
                    'ack_status' => SyncAckStatus::PENDING_DEPENDENCY->value,
                    'status' => SyncInboxEvent::STATUS_PENDING_DEPENDENCY,
                    'applied' => false,
                    'message' => "Deferred due to missing dependency [{$missingDep}].",
                ];
            }

            SyncMutationOrigin::runAsRemoteApplication(function () use ($inbox): void {
                $this->handlerRegistry->apply($inbox);
            });

            $now = now('UTC');
            $inbox->update([
                'status' => SyncInboxEvent::STATUS_APPLIED,
                'applied_at' => $now,
            ]);

            SyncStreamCheckpoint::query()->updateOrCreate(
                ['stream_id' => $inbox->stream_id],
                ['last_applied_sequence' => $inbox->stream_sequence, 'updated_at' => $now]
            );

            return [
                'event_id' => $eventId,
                'ack_status' => SyncAckStatus::APPLIED->value,
                'status' => SyncInboxEvent::STATUS_APPLIED,
                'applied' => true,
                'message' => 'Event applied atomically.',
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $envelope
     * @return array{event_id: string, ack_status: string, status: string, applied: bool, message: string}
     */
    private function reject(array $envelope, string $code, string $message): array
    {
        return [
            'event_id' => (string) ($envelope['event_id'] ?? ''),
            'ack_status' => SyncAckStatus::REJECTED->value,
            'status' => SyncInboxEvent::STATUS_REJECTED,
            'applied' => false,
            'message' => "[{$code}] {$message}",
        ];
    }
}
