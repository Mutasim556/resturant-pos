<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantPromotion extends Model
{
    protected $table = 'restaurant_promotions';

    protected $fillable = [
        'promotion_uid',
        'business_id',
        'code',
        'internal_name',
        'customer_title',
        'description',
        'promotion_type',
        'status',
        'current_version_number',
        'published_version_number',
        'created_by',
        'archived_at',
    ];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    public function versions(): HasMany
    {
        return $this->hasMany(RestaurantPromotionVersion::class, 'promotion_id')->orderByDesc('version_number');
    }
}
