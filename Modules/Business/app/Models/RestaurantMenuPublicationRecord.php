<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantMenuPublicationRecord extends Model
{
    protected $table = 'restaurant_menu_publication_records';

    public const STATUS_PUBLISHED_IN_CLOUD = 'published_in_cloud';
    public const STATUS_PENDING_DISTRIBUTION = 'pending_distribution';
    public const STATUS_RECEIVED_BY_BRANCH = 'received_by_branch';
    public const STATUS_STAGED = 'staged';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ACTIVATION_FAILED = 'activation_failed';
    public const STATUS_SUPERSEDED = 'superseded';
    public const STATUS_ROLLED_BACK = 'rolled_back';

    protected $fillable = [
        'publication_uid',
        'business_id',
        'batch_id',
        'snapshot_id',
        'menu_version',
        'branch_scope',
        'included_records',
        'excluded_records',
        'manifest_digest',
        'publication_reason',
        'status',
        'is_rollback',
        'rolled_back_from_id',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'branch_scope' => 'array',
        'included_records' => 'array',
        'excluded_records' => 'array',
        'is_rollback' => 'boolean',
        'published_at' => 'datetime',
    ];
}
