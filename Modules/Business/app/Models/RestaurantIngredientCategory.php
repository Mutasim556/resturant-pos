<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantIngredientCategory extends Model
{
    use HasUlids;

    protected $table = 'restaurant_ingredient_categories';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    public function ingredients(): HasMany
    {
        return $this->hasMany(RestaurantIngredient::class, 'category_id');
    }
}
