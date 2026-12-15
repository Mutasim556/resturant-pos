<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantModifierOption extends Model
{
    use HasUlids;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_ARCHIVED = 'archived';

    public const CLASSIFICATIONS = [
        'flavour',
        'heat_level',
        'sauce',
        'side',
        'extra',
        'removal',
        'other',
    ];

    protected $table = 'restaurant_modifier_options';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'price_pence' => 'integer',
        'max_quantity' => 'integer',
        'is_default' => 'boolean',
        'default_quantity' => 'integer',
        'is_available' => 'boolean',
        'show_on_receipt' => 'boolean',
        'show_on_kitchen' => 'boolean',
        'sort_order' => 'integer',
        'version' => 'integer',
        'archived_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function modifierGroup(): BelongsTo
    {
        return $this->belongsTo(RestaurantModifierGroup::class, 'modifier_group_id');
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(RestaurantModifierOptionOverride::class, 'modifier_option_id');
    }
}
