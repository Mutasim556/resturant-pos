<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantRecipeVersion extends Model
{
    use HasUlids;

    protected $table = 'restaurant_recipe_versions';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'version_number' => 'integer',
    ];

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(RestaurantRecipe::class, 'recipe_id');
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(RestaurantRecipeVersionIngredient::class, 'recipe_version_id');
    }
}
