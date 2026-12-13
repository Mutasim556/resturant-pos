<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Services\EffectivePermissionService;

class SettingsPolicy
{
    public function __construct(
        protected EffectivePermissionService $permissions
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.settings.view');
    }

    public function update(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.settings.update');
    }

    public function reset(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.settings.reset');
    }
}
