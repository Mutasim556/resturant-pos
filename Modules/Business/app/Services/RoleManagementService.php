<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;
use Modules\Business\Models\Permission;
use Modules\Business\Models\RbacAuditLog;
use Modules\Business\Models\Role;

class RoleManagementService
{
    public function __construct(
        protected EffectivePermissionService $effectivePermissions
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, User $actor, array $data): Role
    {
        return DB::transaction(function () use ($business, $actor, $data): Role {
            $name = trim((string) $data['name']);
            $slug = Str::slug($name);

            if (Role::query()->where('business_id', $business->id)->where('slug', $slug)->exists()) {
                throw ValidationException::withMessages([
                    'name' => 'A role with this name already exists for this business.',
                ]);
            }

            $permissionIds = $this->validateAssignablePermissions($actor, $data['permission_ids'] ?? []);

            $role = Role::query()->create([
                'business_id' => $business->id,
                'name' => $name,
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'colour_variant' => $data['colour_variant'] ?? 'violet',
                'icon' => $data['icon'] ?? 'shield',
                'is_system_role' => false,
                'status' => $data['status'] ?? 'active',
                'version' => 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $role->permissions()->sync($permissionIds);

            $this->log($actor->id, 'role.created', $role->id, null, null, [
                'name' => $role->name,
                'permission_count' => count($permissionIds),
            ]);

            return $role->fresh('permissions');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Role $role, User $actor, array $data): Role
    {
        if ($role->is_system_role) {
            throw ValidationException::withMessages([
                'role' => 'System role templates cannot be modified directly. Clone the role to create a custom variant.',
            ]);
        }

        return DB::transaction(function () use ($role, $actor, $data): Role {
            $expectedVersion = (int) ($data['version'] ?? $role->version);
            if ($expectedVersion !== (int) $role->version) {
                throw ValidationException::withMessages([
                    'version' => 'This role was updated by another user. Please refresh before saving.',
                ]);
            }

            $name = trim((string) $data['name']);
            $slug = Str::slug($name);

            if (
                Role::query()
                    ->where('business_id', $role->business_id)
                    ->where('slug', $slug)
                    ->where('id', '!=', $role->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'name' => 'A role with this name already exists for this business.',
                ]);
            }

            $permissionIds = $this->validateAssignablePermissions($actor, $data['permission_ids'] ?? []);
            $previousPermissions = $role->permissions()->pluck('permissions.name')->all();

            $role->update([
                'name' => $name,
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'colour_variant' => $data['colour_variant'] ?? $role->colour_variant,
                'icon' => $data['icon'] ?? $role->icon,
                'status' => $data['status'] ?? $role->status,
                'updated_by' => $actor->id,
                'version' => $role->version + 1,
            ]);

            $role->permissions()->sync($permissionIds);

            $userIds = $role->users()->pluck('users.id')->all();
            $this->effectivePermissions->invalidateForUsers($userIds);

            $this->log($actor->id, 'role.updated', $role->id, null, ['permissions' => $previousPermissions], [
                'name' => $role->name,
                'permissions' => $role->permissions()->pluck('permissions.name')->all(),
            ]);

            return $role->fresh('permissions');
        });
    }

    public function cloneRole(Role $source, Business $business, User $actor, string $newName): Role
    {
        $assignable = $this->effectivePermissions->getEffectivePermissions($actor);
        $sourcePermissionIds = $source->permissions()
            ->where('is_available', true)
            ->whereIn('name', $assignable)
            ->pluck('permissions.id')
            ->all();

        $cloned = $this->create($business, $actor, [
            'name' => $newName,
            'description' => $source->description,
            'colour_variant' => $source->colour_variant,
            'icon' => $source->icon,
            'status' => 'active',
            'permission_ids' => $sourcePermissionIds,
        ]);

        $this->log($actor->id, 'role.cloned', $cloned->id, null, ['source_role_id' => $source->id], ['name' => $cloned->name]);

        return $cloned;
    }

    public function updateStatus(Role $role, User $actor, string $status): Role
    {
        if ($role->is_system_role && $role->slug === 'administrator' && $status !== 'active') {
            throw ValidationException::withMessages([
                'status' => 'The system Administrator role cannot be deactivated.',
            ]);
        }

        $role->update([
            'status' => $status,
            'archived_at' => $status === 'archived' ? now() : null,
            'updated_by' => $actor->id,
            'version' => $role->version + 1,
        ]);

        $this->effectivePermissions->invalidateForUsers($role->users()->pluck('users.id')->all());
        $this->log($actor->id, "role.{$status}", $role->id);

        return $role->fresh('permissions');
    }

    /**
     * @param  array<int, string>  $roleIds
     */
    public function assignRolesToEmployee(Employee $employee, User $actor, array $roleIds): void
    {
        if (! $employee->user) {
            throw ValidationException::withMessages([
                'employee' => 'This employee does not have a linked login account.',
            ]);
        }

        DB::transaction(function () use ($employee, $actor, $roleIds): void {
            $roles = Role::query()
                ->whereIn('id', $roleIds)
                ->where('status', 'active')
                ->where(function ($q) use ($employee) {
                    $q->whereNull('business_id')->orWhere('business_id', $employee->business_id);
                })
                ->get();

            if ($roles->count() !== count(array_unique($roleIds))) {
                throw ValidationException::withMessages([
                    'role_ids' => 'One or more selected roles are invalid, archived, or belong to another business.',
                ]);
            }

            if (! (bool) $actor->is_admin) {
                $actorPerms = $this->effectivePermissions->getEffectivePermissions($actor);
                foreach ($roles as $role) {
                    $rolePerms = $role->permissions()->pluck('name')->all();
                    if (array_diff($rolePerms, $actorPerms) !== []) {
                        throw ValidationException::withMessages([
                            'role_ids' => "You cannot assign role [{$role->name}] because it grants permissions you do not hold.",
                        ]);
                    }
                }
            }

            $syncData = [];
            foreach ($roles as $role) {
                $syncData[$role->id] = [
                    'business_id' => $employee->business_id,
                    'assigned_by' => $actor->id,
                ];
            }

            $previousRoles = $employee->user->roles()->pluck('roles.name')->all();
            $employee->user->roles()->sync($syncData);
            $this->effectivePermissions->invalidateForUser($employee->user->id);

            $this->log($actor->id, 'employee.roles.assigned', null, $employee->user->id, ['roles' => $previousRoles], [
                'roles' => $roles->pluck('name')->all(),
            ]);
        });
    }

    /**
     * @param  array<int, int|string>  $permissionIds
     * @return array<int, int>
     */
    protected function validateAssignablePermissions(User $actor, array $permissionIds): array
    {
        if ($permissionIds === []) {
            return [];
        }

        $permissions = Permission::query()
            ->whereIn('id', $permissionIds)
            ->where('is_available', true)
            ->get();

        if ($permissions->count() !== count(array_unique($permissionIds))) {
            throw ValidationException::withMessages([
                'permission_ids' => 'One or more selected permissions are unknown or unavailable.',
            ]);
        }

        if (! (bool) $actor->is_admin) {
            $actorPerms = $this->effectivePermissions->getEffectivePermissions($actor);
            $requestedNames = $permissions->pluck('name')->all();
            if (array_diff($requestedNames, $actorPerms) !== []) {
                throw ValidationException::withMessages([
                    'permission_ids' => 'You cannot grant permissions that you do not possess.',
                ]);
            }
        }

        return $permissions->pluck('id')->all();
    }

    protected function log(
        int $actorId,
        string $action,
        ?string $roleId = null,
        ?int $targetUserId = null,
        ?array $previousState = null,
        ?array $newState = null
    ): void {
        RbacAuditLog::query()->create([
            'actor_id' => $actorId,
            'action' => $action,
            'role_id' => $roleId,
            'target_user_id' => $targetUserId,
            'previous_state' => $previousState,
            'new_state' => $newState,
            'created_at' => now(),
        ]);
    }
}
