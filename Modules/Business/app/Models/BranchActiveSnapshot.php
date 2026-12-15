<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class BranchActiveSnapshot extends Model
{
    protected $table = 'branch_active_snapshots';

    protected $primaryKey = 'branch_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'active_version' => 'integer',
        'activated_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
