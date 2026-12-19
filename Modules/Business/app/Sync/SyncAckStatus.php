<?php

namespace Modules\Business\Sync;

enum SyncAckStatus: string
{
    case RECEIVED_DURABLY = 'RECEIVED_DURABLY';
    case APPLIED = 'APPLIED';
    case ALREADY_APPLIED = 'ALREADY_APPLIED';
    case PENDING_DEPENDENCY = 'PENDING_DEPENDENCY';
    case RETRY_REQUIRED = 'RETRY_REQUIRED';
    case CONFLICT = 'CONFLICT';
    case REJECTED = 'REJECTED';
    case UNSUPPORTED_SCHEMA = 'UNSUPPORTED_SCHEMA';
}
