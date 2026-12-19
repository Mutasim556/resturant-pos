<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantFoodLabelTemplate extends Model
{
    protected $table = 'restaurant_food_label_templates';

    protected $fillable = [
        'template_uid',
        'business_id',
        'name',
        'width_mm',
        'height_mm',
        'min_font_pt',
        'show_nutrition',
        'show_branding',
        'version_number',
        'is_active',
    ];

    protected $casts = [
        'show_nutrition' => 'boolean',
        'show_branding' => 'boolean',
        'is_active' => 'boolean',
    ];
}
