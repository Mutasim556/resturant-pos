<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantPriceEntry extends Model
{
    use HasUlids;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_WITHDRAWN = 'withdrawn';
    public const STATUS_ARCHIVED = 'archived';

    public const TARGET_TYPES = [
        'product',
        'variant',
        'modifier_option',
        'combo',
        'serving_size',
    ];

    protected $table = 'restaurant_price_entries';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'price_pence' => 'integer',
        'effective_from' => 'datetime',
        'effective_until' => 'datetime',
        'published_at' => 'datetime',
        'version' => 'integer',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
