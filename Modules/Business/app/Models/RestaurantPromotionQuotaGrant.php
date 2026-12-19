<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantPromotionQuotaGrant extends Model
{
    protected $table = 'restaurant_promotion_quota_grants';

    protected $fillable = [
        'grant_uid',
        'business_id',
        'promotion_id',
        'promotion_version_number',
        'parent_grant_id',
        'scope_type',
        'branch_id',
        'device_id',
        'issued_quantity',
        'reserved_quantity',
        'consumed_quantity',
        'delegated_quantity',
        'issued_budget_pence',
        'consumed_budget_pence',
        'effective_from',
        'expires_at',
        'status',
        'version_number',
    ];

    protected $casts = [
        'effective_from' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function availableQuantity(): int
    {
        return max(0, (int) $this->issued_quantity - (int) $this->reserved_quantity - (int) $this->consumed_quantity - (int) $this->delegated_quantity);
    }
}
