<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantAllergenReviewRequest extends Model
{
    use HasUlids;

    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_CHANGES_REQUESTED = 'changes_requested';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REASSESSMENT_REQUIRED = 'reassessment_required';
    public const STATUS_WITHDRAWN = 'withdrawn';

    protected $table = 'restaurant_allergen_review_requests';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'blocking_reasons' => 'array',
        'reviewed_at' => 'datetime',
        'version' => 'integer',
    ];

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(RestaurantRecipe::class, 'recipe_id');
    }

    public function recipeVersion(): BelongsTo
    {
        return $this->belongsTo(RestaurantRecipeVersion::class, 'recipe_version_id');
    }
}
