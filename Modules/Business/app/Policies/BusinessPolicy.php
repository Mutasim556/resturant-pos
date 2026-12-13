<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Models\Business;
use Modules\Business\Services\EffectivePermissionService;

class BusinessPolicy
{
    public function __construct(
        protected EffectivePermissionService $permissions
    ) {}

    public function view(User $user, Business $business): bool
    {
        return $this->permissions->hasPermission($user, 'admin.business.view');
    }

    public function update(User $user, Business $business): bool
    {
        return $this->permissions->hasPermission($user, 'admin.business.update');
    }
}
