<?php

namespace Modules\Business\Console\Commands;

use Illuminate\Console\Command;
use Modules\Business\Services\OutboxRecoveryService;

class OutboxRecoverCommand extends Command
{
    protected $signature = 'restaurant:outbox-recover';

    protected $description = 'Recover expired transactional outbox claims';

    public function handle(OutboxRecoveryService $recoveryService): int
    {
        $recovered = $recoveryService->recoverExpiredClaims();
        $this->info("Recovered {$recovered} expired outbox claim(s).");

        return self::SUCCESS;
    }
}
