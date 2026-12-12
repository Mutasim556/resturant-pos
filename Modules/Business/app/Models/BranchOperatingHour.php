<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchOperatingHour extends Model
{
    use HasUlids;

    protected $fillable = [
        'branch_id',
        'day_of_week',
        'is_closed',
        'is_24_hours',
        'open_time',
        'close_time',
        'crosses_midnight',
        'session_index',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_closed' => 'boolean',
            'is_24_hours' => 'boolean',
            'crosses_midnight' => 'boolean',
            'session_index' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
