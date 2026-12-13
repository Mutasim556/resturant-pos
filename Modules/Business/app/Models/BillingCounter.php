<?php

namespace Modules\Business\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingCounter extends Model
{
    use HasUlids;

    public const TYPES = [
        'main_billing',
        'takeaway',
        'dine_in',
        'telephone',
        'collection',
        'mobile_pos',
        'backup',
        'general',
    ];

    public const STATUSES = ['active', 'inactive', 'archived'];

    protected $fillable = [
        'business_id',
        'branch_id',
        'code',
        'name',
        'display_name',
        'description',
        'counter_type',
        'location_description',
        'status',
        'is_default',
        'colour_variant',
        'settings',
        'archived_at',
        'created_by',
        'updated_by',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'settings' => 'array',
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function employeeAssignments(): HasMany
    {
        return $this->hasMany(EmployeeCounterAssignment::class, 'counter_id');
    }
}
