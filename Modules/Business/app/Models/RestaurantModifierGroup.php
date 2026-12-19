<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RestaurantModifierGroup extends Model
{
    use HasUlids;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'restaurant_modifier_groups';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'minimum_selections' => 'integer',
        'maximum_selections' => 'integer',
        'allow_repeat' => 'boolean',
        'sort_order' => 'integer',
        'version' => 'integer',
        'archived_at' => 'datetime',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            RestaurantProduct::class,
            'restaurant_product_modifier_groups',
            'modifier_group_id',
            'product_id'
        )->withPivot('sort_order')->withTimestamps();
    }

    public function options(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RestaurantModifierOption::class, 'modifier_group_id')
            ->orderBy('sort_order')
            ->orderBy('name');
    }
}
