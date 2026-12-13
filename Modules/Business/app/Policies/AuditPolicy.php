<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Services\EffectivePermissionService;

class AuditPolicy
{
    public function __construct(
        protected EffectivePermissionService $permissions
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.audit.view');
    }

    public function export(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.audit.export');
    }
}
