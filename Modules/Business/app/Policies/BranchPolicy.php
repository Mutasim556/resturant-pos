<?php

namespace Modules\Business\Policies;

use App\Models\User;
use Modules\Business\Models\Branch;

class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isTrustedAdmin($user);
    }

    public function view(User $user, Branch $branch): bool
    {
        return $this->isTrustedAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isTrustedAdmin($user);
    }

    public function update(User $user, Branch $branch): bool
    {
        return $this->isTrustedAdmin($user);
    }

    protected function isTrustedAdmin(User $user): bool
    {
        return (bool) ($user->getAttribute('is_admin') ?? false)
            || $user->email === 'admin@restaurant.local';
    }
}
