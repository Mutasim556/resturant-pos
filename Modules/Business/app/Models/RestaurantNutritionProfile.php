<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantNutritionProfile extends Model
{
    protected $table = 'restaurant_nutrition_profiles';

    protected $fillable = [
        'profile_uid',
        'business_id',
        'target_type',
        'target_id',
        'target_name',
        'measurement_basis',
        'portion_quantity',
        'portion_unit',
        'batch_yield_portions',
        'serving_range_label',
        'energy_kcal',
        'energy_kj',
        'fat_g',
        'saturates_g',
        'carbohydrates_g',
        'sugars_g',
        'protein_g',
        'salt_g',
        'fibre_g',
        'is_complete',
        'missing_inputs',
        'calculation_trace',
        'status',
        'version_number',
        'reviewed_by',
        'reviewed_at',
        'archived_at',
    ];

    protected $casts = [
        'is_complete' => 'boolean',
        'missing_inputs' => 'array',
        'calculation_trace' => 'array',
        'reviewed_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function evidence(): HasMany
    {
        return $this->hasMany(RestaurantNutritionEvidence::class, 'profile_id');
    }
}
