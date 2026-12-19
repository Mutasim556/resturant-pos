<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class SyncStreamCheckpoint extends Model
{
    protected $table = 'sync_stream_checkpoints';

    protected $primaryKey = 'stream_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'last_applied_sequence' => 'integer',
        'updated_at' => 'datetime',
    ];
}
