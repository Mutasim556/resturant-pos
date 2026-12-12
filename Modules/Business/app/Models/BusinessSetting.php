<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessSetting extends Model
{
    use HasUlids;

    protected $fillable = [
        'business_id',
        'key',
        'value',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
