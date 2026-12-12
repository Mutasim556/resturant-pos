<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Models\Business;

class BusinessPolicy
{
    public function view(User $user, Business $business): bool
    {
        return $this->isTrustedAdmin($user);
    }

    public function update(User $user, Business $business): bool
    {
        return $this->isTrustedAdmin($user);
    }

    protected function isTrustedAdmin(User $user): bool
    {
        // Temporary trusted admin boundary until R012/R014 memberships & RBAC are implemented
        return (bool) ($user->getAttribute('is_admin') ?? false)
            || $user->email === 'admin@restaurant.local';
    }
}
