<?php

namespace Modules\Business\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Employee extends Model
{
    use HasUlids;

    public const EMPLOYMENT_TYPES = [
        'full_time',
        'part_time',
        'temporary',
        'casual',
        'contractor',
        'other',
    ];

    public const EMPLOYMENT_STATUSES = [
        'active',
        'inactive',
        'left_employment',
        'archived',
    ];

    protected $fillable = [
        'business_id',
        'user_id',
        'primary_branch_id',
        'employee_code',
        'first_name',
        'last_name',
        'display_name',
        'work_email',
        'telephone',
        'secondary_telephone',
        'profile_photo_path',
        'job_title',
        'employment_type',
        'employment_status',
        'joined_at',
        'left_at',
        'internal_notes',
        'archived_at',
        'created_by',
        'updated_by',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'date:Y-m-d',
            'left_at' => 'date:Y-m-d',
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function primaryBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'primary_branch_id');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_employee');
    }

    public function branchAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EmployeeBranchAssignment::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
