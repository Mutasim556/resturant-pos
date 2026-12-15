<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantRecipeVersionIngredient extends Model
{
    use HasUlids;

    protected $table = 'restaurant_recipe_version_ingredients';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'quantity' => 'float',
        'canonical_quantity' => 'float',
    ];

    public function recipeVersion(): BelongsTo
    {
        return $this->belongsTo(RestaurantRecipeVersion::class, 'recipe_version_id');
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(RestaurantIngredient::class, 'ingredient_id');
    }
}
