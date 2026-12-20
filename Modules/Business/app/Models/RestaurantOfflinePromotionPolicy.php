<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantOfflinePromotionPolicy extends Model
{
    protected $table = 'restaurant_offline_promotion_policies';

    protected $fillable = [
        'policy_uid',
        'business_id',
        'promotion_id',
        'promotion_version_number',
        'branch_id',
        'connectivity_mode',
        'category',
        'max_snapshot_age_seconds',
        'authority_expiry_seconds',
        'requires_quota_grant',
        'requires_customer_verification',
        'status',
        'version_number',
        'created_by',
        'approved_by',
        'approved_at',
        'archived_at',
    ];

    protected $casts = [
        'requires_quota_grant' => 'boolean',
        'requires_customer_verification' => 'boolean',
        'approved_at' => 'datetime',
        'archived_at' => 'datetime',
    ];
}
