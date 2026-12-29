<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KitchenQueuePriorityService
{
    private const CHANNEL_WEIGHTS = [
        'DINE_IN' => 20,
        'TAKEAWAY' => 10,
        'DELIVERY' => 5,
        'PHONE' => 5,
    ];

    public function getOrderedQueue(
        int $businessId,
        int $branchId,
        ?int $stationId = null,
        int $starvationThresholdSeconds = 600
    ): array {
        $query = DB::table('kitchen_tasks')
            ->where('branch_id', $branchId)
            ->whereNotIn('workflow_status', ['PACKED_COMPLETE', 'CANCELLED']);

        if ($stationId !== null) {
            $query->where('kitchen_station_id', $stationId);
        }

        $nowTs = now()->timestamp;
        $scored = $query->get()->map(function ($t) use ($nowTs, $starvationThresholdSeconds) {
            $snap = json_decode((string) ($t->snapshot_json ?? '{}'), true) ?? [];
            $channel = strtoupper((string) ($snap['channel'] ?? 'TAKEAWAY'));
            $createdTs = $t->created_at ? strtotime((string) $t->created_at) : $nowTs;
            $ageSec = max(0, $nowTs - $createdTs);

            $fifoScore = $ageSec;
            $channelWeight = self::CHANNEL_WEIGHTS[$channel] ?? 10;
            $starvationBoost = $ageSec >= $starvationThresholdSeconds ? 1000 : 0;
            $manualOffset = (int) ($t->manual_priority_offset ?? 0);
            $totalScore = $fifoScore + $channelWeight + $starvationBoost + $manualOffset;

            $flags = [];
            if ($starvationBoost > 0) {
                $flags[] = 'STARVATION_BOOST';
            }
            if ((bool) ($t->is_expedited ?? false)) {
                $flags[] = 'MANUAL_EXPEDITE';
            }

            return [
                'id' => (int) $t->id,
                'task_ulid' => $t->task_ulid,
                'order_id' => (int) $t->order_id,
                'channel' => $channel,
                'workflow_status' => $t->workflow_status ?? 'NEW',
                'priority_version' => (int) ($t->priority_version ?? 1),
                'flags' => $flags,
                'score_breakdown' => [
                    'fifo_score' => $fifoScore,
                    'channel_weight' => $channelWeight,
                    'starvation_boost' => $starvationBoost,
                    'manual_offset' => $manualOffset,
                    'total_score' => $totalScore,
                    'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
                ],
                'total_score' => $totalScore,
            ];
        })->sort(function ($a, $b) {
            if ($a['total_score'] !== $b['total_score']) {
                return $b['total_score'] <=> $a['total_score'];
            }
            return strcmp($a['task_ulid'], $b['task_ulid']);
        })->values()->all();

        $hasExpediteAbove = false;
        foreach ($scored as $idx => &$item) {
            $item['score_breakdown']['rank_position'] = $idx + 1;
            if (in_array('MANUAL_EXPEDITE', $item['flags'], true)) {
                $hasExpediteAbove = true;
            } elseif ($hasExpediteAbove) {
                $item['flags'][] = 'DEPRIORITISED_BY_OVERRIDE';
            }
        }

        return [
            'queue' => $scored,
        ];
    }

    public function priorityOverride(
        int $businessId,
        int $branchId,
        string $taskIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        if (empty($payload['supervisor_id'])) {
            throw new HttpResponseException(response()->json([
                'code' => 'SUPERVISOR_REQUIRED',
                'message' => 'Supervisor or expediter authorisation is required for manual priority override.',
            ], 403));
        }

        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        $reasonNote = trim((string) ($payload['reason_note'] ?? ''));
        if ($reasonCode === '' || $reasonNote === '') {
            throw new HttpResponseException(response()->json([
                'code' => 'REASON_REQUIRED',
                'message' => 'Both reason_code and reason_note are required.',
            ], 422));
        }

        $operationUlid = (string) ($payload['operation_ulid'] ?? ('prio-' . Str::ulid()));
        $newOffset = (int) ($payload['manual_priority_offset'] ?? 500);

        return DB::transaction(function () use ($businessId, $branchId, $taskIdentifier, $operationUlid, $newOffset, $reasonCode, $reasonNote, $payload, $actorId, $deviceId) {
            $existingOp = DB::table('kitchen_queue_priority_audits')
                ->where('branch_id', $branchId)
                ->where('operation_ulid', $operationUlid)
                ->lockForUpdate()
                ->first();

            $query = DB::table('kitchen_tasks');
            if (is_numeric($taskIdentifier)) {
                $query->where('id', (int) $taskIdentifier);
            } else {
                $query->where('task_ulid', $taskIdentifier);
            }
            $task = $query->lockForUpdate()->first();

            if (! $task) {
                throw new HttpResponseException(response()->json(['message' => 'Kitchen task not found.'], 404));
            }
            if ((int) $task->branch_id !== $branchId) {
                throw new HttpResponseException(response()->json(['message' => 'Cross-branch priority override denied.'], 403));
            }

            if ($existingOp) {
                return ['idempotent_replay' => true, 'task' => $task];
            }

            $currentVersion = (int) ($task->priority_version ?? 1);
            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== $currentVersion) {
                throw new HttpResponseException(response()->json([
                    'code' => 'PRIORITY_VERSION_CONFLICT',
                    'message' => 'Stale expected_version.',
                    'current_version' => $currentVersion,
                ], 409));
            }

            $fromOffset = (int) ($task->manual_priority_offset ?? 0);
            DB::table('kitchen_tasks')->where('id', $task->id)->update([
                'manual_priority_offset' => $newOffset,
                'is_expedited' => $newOffset > 0,
                'priority_reason_code' => $reasonCode,
                'priority_version' => $currentVersion + 1,
                'updated_at' => now(),
            ]);

            DB::table('kitchen_queue_priority_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'kitchen_task_id' => $task->id,
                'operation_ulid' => $operationUlid,
                'event_type' => 'MANUAL_PRIORITY_OVERRIDE',
                'from_offset' => $fromOffset,
                'to_offset' => $newOffset,
                'reason_code' => $reasonCode,
                'reason_note' => $reasonNote,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['supervisor_id' => (int) $payload['supervisor_id']]),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'task' => DB::table('kitchen_tasks')->where('id', $task->id)->first(),
            ];
        });
    }
}
