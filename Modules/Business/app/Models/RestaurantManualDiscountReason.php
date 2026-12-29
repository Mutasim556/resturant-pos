<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantManualDiscountReason extends Model
{
    protected $table = 'restaurant_manual_discount_reasons';

    protected $fillable = [
        'business_id',
        'name',
        'description',
        'notes_required',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'notes_required' => 'boolean',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];
}
