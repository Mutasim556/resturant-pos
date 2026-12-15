<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class ConfigSnapshot extends Model
{
    public const STATUS_PUBLISHED = 'PUBLISHED';
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_SUPERSEDED = 'SUPERSEDED';
    public const STATUS_REVOKED = 'REVOKED';

    protected $table = 'config_snapshots';

    protected $guarded = ['id'];

    protected $casts = [
        'version' => 'integer',
        'payload' => 'array',
        'published_at' => 'datetime',
        'activated_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];
}
