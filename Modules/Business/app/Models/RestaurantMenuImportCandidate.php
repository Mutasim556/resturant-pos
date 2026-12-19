<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantMenuImportCandidate extends Model
{
    protected $table = 'restaurant_menu_import_candidates';

    protected $fillable = [
        'batch_id',
        'source_id',
        'business_id',
        'candidate_uid',
        'entity_type',
        'external_ref',
        'parent_candidate_uid',
        'source_page',
        'source_row',
        'source_text',
        'bounding_region',
        'extracted_data',
        'corrected_data',
        'effective_data',
        'confidence_score',
        'mapping_action',
        'mapped_entity_id',
        'mapped_entity_type',
        'change_type',
        'validation_status',
        'is_price_verified',
        'price_evidence_note',
        'food_safety_status',
        'applied_entity_id',
        'display_order',
    ];

    protected $casts = [
        'bounding_region' => 'array',
        'extracted_data' => 'array',
        'corrected_data' => 'array',
        'effective_data' => 'array',
        'is_price_verified' => 'boolean',
        'confidence_score' => 'float',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(RestaurantMenuImportBatch::class, 'batch_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(RestaurantMenuImportIssue::class, 'candidate_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(RestaurantMenuImportCorrection::class, 'candidate_id');
    }
}
