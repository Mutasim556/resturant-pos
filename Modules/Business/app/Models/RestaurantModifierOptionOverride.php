<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantModifierOptionOverride extends Model
{
    use HasUlids;

    protected $table = 'restaurant_modifier_option_overrides';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'price_pence_override' => 'integer',
        'is_available_override' => 'boolean',
        'is_default_override' => 'boolean',
    ];

    public function option(): BelongsTo
    {
        return $this->belongsTo(RestaurantModifierOption::class, 'modifier_option_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(RestaurantProduct::class, 'product_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(RestaurantProductVariant::class, 'variant_id');
    }
}
