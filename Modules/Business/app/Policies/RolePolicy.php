<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Models\Role;
use Modules\Business\Services\EffectivePermissionService;

class RolePolicy
{
    public function __construct(
        protected EffectivePermissionService $permissions
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.roles.view');
    }

    public function view(User $user, Role $role): bool
    {
        return $this->permissions->hasPermission($user, 'admin.roles.view');
    }

    public function create(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.roles.manage');
    }

    public function update(User $user, Role $role): bool
    {
        return $this->permissions->hasPermission($user, 'admin.roles.manage');
    }

    public function archive(User $user, Role $role): bool
    {
        return $this->permissions->hasPermission($user, 'admin.roles.manage');
    }

    public function assign(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.roles.assign');
    }
}
