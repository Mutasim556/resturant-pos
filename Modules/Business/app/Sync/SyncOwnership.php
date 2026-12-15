<?php

namespace Modules\Business\Sync;

enum SyncOwnership: string
{
    case CLOUD_OWNED = 'cloud_owned';
    case BRANCH_OWNED = 'branch_owned';
    case DEVICE_OWNED = 'device_owned';
    case LOCAL_ONLY = 'local_only';
    case NOT_SYNCHRONISED = 'not_synchronised';
}
