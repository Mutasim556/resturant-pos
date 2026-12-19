<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantVatRegistration extends Model
{
    protected $table = 'restaurant_vat_registrations';

    protected $fillable = [
        'registration_uid',
        'business_id',
        'legal_business_name',
        'registration_status',
        'vat_number',
        'effective_from',
        'effective_to',
        'evidence_reference',
        'accountant_reviewer_name',
        'accountant_review_reference',
        'reviewed_at',
        'review_status',
        'version_number',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'reviewed_at' => 'datetime',
    ];
}
