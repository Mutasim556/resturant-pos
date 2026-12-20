<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantPromotionVersion extends Model
{
    protected $table = 'restaurant_promotion_versions';

    protected $fillable = [
        'version_uid',
        'promotion_id',
        'business_id',
        'version_number',
        'schema_version',
        'targets',
        'exclusions',
        'conditions',
        'rewards',
        'caps',
        'schedules',
        'limits',
        'priority',
        'is_stackable',
        'combination_policy',
        'discount_basis',
        'compatible_promotion_ids',
        'compatible_group_keys',
        'stacking_group',
        'branch_scope',
        'channel_scope',
        'validation_findings',
        'is_structurally_valid',
        'is_immutable',
        'change_reason',
        'created_by',
    ];

    protected $casts = [
        'targets' => 'array',
        'exclusions' => 'array',
        'conditions' => 'array',
        'rewards' => 'array',
        'caps' => 'array',
        'schedules' => 'array',
        'limits' => 'array',
        'is_stackable' => 'boolean',
        'compatible_promotion_ids' => 'array',
        'compatible_group_keys' => 'array',
        'branch_scope' => 'array',
        'channel_scope' => 'array',
        'validation_findings' => 'array',
        'is_structurally_valid' => 'boolean',
        'is_immutable' => 'boolean',
    ];

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(RestaurantPromotion::class, 'promotion_id');
    }
}
