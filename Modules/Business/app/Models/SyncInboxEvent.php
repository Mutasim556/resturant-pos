<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class SyncInboxEvent extends Model
{
    public const STATUS_RECEIVED = 'RECEIVED';
    public const STATUS_PENDING_DEPENDENCY = 'PENDING_DEPENDENCY';
    public const STATUS_PENDING_ORDER = 'PENDING_ORDER';
    public const STATUS_PROCESSING = 'PROCESSING';
    public const STATUS_APPLIED = 'APPLIED';
    public const STATUS_RETRY_SCHEDULED = 'RETRY_SCHEDULED';
    public const STATUS_CONFLICT = 'CONFLICT';
    public const STATUS_QUARANTINED = 'QUARANTINED';
    public const STATUS_REJECTED = 'REJECTED';

    protected $table = 'sync_inbox_events';

    protected $guarded = ['id'];

    protected $casts = [
        'envelope_version' => 'integer',
        'payload_schema_version' => 'integer',
        'stream_sequence' => 'integer',
        'aggregate_version' => 'integer',
        'previous_version' => 'integer',
        'attempt_count' => 'integer',
        'dependencies' => 'array',
        'payload' => 'array',
        'occurred_at' => 'datetime',
        'recorded_at' => 'datetime',
        'received_at' => 'datetime',
        'applied_at' => 'datetime',
        'next_attempt_at' => 'datetime',
        'lease_expires_at' => 'datetime',
    ];
}
