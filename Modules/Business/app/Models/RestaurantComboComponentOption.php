<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantComboComponentOption extends Model
{
    use HasUlids;

    protected $table = 'restaurant_combo_component_options';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'included_quantity' => 'integer',
        'max_quantity' => 'integer',
        'substitution_price_pence' => 'integer',
        'is_default' => 'boolean',
        'is_available' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function componentGroup(): BelongsTo
    {
        return $this->belongsTo(RestaurantComboComponentGroup::class, 'component_group_id');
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
