<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Models\Employee;
use Modules\Business\Services\EffectivePermissionService;

class EmployeePolicy
{
    public function __construct(
        protected EffectivePermissionService $permissions
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.employees.view');
    }

    public function view(User $user, Employee $employee): bool
    {
        return $this->permissions->hasPermission($user, 'admin.employees.view');
    }

    public function create(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.employees.create');
    }

    public function update(User $user, Employee $employee): bool
    {
        return $this->permissions->hasPermission($user, 'admin.employees.update');
    }

    public function archive(User $user, Employee $employee): bool
    {
        return $this->permissions->hasPermission($user, 'admin.employees.archive');
    }
}
