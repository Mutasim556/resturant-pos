<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantManualDiscountRequest extends Model
{
    protected $table = 'restaurant_manual_discount_requests';

    protected $fillable = [
        'request_uid',
        'business_id',
        'branch_id',
        'device_id',
        'policy_id',
        'policy_version',
        'requested_by',
        'cart_reference',
        'cart_version',
        'discount_type',
        'requested_value',
        'eligible_subtotal_pence',
        'effective_discount_pence',
        'reason_category',
        'reason_text',
        'context_hash',
        'status',
        'requires_approval',
        'approved_by',
        'approved_at',
        'denied_by',
        'denied_at',
        'denial_reason',
        'applied_at',
        'expires_at',
        'idempotency_key',
    ];

    protected $casts = [
        'requires_approval' => 'boolean',
        'approved_at' => 'datetime',
        'denied_at' => 'datetime',
        'applied_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(RestaurantManualDiscountPolicy::class, 'policy_id');
    }
}
