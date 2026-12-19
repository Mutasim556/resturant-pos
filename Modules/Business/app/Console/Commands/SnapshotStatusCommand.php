<?php

namespace Modules\Business\Console\Commands;

use Illuminate\Console\Command;
use Modules\Business\Models\BranchActiveSnapshot;
use Modules\Business\Models\ConfigSnapshot;

class SnapshotStatusCommand extends Command
{
    protected $signature = 'restaurant:snapshot-status';

    protected $description = 'Display configuration snapshot and active branch version status';

    public function handle(): int
    {
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Snapshots', ConfigSnapshot::query()->count()],
                ['Active Snapshots', ConfigSnapshot::query()->where('status', ConfigSnapshot::STATUS_ACTIVE)->count()],
                ['Revoked Snapshots', ConfigSnapshot::query()->where('status', ConfigSnapshot::STATUS_REVOKED)->count()],
                ['Branches With Active Snapshot', BranchActiveSnapshot::query()->count()],
            ]
        );

        return self::SUCCESS;
    }
}
