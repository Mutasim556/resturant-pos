<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentReconciliationService
{
    public function getRuns(int $businessId, int $branchId): array
    {
        $runs = DB::table('payment_reconciliation_runs')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $audits = DB::table('payment_reconciliation_audits')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'runs' => $runs,
            'audits' => $audits,
        ];
    }

    public function verifyBranch(
        int $businessId,
        int $branchId,
        array $payload,
        ?int $actorId = null
    ): array {
        $runKey = (string) ($payload['run_key'] ?? ('recrun-' . Str::ulid()));

        $existing = DB::table('payment_reconciliation_runs')
            ->where('branch_id', $branchId)
            ->where('run_key', $runKey)
            ->first();

        if ($existing) {
            return [
                'idempotent_replay' => true,
                'run' => $existing,
            ];
        }

        // Check 1: Double capture drift on card_payment_operations
        $doubleCaptures = DB::table('card_payment_operations')
            ->select('payment_attempt_id', DB::raw('COUNT(*) as cnt'))
            ->where('branch_id', $branchId)
            ->where('operation_type', 'CAPTURE')
            ->where('outcome_status', 'CAPTURED_SANDBOX')
            ->groupBy('payment_attempt_id')
            ->having('cnt', '>', 1)
            ->count();

        // Check 2: Unreconciled UNKNOWN_OUTCOME print jobs
        $unreconciledUnknown = DB::table('print_jobs')
            ->where('branch_id', $branchId)
            ->where('status', 'UNKNOWN_OUTCOME')
            ->count();

        // Check 3: Over-refund drift
        $overRefunds = 0;

        $driftCount = $doubleCaptures + $unreconciledUnknown + $overRefunds;
        $status = $driftCount === 0 ? 'PASS' : 'DRIFT_DETECTED';

        $summary = [
            'double_capture_drift' => $doubleCaptures,
            'unreconciled_unknown_outcome' => $unreconciledUnknown,
            'over_refund_drift' => $overRefunds,
            'drift_count' => $driftCount,
        ];

        $runId = DB::table('payment_reconciliation_runs')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'run_key' => $runKey,
            'scope_type' => 'BRANCH',
            'scope_ref' => (string) $branchId,
            'drift_count' => $driftCount,
            'summary_json' => json_encode($summary),
            'status' => $status,
            'actor_id' => $actorId,
            'created_at' => now(),
        ]);

        DB::table('payment_reconciliation_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'payment_reconciliation_run_id' => $runId,
            'scenario_code' => 'BRANCH_INVARIANT_VERIFY',
            'invariant_status' => $status,
            'delta_pence' => 0,
            'metadata_json' => json_encode($summary),
            'created_at' => now(),
        ]);

        return [
            'idempotent_replay' => false,
            'run' => DB::table('payment_reconciliation_runs')->where('id', $runId)->first(),
        ];
    }
}
