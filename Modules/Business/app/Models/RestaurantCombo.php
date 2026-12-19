<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantCombo extends Model
{
    use HasUlids;

    public const TYPE_FIXED_COMBO = 'fixed_combo';
    public const TYPE_MEAL_UPGRADE = 'meal_upgrade';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'restaurant_combos';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'price_pence' => 'integer',
        'sort_order' => 'integer',
        'version' => 'integer',
        'archived_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function componentGroups(): HasMany
    {
        return $this->hasMany(RestaurantComboComponentGroup::class, 'combo_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(RestaurantComboAssignment::class, 'combo_id')
            ->orderBy('sort_order');
    }

    public function servingSizes(): HasMany
    {
        return $this->hasMany(RestaurantComboServingSize::class, 'combo_id')
            ->orderBy('sort_order')
            ->orderBy('min_people');
    }
}
