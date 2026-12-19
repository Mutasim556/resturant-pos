<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantRecipe extends Model
{
    use HasUlids;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'restaurant_recipes';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(RestaurantRecipeVersion::class, 'recipe_id')
            ->orderByDesc('version_number');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(RestaurantRecipeVersion::class, 'current_version_id');
    }
}
