<?php

namespace Modules\Business\Sync;

enum SyncDirection: string
{
    case CLOUD_TO_BRANCH = 'cloud_to_branch';
    case BRANCH_TO_CLOUD = 'branch_to_cloud';
}
