<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantTaxRate extends Model
{
    protected $table = 'restaurant_tax_rates';

    protected $fillable = [
        'rate_uid',
        'business_id',
        'code',
        'name',
        'treatment_category',
        'rate_bps',
        'jurisdiction',
        'effective_from',
        'effective_to',
        'version_number',
        'status',
    ];

    protected $casts = [
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
    ];
}
