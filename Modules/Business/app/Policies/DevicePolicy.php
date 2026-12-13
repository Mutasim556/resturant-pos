<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Models\Device;
use Modules\Business\Services\EffectivePermissionService;

class DevicePolicy
{
    public function __construct(
        protected EffectivePermissionService $permissions
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.devices.view');
    }

    public function view(User $user, Device $device): bool
    {
        return $this->permissions->hasPermission($user, 'admin.devices.view');
    }

    public function create(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.devices.create');
    }

    public function approve(User $user, Device $device): bool
    {
        return $this->permissions->hasPermission($user, 'admin.devices.approve');
    }

    public function manage(User $user, Device $device): bool
    {
        return $this->permissions->hasPermission($user, 'admin.devices.manage');
    }
}
