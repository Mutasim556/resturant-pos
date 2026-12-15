<?php

namespace Modules\Business\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Business\Models\ServerNode;
use Modules\Business\Models\SyncDestinationDelivery;
use Modules\Business\Models\SyncOutboxEvent;
use Modules\Business\Models\SyncTransportCursor;
use Modules\Business\Services\SyncInboxService;
use Modules\Business\Sync\SyncDirection;
use Modules\Business\Sync\SyncEventRegistry;

class SyncTransportController extends Controller
{
    public const MAX_BATCH_EVENTS = 100;

    public function capabilities(Request $request): JsonResponse
    {
        /** @var ServerNode $node */
        $node = $request->attributes->get('sync_node');

        return response()->json([
            'node_code' => $node->code,
            'protocol_version' => 1,
            'supported_envelope_versions' => SyncEventRegistry::SUPPORTED_ENVELOPE_VERSIONS,
            'max_batch_events' => self::MAX_BATCH_EVENTS,
            'max_batch_bytes' => 1048576,
            'max_event_bytes' => 262144,
        ]);
    }

    public function push(Request $request, SyncInboxService $inboxService): JsonResponse
    {
        /** @var ServerNode $node */
        $node = $request->attributes->get('sync_node');
        $events = $request->input('events', []);

        if (! is_array($events) || count($events) > self::MAX_BATCH_EVENTS) {
            return response()->json([
                'error' => 'PAYLOAD_TOO_LARGE',
                'message' => 'Batch exceeds maximum allowed event count of ' . self::MAX_BATCH_EVENTS . '.',
            ], 413);
        }

        $direction = $node->node_type === 'cloud'
            ? SyncDirection::CLOUD_TO_BRANCH
            : SyncDirection::BRANCH_TO_CLOUD;

        $results = [];
        foreach ($events as $envelope) {
            if (! is_array($envelope)) {
                continue;
            }
            $results[] = $inboxService->receiveAndProcess($envelope, $node, $direction);
        }

        return response()->json([
            'batch_id' => (string) $request->input('batch_id', ''),
            'results' => $results,
        ]);
    }

    public function pull(Request $request): JsonResponse
    {
        /** @var ServerNode $node */
        $node = $request->attributes->get('sync_node');
        $afterId = max(0, (int) $request->input('cursor', 0));
        $limit = min(self::MAX_BATCH_EVENTS, max(1, (int) $request->input('limit', self::MAX_BATCH_EVENTS)));

        $query = SyncOutboxEvent::query()
            ->where('business_id', $node->business_id)
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($limit);

        if ($node->branch_id) {
            $query->where(function ($q) use ($node): void {
                $q->whereNull('branch_id')->orWhere('branch_id', $node->branch_id);
            });
        }

        $events = $query->get();
        $nextCursor = $events->isNotEmpty() ? (int) $events->last()->id : $afterId;

        return response()->json([
            'events' => $events->map(fn (SyncOutboxEvent $e): array => [
                'event_id' => $e->event_id,
                'event_type' => $e->event_type,
                'envelope_version' => $e->envelope_version,
                'payload_schema_version' => $e->payload_schema_version,
                'source_node_id' => $e->source_node_id,
                'business_id' => $e->business_id,
                'branch_id' => $e->branch_id,
                'stream_id' => $e->stream_id,
                'stream_sequence' => $e->stream_sequence,
                'aggregate_type' => $e->aggregate_type,
                'aggregate_id' => $e->aggregate_id,
                'aggregate_version' => $e->aggregate_version,
                'occurred_at' => $e->occurred_at?->toISOString(),
                'recorded_at' => $e->recorded_at?->toISOString(),
                'payload' => $e->payload,
                'payload_hash' => $e->payload_hash,
            ])->values()->all(),
            'next_cursor' => $nextCursor,
        ]);
    }

    public function acknowledge(Request $request): JsonResponse
    {
        /** @var ServerNode $node */
        $node = $request->attributes->get('sync_node');
        $acks = $request->input('acknowledgements', []);

        if (! is_array($acks)) {
            return response()->json(['error' => 'INVALID_ACKNOWLEDGEMENTS'], 422);
        }

        $processed = 0;
        foreach ($acks as $ack) {
            if (! is_array($ack) || empty($ack['event_id']) || empty($ack['ack_status'])) {
                continue;
            }

            $outbox = SyncOutboxEvent::query()
                ->where('event_id', (string) $ack['event_id'])
                ->where('business_id', $node->business_id)
                ->first();

            if (! $outbox) {
                continue;
            }

            SyncDestinationDelivery::query()->updateOrCreate(
                [
                    'event_id' => $outbox->event_id,
                    'destination_node_id' => $node->code,
                ],
                [
                    'outbox_event_id' => $outbox->id,
                    'branch_id' => $node->branch_id,
                    'status' => 'ACKNOWLEDGED',
                    'ack_status' => (string) $ack['ack_status'],
                    'acknowledged_at' => now('UTC'),
                ]
            );

            $processed++;
        }

        if ($request->filled('stream_id') && $request->filled('cursor')) {
            SyncTransportCursor::query()->updateOrCreate(
                [
                    'source_node_id' => (string) config('restaurant-node.node_code', 'NODE-CLOUD-001'),
                    'destination_node_id' => $node->code,
                    'stream_id' => (string) $request->input('stream_id'),
                ],
                [
                    'business_id' => $node->business_id,
                    'branch_id' => $node->branch_id,
                    'ingestion_cursor' => (int) $request->input('cursor'),
                    'application_cursor' => (int) $request->input('cursor'),
                    'last_confirmed_at' => now('UTC'),
                ]
            );
        }

        return response()->json([
            'acknowledged_count' => $processed,
        ]);
    }
}
