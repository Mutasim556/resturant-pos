<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Business\Services\TrustedTimeService;

class RestaurantTrustCheckCommand extends Command
{
    protected $signature = 'restaurant:trust-check';

    protected $description = 'Inspect trusted server time, timezone, and clock-health state';

    public function handle(TrustedTimeService $time): int
    {
        $utc = $time->utcNow()->toIso8601String();
        $london = $time->restaurantNow()->toIso8601String();
        $health = $time->currentHealthState();

        $this->info("UTC Time: {$utc}");
        $this->info("Europe/London Time: {$london}");
        $this->line("Time Health State: {$health}");

        return $health === 'untrusted' ? self::FAILURE : self::SUCCESS;
    }
}
