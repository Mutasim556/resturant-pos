<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantComboAssignment extends Model
{
    use HasUlids;

    protected $table = 'restaurant_combo_assignments';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function combo(): BelongsTo
    {
        return $this->belongsTo(RestaurantCombo::class, 'combo_id');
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
