<?php

namespace Modules\Business\Console\Commands;

use Illuminate\Console\Command;
use Modules\Business\Models\SyncConflict;
use Modules\Business\Models\SyncInboxEvent;

class InboxStatusCommand extends Command
{
    protected $signature = 'restaurant:inbox-status';

    protected $description = 'Display persistent inbox health, deduplication, and conflict counts';

    public function handle(): int
    {
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Incoming Events', SyncInboxEvent::query()->count()],
                ['Applied', SyncInboxEvent::query()->where('status', SyncInboxEvent::STATUS_APPLIED)->count()],
                ['Pending Dependency', SyncInboxEvent::query()->where('status', SyncInboxEvent::STATUS_PENDING_DEPENDENCY)->count()],
                ['Open Conflicts', SyncConflict::query()->where('status', 'OPEN')->count()],
                ['Quarantined', SyncInboxEvent::query()->where('status', SyncInboxEvent::STATUS_QUARANTINED)->count()],
            ]
        );

        return self::SUCCESS;
    }
}
