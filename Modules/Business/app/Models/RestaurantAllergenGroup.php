<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class RestaurantAllergenGroup extends Model
{
    use HasUlids;

    protected $table = 'restaurant_allergen_groups';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'subtypes' => 'array',
        'sort_order' => 'integer',
        'is_protected' => 'boolean',
    ];
}
