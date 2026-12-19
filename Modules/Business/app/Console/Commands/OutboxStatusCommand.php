<?php

namespace Modules\Business\Console\Commands;

use Illuminate\Console\Command;
use Modules\Business\Models\SyncOutboxEvent;

class OutboxStatusCommand extends Command
{
    protected $signature = 'restaurant:outbox-status';

    protected $description = 'Display transactional outbox health and event counts';

    public function handle(): int
    {
        $total = SyncOutboxEvent::query()->count();
        $pending = SyncOutboxEvent::query()->where('status', SyncOutboxEvent::STATUS_PENDING)->count();
        $claimed = SyncOutboxEvent::query()->where('status', SyncOutboxEvent::STATUS_CLAIMED)->count();
        $expired = SyncOutboxEvent::query()
            ->where('status', SyncOutboxEvent::STATUS_CLAIMED)
            ->where('lease_expires_at', '<=', now('UTC'))
            ->count();
        $quarantined = SyncOutboxEvent::query()->where('status', SyncOutboxEvent::STATUS_QUARANTINED)->count();

        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Events', $total],
                ['Pending', $pending],
                ['Claimed', $claimed],
                ['Expired Claims', $expired],
                ['Quarantined', $quarantined],
            ]
        );

        return self::SUCCESS;
    }
}
