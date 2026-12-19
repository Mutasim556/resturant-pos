<?php

namespace Modules\Business\Console\Commands;

use Illuminate\Console\Command;
use Modules\Business\Models\SyncInboxEvent;

class InboxRecoverCommand extends Command
{
    protected $signature = 'restaurant:inbox-recover';

    protected $description = 'Recover expired persistent inbox processing claims';

    public function handle(): int
    {
        $recovered = SyncInboxEvent::query()
            ->where('status', SyncInboxEvent::STATUS_PROCESSING)
            ->where('lease_expires_at', '<=', now('UTC'))
            ->update([
                'status' => SyncInboxEvent::STATUS_RETRY_SCHEDULED,
                'claimed_by' => null,
                'claim_token' => null,
                'lease_expires_at' => null,
                'updated_at' => now('UTC'),
            ]);

        $this->info("Recovered {$recovered} expired inbox claim(s).");

        return self::SUCCESS;
    }
}
