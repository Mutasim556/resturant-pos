<?php

namespace Modules\Business\Console\Commands;

use Illuminate\Console\Command;
use Modules\Business\Models\SyncDestinationDelivery;
use Modules\Business\Models\SyncOutboxEvent;
use Modules\Business\Models\SyncTransportCursor;

class SyncStatusCommand extends Command
{
    protected $signature = 'restaurant:sync-status';

    protected $description = 'Display authenticated sync transport cursors and delivery status';

    public function handle(): int
    {
        $this->table(
            ['Metric', 'Value'],
            [
                ['Pending Outbox Events', SyncOutboxEvent::query()->where('status', SyncOutboxEvent::STATUS_PENDING)->count()],
                ['Acknowledged Outbox Events', SyncOutboxEvent::query()->where('status', SyncOutboxEvent::STATUS_ACKNOWLEDGED)->count()],
                ['Destination Deliveries', SyncDestinationDelivery::query()->count()],
                ['Active Transport Cursors', SyncTransportCursor::query()->count()],
            ]
        );

        return self::SUCCESS;
    }
}
