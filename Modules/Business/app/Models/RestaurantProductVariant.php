<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantProductVariant extends Model
{
    use HasUlids;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'restaurant_product_variants';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'price_pence' => 'integer',
        'is_available' => 'boolean',
        'is_default' => 'boolean',
        'sort_order' => 'integer',
        'version' => 'integer',
        'archived_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(RestaurantProduct::class, 'product_id');
    }
}
