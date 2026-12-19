<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantBusinessNutritionApplicability extends Model
{
    protected $table = 'restaurant_business_nutrition_applicabilities';

    protected $fillable = [
        'business_id',
        'operating_jurisdiction',
        'headcount_basis',
        'franchise_arrangements',
        'mandatory_calorie_labelling',
        'voluntary_display_preference',
        'exemption_reasons',
        'evidence_references',
        'review_status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'voluntary_display_preference' => 'boolean',
        'reviewed_at' => 'datetime',
    ];
}
