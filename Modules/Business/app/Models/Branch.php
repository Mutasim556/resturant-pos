<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasUlids;

    protected $fillable = [
        'business_id',
        'code',
        'name',
        'display_name',
        'description',
        'email',
        'telephone',
        'secondary_telephone',
        'address_line_1',
        'address_line_2',
        'city',
        'county',
        'postcode',
        'country',
        'timezone',
        'status',
        'is_main_branch',
        'opened_at',
        'archived_at',
        'created_by',
        'updated_by',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'is_main_branch' => 'boolean',
            'opened_at' => 'date',
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function operatingHours(): HasMany
    {
        return $this->hasMany(BranchOperatingHour::class)->orderBy('day_of_week')->orderBy('session_index');
    }

    public function specialHours(): HasMany
    {
        return $this->hasMany(BranchSpecialHour::class)->orderBy('date');
    }

    public function settings(): HasMany
    {
        return $this->hasMany(BranchSetting::class);
    }
}
