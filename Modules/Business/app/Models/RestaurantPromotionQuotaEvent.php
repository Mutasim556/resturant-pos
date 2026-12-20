<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantPromotionQuotaEvent extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'restaurant_promotion_quota_events';

    protected $fillable = [
        'event_uid',
        'business_id',
        'grant_id',
        'branch_id',
        'device_id',
        'event_type',
        'quantity',
        'budget_pence',
        'idempotency_key',
        'status',
        'reason',
        'occurred_at',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
    ];
}
