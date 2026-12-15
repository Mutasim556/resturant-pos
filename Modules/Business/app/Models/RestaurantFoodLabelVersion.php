<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantFoodLabelVersion extends Model
{
    protected $table = 'restaurant_food_label_versions';

    protected $fillable = [
        'label_uid',
        'business_id',
        'product_id',
        'variant_id',
        'recipe_version_id',
        'allergen_review_id',
        'classification_id',
        'nutrition_profile_id',
        'template_id',
        'food_name',
        'ingredients_declaration_html',
        'allergen_summary',
        'nutrition_summary',
        'is_draft_not_for_sale',
        'overflow_detected',
        'blocking_reasons',
        'dependency_fingerprint',
        'status',
        'version_number',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'nutrition_summary' => 'array',
        'is_draft_not_for_sale' => 'boolean',
        'overflow_detected' => 'boolean',
        'blocking_reasons' => 'array',
        'approved_at' => 'datetime',
    ];

    public function classification(): BelongsTo
    {
        return $this->belongsTo(RestaurantFoodClassificationAssessment::class, 'classification_id');
    }

    public function nutritionProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantNutritionProfile::class, 'nutrition_profile_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(RestaurantFoodLabelTemplate::class, 'template_id');
    }
}
