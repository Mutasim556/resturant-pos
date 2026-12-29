<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class KitchenStressVerificationService
{
    public function getRuns(int $businessId, int $branchId, int $limit = 20): array
    {
        if (! Schema::hasTable('kitchen_stress_runs')) {
            return ['runs' => [], 'audits' => []];
        }

        $runs = DB::table('kitchen_stress_runs')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(max(1, min(100, $limit)))
            ->get()
            ->map(function ($row) {
                $row->summary_json = $row->summary_json ? json_decode($row->summary_json, true) : null;
                return $row;
            })
            ->all();

        $audits = Schema::hasTable('kitchen_stress_audits')
            ? DB::table('kitchen_stress_audits')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->map(function ($row) {
                    $row->details_json = $row->details_json ? json_decode($row->details_json, true) : null;
                    return $row;
                })
                ->all()
            : [];

        return [
            'runs' => $runs,
            'audits' => $audits,
        ];
    }

    public function verifyBranch(int $businessId, int $branchId, array $payload = [], ?int $actorId = null): array
    {
        $runKey = trim((string) ($payload['run_key'] ?? ''));
        if ($runKey === '') {
            $runKey = 'stress_' . Str::ulid();
        }
        $scenarioCode = trim((string) ($payload['scenario_code'] ?? 'FULL_INVARIANTS')) ?: 'FULL_INVARIANTS';

        $existing = DB::table('kitchen_stress_runs')
            ->where('branch_id', $branchId)
            ->where('run_key', $runKey)
            ->first();

        if ($existing) {
            $existing->summary_json = $existing->summary_json ? json_decode($existing->summary_json, true) : null;
            return [
                'run' => $existing,
                'idempotent_replay' => true,
            ];
        }

        $ordersChecked = 0;
        $lostTicketCount = 0;
        if (Schema::hasTable('orders') && Schema::hasTable('kitchen_tasks')) {
            $activeKitchenOrders = DB::table('orders')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->whereIn('kitchen_status', ['QUEUED', 'SENT', 'IN_PROGRESS', 'PREPARING', 'READY'])
                ->whereNotIn('status', ['VOIDED', 'CANCELLED'])
                ->pluck('id');

            $ordersChecked = $activeKitchenOrders->count();
            if ($ordersChecked > 0) {
                $ordersWithTasks = DB::table('kitchen_tasks')
                    ->where('branch_id', $branchId)
                    ->whereIn('order_id', $activeKitchenOrders)
                    ->distinct()
                    ->pluck('order_id');

                $lostTicketCount = $activeKitchenOrders->diff($ordersWithTasks)->count();
            }
        }

        $tasksChecked = 0;
        $duplicateTaskCount = 0;
        $ghostVoidedCount = 0;
        if (Schema::hasTable('kitchen_tasks')) {
            $tasksChecked = DB::table('kitchen_tasks')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->count();

            $duplicateGroups = DB::table('kitchen_tasks')
                ->select('order_id', 'source_line_ref', 'kitchen_station_id', DB::raw('COUNT(*) as cnt'))
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->whereNotNull('source_line_ref')
                ->groupBy('order_id', 'source_line_ref', 'kitchen_station_id')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicateGroups as $grp) {
                $duplicateTaskCount += max(0, ((int) $grp->cnt) - 1);
            }

            if (Schema::hasTable('orders')) {
                $ghostVoidedCount = DB::table('kitchen_tasks as kt')
                    ->join('orders as o', 'o.id', '=', 'kt.order_id')
                    ->where('kt.business_id', $businessId)
                    ->where('kt.branch_id', $branchId)
                    ->whereIn('o.status', ['VOIDED', 'CANCELLED'])
                    ->whereNotIn('kt.status', ['CANCELLED', 'VOIDED', 'COMPLETED'])
                    ->count();
            }
        }

        $corruptEtaCount = 0;
        if (Schema::hasTable('kitchen_wait_time_estimates')) {
            $corruptEtaCount = DB::table('kitchen_wait_time_estimates')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where(function ($q) {
                    $q->where('min_seconds', '<', 0)
                        ->orWhereColumn('max_seconds', '<', 'min_seconds');
                })
                ->count();
        }

        $status = ($lostTicketCount === 0 && $duplicateTaskCount === 0 && $corruptEtaCount === 0 && $ghostVoidedCount === 0)
            ? 'PASS'
            : 'DRIFT_DETECTED';

        $summary = [
            'scenario_code' => $scenarioCode,
            'orders_checked' => $ordersChecked,
            'tasks_checked' => $tasksChecked,
            'lost_ticket_count' => $lostTicketCount,
            'duplicate_task_count' => $duplicateTaskCount,
            'corrupt_eta_count' => $corruptEtaCount,
            'ghost_voided_count' => $ghostVoidedCount,
            'isolated_dev_only' => true,
        ];

        $now = now();
        $runId = DB::table('kitchen_stress_runs')->insertGetId([
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'run_key' => $runKey,
            'scenario_code' => $scenarioCode,
            'status' => $status,
            'orders_checked' => $ordersChecked,
            'tasks_checked' => $tasksChecked,
            'lost_ticket_count' => $lostTicketCount,
            'duplicate_task_count' => $duplicateTaskCount,
            'corrupt_eta_count' => $corruptEtaCount,
            'summary_json' => json_encode($summary),
            'triggered_by' => $actorId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (Schema::hasTable('kitchen_stress_audits')) {
            DB::table('kitchen_stress_audits')->insert([
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'run_id' => $runId,
                'event_type' => 'STRESS_VERIFICATION_' . $status,
                'severity' => $status === 'PASS' ? 'INFO' : 'ERROR',
                'details_json' => json_encode($summary),
                'actor_id' => $actorId,
                'created_at' => $now,
            ]);
        }

        $run = DB::table('kitchen_stress_runs')->where('id', $runId)->first();
        if ($run) {
            $run->summary_json = $run->summary_json ? json_decode($run->summary_json, true) : null;
        }

        return [
            'run' => $run,
            'idempotent_replay' => false,
        ];
    }
}
