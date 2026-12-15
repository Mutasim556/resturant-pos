<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class SyncConflict extends Model
{
    protected $table = 'sync_conflicts';

    protected $guarded = ['id'];

    protected $casts = [
        'incoming_version' => 'integer',
        'current_version' => 'integer',
        'metadata' => 'array',
        'detected_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];
}
