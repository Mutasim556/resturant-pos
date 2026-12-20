<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantManualDiscountAudit extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'restaurant_manual_discount_audits';

    protected $fillable = [
        'audit_uid',
        'business_id',
        'branch_id',
        'device_id',
        'request_id',
        'actor_id',
        'approver_id',
        'event_type',
        'decision',
        'reason',
        'requested_value',
        'effective_discount_pence',
        'eligible_subtotal_pence',
        'previous_total_pence',
        'resulting_total_pence',
        'policy_version',
        'metadata',
        'occurred_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'occurred_at' => 'datetime',
    ];
}
