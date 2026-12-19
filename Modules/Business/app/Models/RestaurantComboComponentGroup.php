<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantComboComponentGroup extends Model
{
    use HasUlids;

    protected $table = 'restaurant_combo_component_groups';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'is_required' => 'boolean',
        'min_quantity' => 'integer',
        'max_quantity' => 'integer',
        'is_repeatable' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function combo(): BelongsTo
    {
        return $this->belongsTo(RestaurantCombo::class, 'combo_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(RestaurantComboComponentOption::class, 'component_group_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
