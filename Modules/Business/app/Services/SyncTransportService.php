<?php

namespace Modules\Business\Services;

class SyncTransportService
{
    /**
     * Compute exponential backoff with jitter (base 2s, max 300s).
     */
    public function computeBackoffSeconds(int $attempt): int
    {
        $base = min(300, (int) (2 ** max(1, $attempt)));
        $jitter = random_int(0, max(1, (int) floor($base * 0.2)));

        return min(300, $base + $jitter);
    }
}
