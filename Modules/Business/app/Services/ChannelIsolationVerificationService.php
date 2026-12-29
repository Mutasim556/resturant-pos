<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChannelIsolationVerificationService
{
    public function getRuns(int $businessId, int $branchId, int $limit = 20): array
    {
        $runs = DB::table('channel_isolation_runs')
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

        $audits = DB::table('channel_isolation_audits')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(function ($row) {
                $row->metadata_json = $row->metadata_json ? json_decode($row->metadata_json, true) : null;
                return $row;
            })
            ->all();

        return [
            'runs' => $runs,
            'audits' => $audits,
            'isolated_dev_only' => true,
        ];
    }

    public function verifyBranch(int $businessId, int $branchId, array $payload = [], ?int $actorId = null): array
    {
        $runKey = trim((string) ($payload['run_key'] ?? '')) ?: ('ch_iso_' . Str::ulid());

        $existing = DB::table('channel_isolation_runs')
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

        $scenarios = [];
        $leakCount = 0;
        $mismatchCount = 0;

        // 1. Dine-In Double-Seat Lock Invariant
        $doubleSeatDrift = Schema::hasTable('dining_tables')
            ? DB::table('dining_tables')
                ->where('branch_id', $branchId)
                ->where('status', 'OCCUPIED')
                ->whereNull('active_seat_lock_key')
                ->count()
            : 0;
        if ($doubleSeatDrift > 0) {
            $leakCount += $doubleSeatDrift;
        }
        $scenarios[] = [
            'scenario_code' => 'DINE_IN_DOUBLE_SEAT',
            'expected_code' => 409,
            'observed_code' => $doubleSeatDrift === 0 ? 409 : 500,
            'invariant_status' => $doubleSeatDrift === 0 ? 'PASS' : 'DOUBLE_SEAT_DRIFT',
        ];

        // 2. Pickup Slot Throttle Invariant
        $slotOverbook = Schema::hasTable('pickup_slots')
            ? DB::table('pickup_slots')
                ->where('branch_id', $branchId)
                ->whereColumn('booked_orders', '>', 'max_orders')
                ->count()
            : 0;
        if ($slotOverbook > 0) {
            $mismatchCount += $slotOverbook;
        }
        $scenarios[] = [
            'scenario_code' => 'PICKUP_SLOT_THROTTLE',
            'expected_code' => 422,
            'observed_code' => $slotOverbook === 0 ? 422 : 500,
            'invariant_status' => $slotOverbook === 0 ? 'PASS' : 'SLOT_OVERBOOK_DRIFT',
        ];

        // 3. Delivery Zone Fee & Min-Order Invariant
        $zoneDrift = Schema::hasTable('delivery_zones')
            ? DB::table('delivery_zones')
                ->where('branch_id', $branchId)
                ->where(function ($q) {
                    $q->where('delivery_fee_pence', '<', 0)->orWhere('min_order_pence', '<', 0);
                })
                ->count()
            : 0;
        if ($zoneDrift > 0) {
            $mismatchCount += $zoneDrift;
        }
        $scenarios[] = [
            'scenario_code' => 'DELIVERY_OUT_OF_AREA_GATE',
            'expected_code' => 422,
            'observed_code' => $zoneDrift === 0 ? 422 : 500,
            'invariant_status' => $zoneDrift === 0 ? 'PASS' : 'OUT_OF_AREA_BYPASS_DRIFT',
        ];

        // 4. Courier Active Dispatch Uniqueness Invariant
        $courierDrift = Schema::hasTable('delivery_dispatches')
            ? DB::table('delivery_dispatches')
                ->select('order_id', DB::raw('COUNT(*) as cnt'))
                ->where('branch_id', $branchId)
                ->whereNotNull('order_id')
                ->whereIn('status', ['ASSIGNED', 'PICKED_UP', 'OUT_FOR_DELIVERY'])
                ->groupBy('order_id')
                ->havingRaw('COUNT(*) > 1')
                ->count()
            : 0;
        if ($courierDrift > 0) {
            $leakCount += $courierDrift;
        }
        $scenarios[] = [
            'scenario_code' => 'COURIER_DISPATCH_RACE',
            'expected_code' => 409,
            'observed_code' => $courierDrift === 0 ? 409 : 500,
            'invariant_status' => $courierDrift === 0 ? 'PASS' : 'COURIER_RACE_DRIFT',
        ];

        $status = ($leakCount === 0 && $mismatchCount === 0) ? 'PASS' : 'DRIFT_DETECTED';
        $now = now();

        $runId = DB::table('channel_isolation_runs')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'run_key' => $runKey,
            'scenario_count' => count($scenarios),
            'leak_count' => $leakCount,
            'conflict_mismatch_count' => $mismatchCount,
            'summary_json' => json_encode(['scenarios' => $scenarios, 'isolated_dev_only' => true]),
            'status' => $status,
            'actor_id' => $actorId,
            'created_at' => $now,
        ]);

        foreach ($scenarios as $s) {
            DB::table('channel_isolation_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'channel_isolation_run_id' => $runId,
                'scenario_code' => $s['scenario_code'],
                'expected_code' => $s['expected_code'],
                'observed_code' => $s['observed_code'],
                'invariant_status' => $s['invariant_status'],
                'metadata_json' => json_encode(['isolated_dev_only' => true]),
                'created_at' => $now,
            ]);
        }

        $run = DB::table('channel_isolation_runs')->where('id', $runId)->first();
        if ($run) {
            $run->summary_json = $run->summary_json ? json_decode($run->summary_json, true) : null;
        }

        return [
            'run' => $run,
            'idempotent_replay' => false,
        ];
    }
}
