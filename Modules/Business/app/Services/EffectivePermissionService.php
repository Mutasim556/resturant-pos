<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Modules\Business\Models\Permission;

class EffectivePermissionService
{
    public function hasPermission(User $user, string $permission): bool
    {
        if (($user->getAttribute('status') ?? 'active') !== 'active') {
            return false;
        }

        if ((bool) ($user->getAttribute('is_admin') ?? false)) {
            return true;
        }

        return in_array($permission, $this->getEffectivePermissions($user), true);
    }

    /**
     * @return array<int, string>
     */
    public function getEffectivePermissions(User $user): array
    {
        if (($user->getAttribute('status') ?? 'active') !== 'active') {
            return [];
        }

        if ((bool) ($user->getAttribute('is_admin') ?? false)) {
            return Permission::query()
                ->where('is_available', true)
                ->pluck('name')
                ->all();
        }

        return Cache::remember(
            $this->cacheKey($user->id),
            now()->addMinutes(15),
            function () use ($user): array {
                return Permission::query()
                    ->where('is_available', true)
                    ->whereHas('roles', function ($q) use ($user) {
                        $q->where('status', 'active')
                            ->whereHas('users', fn ($u) => $u->where('users.id', $user->id));
                    })
                    ->pluck('name')
                    ->unique()
                    ->values()
                    ->all();
            }
        );
    }

    public function invalidateForUser(int $userId): void
    {
        Cache::forget($this->cacheKey($userId));
    }

    public function invalidateForUsers(array $userIds): void
    {
        foreach (array_unique($userIds) as $id) {
            $this->invalidateForUser((int) $id);
        }
    }

    protected function cacheKey(int $userId): string
    {
        return "rbac:user:{$userId}:permissions";
    }
}
