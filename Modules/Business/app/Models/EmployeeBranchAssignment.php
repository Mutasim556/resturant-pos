<?php

namespace Modules\Business\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeBranchAssignment extends Model
{
    use HasUlids;

    public const TYPES = ['permanent', 'temporary'];

    public const STATUSES = ['scheduled', 'active', 'expired', 'revoked'];

    protected $fillable = [
        'business_id',
        'employee_id',
        'branch_id',
        'assignment_type',
        'is_primary',
        'status',
        'starts_at',
        'ends_at',
        'assigned_by',
        'revoked_by',
        'revoked_at',
        'assignment_reason',
        'revocation_reason',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'revoked_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function revokedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isCurrentlyEffective(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->assignment_type === 'temporary') {
            $now = now('UTC');
            if ($this->starts_at && $now->lt($this->starts_at)) {
                return false;
            }
            if ($this->ends_at && $now->gte($this->ends_at)) {
                return false;
            }
        }

        return true;
    }
}
