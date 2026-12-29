<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KitchenTaskGenerationService
{
    public function getTasksForOrder(int $businessId, int $branchId, int $orderId): array
    {
        $otherBranchExists = DB::table('kitchen_tasks')
            ->where('order_id', $orderId)
            ->where('branch_id', '!=', $branchId)
            ->exists();

        if ($otherBranchExists) {
            throw new HttpResponseException(response()->json([
                'message' => 'Cross-branch kitchen tasks access denied.',
            ], 403));
        }

        $tasks = DB::table('kitchen_tasks')
            ->where('branch_id', $branchId)
            ->where('order_id', $orderId)
            ->orderBy('id')
            ->get();

        $taskIds = $tasks->pluck('id')->all();
        $dependencies = empty($taskIds)
            ? collect()
            : DB::table('kitchen_task_dependencies')->whereIn('kitchen_task_id', $taskIds)->get();

        $audits = DB::table('kitchen_task_generation_audits')
            ->where('order_id', $orderId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'order_id' => $orderId,
            'tasks' => $tasks,
            'dependencies' => $dependencies,
            'audits' => $audits,
        ];
    }

    public function generateForOrder(
        int $businessId,
        int $branchId,
        int $orderId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $sourceStatus = strtoupper(trim((string) ($payload['order_status'] ?? 'ACCEPTED')));
        if (in_array($sourceStatus, ['HELD_DRAFT', 'DRAFT', 'UNPAID_HELD'], true)) {
            throw new HttpResponseException(response()->json([
                'code' => 'HELD_CART_EXCLUDED',
                'message' => 'Held unpaid carts cannot generate kitchen tasks.',
            ], 422));
        }

        $generationKey = (string) ($payload['generation_key'] ?? ('kgen-' . Str::ulid()));
        $lines = (array) ($payload['lines'] ?? []);
        if (empty($lines)) {
            throw new HttpResponseException(response()->json([
                'message' => 'At least one order line is required to generate kitchen tasks.',
            ], 422));
        }

        return DB::transaction(function () use ($businessId, $branchId, $orderId, $generationKey, $lines, $payload, $actorId, $deviceId) {
            $existing = DB::table('kitchen_task_generations')
                ->where('branch_id', $branchId)
                ->where('generation_key', $generationKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $decoded = json_decode((string) $existing->response_json, true) ?? [];
                return array_merge($decoded, ['idempotent_replay' => true]);
            }

            $defaultStationId = (int) (DB::table('kitchen_stations')
                ->where('branch_id', $branchId)
                ->where('active', true)
                ->value('id') ?? 1);

            $createdTaskIds = [];
            $snapshotHash = hash('sha256', json_encode([
                'order_id' => $orderId,
                'generation_key' => $generationKey,
                'lines' => $lines,
            ]));

            foreach ($lines as $idx => $line) {
                $taskUlid = 'tsk_' . Str::ulid();
                $stationId = (int) ($line['kitchen_station_id'] ?? $defaultStationId);
                $qty = max(1, (int) ($line['quantity'] ?? 1));

                $taskId = DB::table('kitchen_tasks')->insertGetId([
                    'ulid' => (string) Str::ulid(),
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'order_id' => $orderId,
                    'kitchen_station_id' => $stationId,
                    'task_ulid' => $taskUlid,
                    'generation_key' => $generationKey,
                    'source_line_ref' => (string) ($line['line_ref'] ?? ('line-' . ($idx + 1))),
                    'quantity' => $qty,
                    'status' => 'QUEUED_DEV',
                    'snapshot_json' => json_encode($line),
                    'snapshot_hash' => $snapshotHash,
                    'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $createdTaskIds[] = $taskId;
            }

            // Create a packing/expedite dependency if >= 2 tasks
            if (count($createdTaskIds) >= 2) {
                $packTaskId = end($createdTaskIds);
                $prepTaskId = reset($createdTaskIds);
                if ($packTaskId !== $prepTaskId) {
                    DB::table('kitchen_task_dependencies')->insert([
                        'ulid' => (string) Str::ulid(),
                        'kitchen_task_id' => $packTaskId,
                        'depends_on_task_id' => $prepTaskId,
                        'dependency_type' => 'PREP_BEFORE_PACK',
                    ]);
                }
            }

            $responsePayload = [
                'order_id' => $orderId,
                'generation_key' => $generationKey,
                'task_count' => count($createdTaskIds),
                'task_ids' => $createdTaskIds,
                'snapshot_hash' => $snapshotHash,
                'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
                'outbox_event' => 'kitchen.tasks_generated.v1',
                'outbox_status' => 'OUTBOX_PENDING',
            ];

            DB::table('kitchen_task_generations')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'order_id' => $orderId,
                'generation_key' => $generationKey,
                'task_count' => count($createdTaskIds),
                'snapshot_hash' => $snapshotHash,
                'response_json' => json_encode($responsePayload),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('kitchen_task_generation_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'order_id' => $orderId,
                'generation_key' => $generationKey,
                'event_type' => 'KITCHEN_TASKS_GENERATED',
                'task_count' => count($createdTaskIds),
                'snapshot_hash' => $snapshotHash,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'created_at' => now(),
            ]);

            return array_merge($responsePayload, ['idempotent_replay' => false]);
        });
    }
}
