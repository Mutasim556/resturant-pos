<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class SyncDestinationDelivery extends Model
{
    protected $table = 'sync_destination_deliveries';

    protected $guarded = ['id'];

    protected $casts = [
        'outbox_event_id' => 'integer',
        'acknowledged_at' => 'datetime',
    ];
}
