<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantMenuImportIssue extends Model
{
    protected $table = 'restaurant_menu_import_issues';

    public const SEVERITY_ERROR = 'error';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_INFORMATION = 'information';

    protected $fillable = [
        'batch_id',
        'candidate_id',
        'business_id',
        'severity',
        'issue_code',
        'field_name',
        'original_value',
        'message',
        'corrective_action',
        'source_reference',
        'is_resolved',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'is_resolved' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(RestaurantMenuImportBatch::class, 'batch_id');
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(RestaurantMenuImportCandidate::class, 'candidate_id');
    }
}
