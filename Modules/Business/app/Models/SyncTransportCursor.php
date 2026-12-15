<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class SyncTransportCursor extends Model
{
    protected $table = 'sync_transport_cursors';

    protected $guarded = ['id'];

    protected $casts = [
        'cursor_version' => 'integer',
        'ingestion_cursor' => 'integer',
        'application_cursor' => 'integer',
        'last_confirmed_at' => 'datetime',
        'version' => 'integer',
    ];
}
