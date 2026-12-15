<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class RequestSequence extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = [
        'principal_type',
        'principal_id',
        'credential_generation',
        'last_sequence',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'credential_generation' => 'integer',
            'last_sequence' => 'integer',
            'updated_at' => 'datetime',
        ];
    }
}
