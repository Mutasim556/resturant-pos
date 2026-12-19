<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantModifierOptionExclusion extends Model
{
    use HasUlids;

    protected $table = 'restaurant_modifier_option_exclusions';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    public function optionA(): BelongsTo
    {
        return $this->belongsTo(RestaurantModifierOption::class, 'option_a_id');
    }

    public function optionB(): BelongsTo
    {
        return $this->belongsTo(RestaurantModifierOption::class, 'option_b_id');
    }
}
