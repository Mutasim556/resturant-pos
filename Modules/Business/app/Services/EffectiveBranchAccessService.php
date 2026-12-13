<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;
use Modules\Business\Models\EmployeeBranchAssignment;

class EffectiveBranchAccessService
{
    public function __construct(
        protected EffectivePermissionService $permissions
    ) {}

    /**
     * @return Collection<int, Branch>
     */
    public function getAccessibleBranches(User $user, ?Business $business = null): Collection
    {
        if (($user->getAttribute('status') ?? 'active') !== 'active') {
            return collect();
        }

        if ((bool) $user->is_admin || $this->permissions->hasPermission($user, 'admin.branch_assignments.manage_business_wide')) {
            return Branch::query()
                ->when($business, fn ($q) => $q->where('business_id', $business->id))
                ->where('status', 'active')
                ->orderBy('name')
                ->get();
        }

        $employee = Employee::query()
            ->where('user_id', $user->id)
            ->where('employment_status', 'active')
            ->when($business, fn ($q) => $q->where('business_id', $business->id))
            ->first();

        if (! $employee) {
            return collect();
        }

        $now = now('UTC');

        $branchIds = EmployeeBranchAssignment::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'active')
            ->where(function ($q) use ($now) {
                $q->where('assignment_type', 'permanent')
                    ->orWhere(function ($temp) use ($now) {
                        $temp->where('assignment_type', 'temporary')
                            ->where(function ($s) use ($now) {
                                $s->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                            })
                            ->where(function ($e) use ($now) {
                                $e->whereNull('ends_at')->orWhere('ends_at', '>', $now);
                            });
                    });
            })
            ->pluck('branch_id')
            ->unique()
            ->all();

        if ($branchIds === []) {
            return collect();
        }

        return Branch::query()
            ->whereIn('id', $branchIds)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
    }

    public function canAccessBranch(User $user, Branch $branch): bool
    {
        if ($branch->status !== 'active') {
            return false;
        }

        return $this->getAccessibleBranches($user, $branch->business)
            ->contains('id', $branch->id);
    }
}
