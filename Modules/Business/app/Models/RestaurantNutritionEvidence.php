<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantNutritionEvidence extends Model
{
    protected $table = 'restaurant_nutrition_evidence';

    protected $fillable = [
        'profile_id',
        'business_id',
        'source_type',
        'source_reference',
        'dataset_version',
        'ingredient_specification_id',
        'measurement_basis',
        'calculation_method',
        'assumptions',
        'verification_status',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(RestaurantNutritionProfile::class, 'profile_id');
    }
}
