<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantManualDiscountPolicy extends Model
{
    protected $table = 'restaurant_manual_discount_policies';

    protected $fillable = [
        'policy_uid',
        'business_id',
        'branch_id',
        'name',
        'description',
        'applicable_roles',
        'allow_percentage',
        'cashier_max_percentage_bps',
        'allow_fixed_amount',
        'cashier_max_fixed_pence',
        'supervisor_max_percentage_bps',
        'supervisor_max_fixed_pence',
        'approval_expiry_seconds',
        'allow_self_approval',
        'allow_promotion_stacking',
        'offline_enabled',
        'offline_max_percentage_bps',
        'offline_max_fixed_pence',
        'reason_categories',
        'effective_from',
        'effective_until',
        'version_number',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'archived_at',
    ];

    protected $casts = [
        'applicable_roles' => 'array',
        'allow_percentage' => 'boolean',
        'allow_fixed_amount' => 'boolean',
        'allow_self_approval' => 'boolean',
        'allow_promotion_stacking' => 'boolean',
        'offline_enabled' => 'boolean',
        'reason_categories' => 'array',
        'effective_from' => 'datetime',
        'effective_until' => 'datetime',
        'approved_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function requests(): HasMany
    {
        return $this->hasMany(RestaurantManualDiscountRequest::class, 'policy_id');
    }
}
