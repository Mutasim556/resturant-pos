<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantAllergenDeclaration extends Model
{
    use HasUlids;

    protected $table = 'restaurant_allergen_declarations';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'subtypes_declared' => 'array',
        'sulphite_mg_per_kg' => 'float',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(RestaurantIngredientAllergenAssessment::class, 'assessment_id');
    }

    public function allergenGroup(): BelongsTo
    {
        return $this->belongsTo(RestaurantAllergenGroup::class, 'allergen_group_id');
    }
}
