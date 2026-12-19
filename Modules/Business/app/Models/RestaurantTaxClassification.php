<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantTaxClassification extends Model
{
    protected $table = 'restaurant_tax_classifications';

    protected $fillable = [
        'classification_uid',
        'business_id',
        'code',
        'name',
        'treatment_category',
        'default_rate_bps',
        'eat_in_treatment',
        'takeaway_treatment',
        'delivery_treatment',
        'supply_type',
        'supporting_reference',
        'review_status',
        'accountant_review_ref',
        'reviewed_by',
        'reviewed_at',
        'version_number',
        'archived_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'archived_at' => 'datetime',
    ];
}
