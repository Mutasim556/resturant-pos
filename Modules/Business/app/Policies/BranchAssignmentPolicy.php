<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Models\EmployeeBranchAssignment;
use Modules\Business\Services\EffectivePermissionService;

class BranchAssignmentPolicy
{
    public function __construct(
        protected EffectivePermissionService $permissions
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.branch_assignments.view');
    }

    public function manage(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.branch_assignments.manage');
    }

    public function revoke(User $user, EmployeeBranchAssignment $assignment): bool
    {
        return $this->permissions->hasPermission($user, 'admin.branch_assignments.manage');
    }
}
