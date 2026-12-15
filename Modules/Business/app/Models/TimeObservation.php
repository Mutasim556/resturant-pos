<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class TimeObservation extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = [
        'server_node_id',
        'local_timestamp',
        'remote_timestamp',
        'offset_seconds',
        'health_state',
        'observed_at',
    ];

    protected function casts(): array
    {
        return [
            'local_timestamp' => 'datetime',
            'remote_timestamp' => 'datetime',
            'offset_seconds' => 'integer',
            'observed_at' => 'datetime',
        ];
    }
}
