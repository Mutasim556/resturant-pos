<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Models\Branch;
use Modules\Business\Services\EffectivePermissionService;

class BranchPolicy
{
    public function __construct(
        protected EffectivePermissionService $permissions
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.branches.view');
    }

    public function view(User $user, Branch $branch): bool
    {
        return $this->permissions->hasPermission($user, 'admin.branches.view');
    }

    public function create(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.branches.create');
    }

    public function update(User $user, Branch $branch): bool
    {
        return $this->permissions->hasPermission($user, 'admin.branches.update');
    }
}
