<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantMenuImportBatch extends Model
{
    protected $table = 'restaurant_menu_import_batches';

    public const STATUS_UPLOADED = 'uploaded';
    public const STATUS_EXTRACTING = 'extracting';
    public const STATUS_EXTRACTION_FAILED = 'extraction_failed';
    public const STATUS_DRAFT = 'draft';
    public const STATUS_MAPPING_REQUIRED = 'mapping_required';
    public const STATUS_VALIDATION_FAILED = 'validation_failed';
    public const STATUS_READY_FOR_DRAFT_APPLICATION = 'ready_for_draft_application';
    public const STATUS_APPLIED_TO_DRAFT_CATALOGUE = 'applied_to_draft_catalogue';
    public const STATUS_READY_FOR_PUBLICATION = 'ready_for_publication';
    public const STATUS_PENDING_AUTHORISATION = 'pending_authorisation';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'batch_uid',
        'business_id',
        'branch_id',
        'import_name',
        'import_type',
        'status',
        'branch_scope',
        'summary_metrics',
        'dependency_fingerprint',
        'version',
        'created_by',
        'updated_by',
        'archived_at',
    ];

    protected $casts = [
        'branch_scope' => 'array',
        'summary_metrics' => 'array',
        'archived_at' => 'datetime',
    ];

    public function sources(): HasMany
    {
        return $this->hasMany(RestaurantMenuImportSource::class, 'batch_id');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(RestaurantMenuImportCandidate::class, 'batch_id')->orderBy('display_order')->orderBy('id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(RestaurantMenuImportIssue::class, 'batch_id')->orderBy('id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(RestaurantMenuImportCorrection::class, 'batch_id')->orderByDesc('id');
    }

    public function publications(): HasMany
    {
        return $this->hasMany(RestaurantMenuPublicationRecord::class, 'batch_id')->orderByDesc('menu_version');
    }
}
