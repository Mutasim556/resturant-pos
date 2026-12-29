<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KitchenWaitTimeService
{
    public function estimate(
        int $businessId,
        int $branchId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $channel = strtoupper(trim((string) ($payload['channel'] ?? 'TAKEAWAY')));
        $batchSize = (int) ($payload['batch_size'] ?? 4);
        $parallelSlots = (int) ($payload['parallel_slots'] ?? 2);
        $zeroCapacityWarning = false;

        if ($batchSize <= 0 || $parallelSlots <= 0) {
            $zeroCapacityWarning = true;
            $batchSize = max(1, $batchSize);
            $parallelSlots = max(1, $parallelSlots);
        }

        $backlogCount = DB::table('kitchen_tasks')
            ->where('branch_id', $branchId)
            ->whereIn('workflow_status', ['NEW', 'ACCEPTED', 'PREPARING', 'RECALLED', 'RECALLED_REWORK'])
            ->count();

        $criticalPathSeconds = (int) ($payload['critical_path_seconds'] ?? 600); // 10m illustrative default
        $effectiveCapacity = $batchSize * $parallelSlots;
        $backlogDelaySeconds = (int) ceil($backlogCount / $effectiveCapacity) * 180;

        $channelMultiplier = match ($channel) {
            'DELIVERY' => 1.15,
            'DINE_IN' => 1.0,
            default => 1.05,
        };

        $baseSeconds = (int) round(($criticalPathSeconds + $backlogDelaySeconds) * $channelMultiplier);
        $minSeconds = max(60, $baseSeconds - 60);
        $maxSeconds = $baseSeconds + 300;

        $minMins = (int) floor($minSeconds / 60);
        $maxMins = (int) ceil($maxSeconds / 60);
        $displayRange = "{$minMins}–{$maxMins} mins";

        $breakdown = [
            'critical_path_seconds' => $criticalPathSeconds,
            'backlog_task_count' => $backlogCount,
            'backlog_delay_seconds' => $backlogDelaySeconds,
            'channel' => $channel,
            'channel_multiplier' => $channelMultiplier,
            'zero_capacity_warning' => $zeroCapacityWarning,
            'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
            'precision_claim_allowed' => false,
        ];

        $ulid = (string) Str::ulid();
        DB::table('kitchen_wait_time_estimates')->insert([
            'ulid' => $ulid,
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'order_id' => $payload['order_id'] ?? null,
            'channel' => $channel,
            'backlog_task_count' => $backlogCount,
            'min_seconds' => $minSeconds,
            'max_seconds' => $maxSeconds,
            'critical_path_seconds' => $criticalPathSeconds,
            'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
            'breakdown_json' => json_encode($breakdown),
            'computed_at' => now(),
            'actor_id' => $actorId,
            'device_id' => $deviceId,
        ]);

        return [
            'estimate_ulid' => $ulid,
            'min_seconds' => $minSeconds,
            'max_seconds' => $maxSeconds,
            'display_range' => $displayRange,
            'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
            'precision_claim_allowed' => false,
            'breakdown' => $breakdown,
        ];
    }

    public function history(int $businessId, int $branchId): array
    {
        $estimates = DB::table('kitchen_wait_time_estimates')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'estimates' => $estimates,
        ];
    }
}
