<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantTaxClassificationAssignment extends Model
{
    protected $table = 'restaurant_tax_classification_assignments';

    protected $fillable = [
        'business_id',
        'product_id',
        'variant_id',
        'classification_id',
        'supply_context',
        'review_status',
    ];

    public function classification(): BelongsTo
    {
        return $this->belongsTo(RestaurantTaxClassification::class, 'classification_id');
    }
}
