<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KitchenWorkflowService
{
    private const ALLOWED_TRANSITIONS = [
        'NEW' => ['ACCEPTED'],
        'ACCEPTED' => ['PREPARING'],
        'PREPARING' => ['BLOCKED', 'DONE'],
        'BLOCKED' => ['PREPARING', 'CANCELLED'],
        'DONE' => ['READY', 'RECALLED'],
        'READY' => ['RECALLED', 'PACKED_COMPLETE'],
        'RECALLED' => ['PREPARING', 'DONE'],
    ];

    public function getWorkflow(int $businessId, int $branchId): array
    {
        $tasks = DB::table('kitchen_tasks')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $audits = DB::table('kitchen_task_workflow_audits')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'tasks' => $tasks,
            'audits' => $audits,
        ];
    }

    public function transition(
        int $businessId,
        int $branchId,
        string $taskIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $toStatus = strtoupper(trim((string) ($payload['to_status'] ?? '')));
        $operationUlid = (string) ($payload['operation_ulid'] ?? ('kwf-' . Str::ulid()));

        return DB::transaction(function () use ($businessId, $branchId, $taskIdentifier, $toStatus, $operationUlid, $payload, $actorId, $deviceId) {
            $existingOp = DB::table('kitchen_task_workflow_audits')
                ->where('branch_id', $branchId)
                ->where('operation_ulid', $operationUlid)
                ->lockForUpdate()
                ->first();

            $task = $this->lockTask($branchId, $taskIdentifier);

            if ($existingOp) {
                return [
                    'idempotent_replay' => true,
                    'task' => $task,
                ];
            }

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $task->task_version) {
                throw new HttpResponseException(response()->json([
                    'code' => 'TASK_VERSION_CONFLICT',
                    'message' => 'Stale expected_version.',
                    'current_version' => (int) $task->task_version,
                ], 409));
            }

            $fromStatus = (string) ($task->workflow_status ?? 'NEW');
            $allowed = self::ALLOWED_TRANSITIONS[$fromStatus] ?? [];
            if (! in_array($toStatus, $allowed, true)) {
                throw new HttpResponseException(response()->json([
                    'code' => 'ILLEGAL_KDS_TRANSITION',
                    'message' => "Illegal KDS transition from '{$fromStatus}' to '{$toStatus}'.",
                ], 422));
            }

            if (in_array($toStatus, ['READY', 'PACKED_COMPLETE'], true)) {
                $incompleteDeps = DB::table('kitchen_task_dependencies')
                    ->join('kitchen_tasks as dep', 'dep.id', '=', 'kitchen_task_dependencies.depends_on_task_id')
                    ->where('kitchen_task_dependencies.kitchen_task_id', $task->id)
                    ->whereNotIn('dep.workflow_status', ['DONE', 'READY', 'PACKED_COMPLETE'])
                    ->count();

                if ($incompleteDeps > 0) {
                    throw new HttpResponseException(response()->json([
                        'code' => 'DEPENDENCY_NOT_DONE',
                        'message' => 'Upstream dependency tasks must be DONE before marking READY or PACKED_COMPLETE.',
                    ], 422));
                }
            }

            $fromVersion = (int) $task->task_version;
            $toVersion = $fromVersion + 1;

            DB::table('kitchen_tasks')->where('id', $task->id)->update([
                'workflow_status' => $toStatus,
                'task_version' => $toVersion,
                'packed_at' => $toStatus === 'PACKED_COMPLETE' ? now() : $task->packed_at,
                'updated_at' => now(),
            ]);

            DB::table('kitchen_task_workflow_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'kitchen_task_id' => $task->id,
                'operation_ulid' => $operationUlid,
                'event_type' => 'TASK_TRANSITIONED',
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'from_version' => $fromVersion,
                'to_version' => $toVersion,
                'completed_quantity' => (int) $task->completed_quantity,
                'reason_code' => $payload['reason_code'] ?? null,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'outbox_event' => 'kitchen.task_transitioned.v1',
                'task' => DB::table('kitchen_tasks')->where('id', $task->id)->first(),
            ];
        });
    }

    public function updateItemCompletion(
        int $businessId,
        int $branchId,
        string $taskIdentifier,
        int $completedQuantity
    ): array {
        return DB::transaction(function () use ($branchId, $taskIdentifier, $completedQuantity) {
            $task = $this->lockTask($branchId, $taskIdentifier);

            if ($completedQuantity < 0 || $completedQuantity > (int) $task->quantity) {
                throw new HttpResponseException(response()->json([
                    'code' => 'QUANTITY_OVERFLOW',
                    'message' => "completed_quantity ({$completedQuantity}) must be between 0 and {$task->quantity}.",
                ], 422));
            }

            DB::table('kitchen_tasks')->where('id', $task->id)->update([
                'completed_quantity' => $completedQuantity,
                'updated_at' => now(),
            ]);

            return [
                'task' => DB::table('kitchen_tasks')->where('id', $task->id)->first(),
            ];
        });
    }

    public function recall(
        int $businessId,
        int $branchId,
        string $taskIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        $reasonNote = trim((string) ($payload['reason_note'] ?? ''));

        if ($reasonCode === '' || $reasonNote === '') {
            throw new HttpResponseException(response()->json([
                'code' => 'REASON_REQUIRED',
                'message' => 'Both reason_code and reason_note are required to recall a task.',
            ], 422));
        }

        $operationUlid = (string) ($payload['operation_ulid'] ?? ('rec-' . Str::ulid()));

        return DB::transaction(function () use ($businessId, $branchId, $taskIdentifier, $reasonCode, $operationUlid, $payload, $actorId, $deviceId) {
            $task = $this->lockTask($branchId, $taskIdentifier);

            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $task->task_version) {
                throw new HttpResponseException(response()->json([
                    'code' => 'TASK_VERSION_CONFLICT',
                    'message' => 'Stale expected_version.',
                ], 409));
            }

            $fromStatus = (string) $task->workflow_status;
            $fromVersion = (int) $task->task_version;
            $toVersion = $fromVersion + 1;

            DB::table('kitchen_tasks')->where('id', $task->id)->update([
                'workflow_status' => 'RECALLED',
                'recall_count' => (int) $task->recall_count + 1,
                'task_version' => $toVersion,
                'recalled_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('kitchen_task_workflow_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'kitchen_task_id' => $task->id,
                'operation_ulid' => $operationUlid,
                'event_type' => 'TASK_RECALLED',
                'from_status' => $fromStatus,
                'to_status' => 'RECALLED',
                'from_version' => $fromVersion,
                'to_version' => $toVersion,
                'completed_quantity' => (int) $task->completed_quantity,
                'reason_code' => $reasonCode,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'created_at' => now(),
            ]);

            return [
                'task' => DB::table('kitchen_tasks')->where('id', $task->id)->first(),
            ];
        });
    }

    private function lockTask(int $branchId, string $taskIdentifier): object
    {
        $query = DB::table('kitchen_tasks');
        if (is_numeric($taskIdentifier)) {
            $query->where('id', (int) $taskIdentifier);
        } else {
            $query->where('task_ulid', $taskIdentifier);
        }

        $task = $query->lockForUpdate()->first();
        if (! $task) {
            throw new HttpResponseException(response()->json([
                'message' => 'Kitchen task not found.',
            ], 404));
        }

        if ((int) $task->branch_id !== $branchId) {
            throw new HttpResponseException(response()->json([
                'message' => 'Cross-branch kitchen task access denied.',
            ], 403));
        }

        return $task;
    }
}
