<?php

namespace Modules\Business\Services;

use Carbon\CarbonInterface;
use Modules\Business\Models\TimeObservation;

class TrustedTimeService
{
    public const WARNING_OFFSET_SECONDS = 30;

    public const CRITICAL_OFFSET_SECONDS = 120;

    public function utcNow(): CarbonInterface
    {
        return now('UTC');
    }

    public function restaurantNow(): CarbonInterface
    {
        return now('Europe/London');
    }

    public function recordObservation(CarbonInterface $localTimestamp, CarbonInterface $remoteTimestamp, ?string $serverNodeId = null): TimeObservation
    {
        $offset = (int) ($localTimestamp->timestamp - $remoteTimestamp->timestamp);
        $absOffset = abs($offset);

        $health = 'healthy';
        if ($absOffset > self::CRITICAL_OFFSET_SECONDS) {
            $health = 'untrusted';
        } elseif ($absOffset > self::WARNING_OFFSET_SECONDS) {
            $health = 'degraded';
        }

        return TimeObservation::query()->create([
            'server_node_id' => $serverNodeId,
            'local_timestamp' => $localTimestamp->copy()->utc(),
            'remote_timestamp' => $remoteTimestamp->copy()->utc(),
            'offset_seconds' => $offset,
            'health_state' => $health,
            'observed_at' => $this->utcNow(),
        ]);
    }

    public function currentHealthState(): string
    {
        $latest = TimeObservation::query()->latest('observed_at')->latest('id')->first();

        return $latest?->health_state ?? 'unknown';
    }

    public function isScheduleEvaluationTrusted(): bool
    {
        return in_array($this->currentHealthState(), ['healthy', 'degraded', 'unknown'], true);
    }
}
