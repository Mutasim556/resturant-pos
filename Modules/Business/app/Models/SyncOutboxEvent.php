<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class SyncOutboxEvent extends Model
{
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_CLAIMED = 'CLAIMED';
    public const STATUS_RETRY_SCHEDULED = 'RETRY_SCHEDULED';
    public const STATUS_ACKNOWLEDGED = 'ACKNOWLEDGED';
    public const STATUS_QUARANTINED = 'QUARANTINED';

    protected $table = 'sync_outbox_events';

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
        'next_attempt_at' => 'datetime',
        'claimed_at' => 'datetime',
        'lease_expires_at' => 'datetime',
        'last_attempt_at' => 'datetime',
        'acknowledged_at' => 'datetime',
    ];
}
