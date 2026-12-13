<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Services\EffectivePermissionService;

class BillingCounterPolicy
{
    public function __construct(
        protected EffectivePermissionService $permissions
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.counters.view');
    }

    public function view(User $user, BillingCounter $counter): bool
    {
        return $this->permissions->hasPermission($user, 'admin.counters.view');
    }

    public function create(User $user): bool
    {
        return $this->permissions->hasPermission($user, 'admin.counters.create');
    }

    public function update(User $user, BillingCounter $counter): bool
    {
        return $this->permissions->hasPermission($user, 'admin.counters.update');
    }

    public function archive(User $user, BillingCounter $counter): bool
    {
        return $this->permissions->hasPermission($user, 'admin.counters.archive');
    }
}
