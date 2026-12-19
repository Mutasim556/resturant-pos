<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantIngredientAllergenAssessment extends Model
{
    use HasUlids;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_REVIEWED = 'reviewed';
    public const STATUS_WITHDRAWN = 'withdrawn';
    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'restaurant_ingredient_allergen_assessments';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'version' => 'integer',
    ];

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(RestaurantIngredient::class, 'ingredient_id');
    }

    public function specification(): BelongsTo
    {
        return $this->belongsTo(RestaurantIngredientSpecification::class, 'specification_id');
    }

    public function declarations(): HasMany
    {
        return $this->hasMany(RestaurantAllergenDeclaration::class, 'assessment_id');
    }
}
