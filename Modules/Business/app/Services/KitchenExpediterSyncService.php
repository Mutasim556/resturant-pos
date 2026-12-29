<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KitchenExpediterSyncService
{
    public function getExpediterBoard(int $businessId, int $branchId): array
    {
        $tasks = DB::table('kitchen_tasks')
            ->where('branch_id', $branchId)
            ->orderBy('order_id')
            ->orderBy('id')
            ->get();

        $orders = $tasks->groupBy('order_id')->map(function ($group, $orderId) use ($branchId) {
            $total = $group->count();
            $done = $group->whereIn('workflow_status', ['DONE', 'READY', 'PACKED_COMPLETE'])->count();
            $recalled = $group->where('workflow_status', 'RECALLED')->count();

            $existingAgg = DB::table('kitchen_order_aggregates')
                ->where('branch_id', $branchId)
                ->where('order_id', (int) $orderId)
                ->first();

            $status = 'NOT_STARTED';
            if ($recalled > 0) {
                $status = 'RECALLED_REWORK';
            } elseif ($existingAgg && $existingAgg->aggregate_status === 'READY_FOR_HANDOFF' && $done === $total) {
                $status = 'READY_FOR_HANDOFF';
            } elseif ($total > 0 && $done === $total) {
                $status = 'ALL_STATIONS_DONE';
            } elseif ($done > 0) {
                $status = 'PARTIAL_READY';
            } elseif ($group->whereIn('workflow_status', ['ACCEPTED', 'PREPARING'])->count() > 0) {
                $status = 'IN_PROGRESS';
            }

            return [
                'order_id' => (int) $orderId,
                'aggregate_status' => $status,
                'total_tasks' => $total,
                'done_tasks' => $done,
                'recalled_tasks' => $recalled,
                'aggregate_version' => (int) ($existingAgg->aggregate_version ?? 1),
                'tasks' => $group->values(),
            ];
        })->values();

        return [
            'orders' => $orders,
        ];
    }

    public function markOrderReady(
        int $businessId,
        int $branchId,
        int $orderId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $operationUlid = (string) ($payload['operation_ulid'] ?? ('exp-' . Str::ulid()));

        return DB::transaction(function () use ($businessId, $branchId, $orderId, $operationUlid, $payload, $actorId, $deviceId) {
            $otherBranch = DB::table('kitchen_tasks')
                ->where('order_id', $orderId)
                ->where('branch_id', '!=', $branchId)
                ->exists();

            if ($otherBranch) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Cross-branch expediter access denied.',
                ], 403));
            }

            $existingOp = DB::table('kitchen_sync_audits')
                ->where('order_id', $orderId)
                ->where('operation_ulid', $operationUlid)
                ->lockForUpdate()
                ->first();

            if ($existingOp) {
                $agg = DB::table('kitchen_order_aggregates')
                    ->where('branch_id', $branchId)
                    ->where('order_id', $orderId)
                    ->first();
                return [
                    'idempotent_replay' => true,
                    'aggregate' => $agg,
                ];
            }

            $tasks = DB::table('kitchen_tasks')
                ->where('branch_id', $branchId)
                ->where('order_id', $orderId)
                ->lockForUpdate()
                ->get();

            if ($tasks->isEmpty()) {
                throw new HttpResponseException(response()->json([
                    'message' => 'No kitchen tasks found for order.',
                ], 404));
            }

            $total = $tasks->count();
            $done = $tasks->whereIn('workflow_status', ['DONE', 'READY', 'PACKED_COMPLETE'])->count();
            $recalled = $tasks->where('workflow_status', 'RECALLED')->count();

            if ($recalled > 0 || $done < $total) {
                throw new HttpResponseException(response()->json([
                    'code' => 'STATIONS_INCOMPLETE',
                    'message' => "Cannot mark order ready: {$done}/{$total} stations done, {$recalled} recalled.",
                ], 422));
            }

            $agg = DB::table('kitchen_order_aggregates')
                ->where('branch_id', $branchId)
                ->where('order_id', $orderId)
                ->lockForUpdate()
                ->first();

            $currentVersion = (int) ($agg->aggregate_version ?? 1);
            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== $currentVersion) {
                throw new HttpResponseException(response()->json([
                    'code' => 'AGGREGATE_VERSION_CONFLICT',
                    'message' => 'Stale expected_version.',
                    'current_version' => $currentVersion,
                ], 409));
            }

            $newVersion = $currentVersion + 1;
            if ($agg) {
                DB::table('kitchen_order_aggregates')->where('id', $agg->id)->update([
                    'aggregate_status' => 'READY_FOR_HANDOFF',
                    'total_tasks' => $total,
                    'done_tasks' => $done,
                    'recalled_tasks' => $recalled,
                    'aggregate_version' => $newVersion,
                    'ready_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('kitchen_order_aggregates')->insert([
                    'ulid' => (string) Str::ulid(),
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'order_id' => $orderId,
                    'aggregate_status' => 'READY_FOR_HANDOFF',
                    'total_tasks' => $total,
                    'done_tasks' => $done,
                    'recalled_tasks' => $recalled,
                    'aggregate_version' => $newVersion,
                    'ready_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('kitchen_sync_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'order_id' => $orderId,
                'kitchen_task_id' => null,
                'operation_ulid' => $operationUlid,
                'event_type' => 'ORDER_READY_FOR_HANDOFF',
                'expected_version' => $currentVersion,
                'server_version' => $newVersion,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['outbox_event' => 'kitchen.order_ready_aggregated.v1']),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'outbox_event' => 'kitchen.order_ready_aggregated.v1',
                'outbox_status' => 'OUTBOX_PENDING',
                'aggregate' => DB::table('kitchen_order_aggregates')
                    ->where('branch_id', $branchId)
                    ->where('order_id', $orderId)
                    ->first(),
            ];
        });
    }
}
