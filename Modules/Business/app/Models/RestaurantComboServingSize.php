<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantComboServingSize extends Model
{
    use HasUlids;

    protected $table = 'restaurant_combo_serving_sizes';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'min_people' => 'integer',
        'max_people' => 'integer',
        'price_pence' => 'integer',
        'is_default' => 'boolean',
        'is_available' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function combo(): BelongsTo
    {
        return $this->belongsTo(RestaurantCombo::class, 'combo_id');
    }
}
