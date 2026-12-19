<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantFoodClassificationAssessment extends Model
{
    protected $table = 'restaurant_food_classification_assessments';

    protected $fillable = [
        'assessment_uid',
        'business_id',
        'target_type',
        'target_id',
        'target_name',
        'classification',
        'is_packaged',
        'packaging_altered_to_change_food',
        'packaged_before_selection',
        'packaging_business',
        'packaging_location',
        'selling_location',
        'sales_method',
        'jurisdiction',
        'supporting_explanation',
        'version_number',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'is_packaged' => 'boolean',
        'packaging_altered_to_change_food' => 'boolean',
        'packaged_before_selection' => 'boolean',
        'reviewed_at' => 'datetime',
    ];
}
