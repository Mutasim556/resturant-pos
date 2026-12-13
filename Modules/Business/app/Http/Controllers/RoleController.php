<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;
use Modules\Business\Models\Permission;
use Modules\Business\Models\RbacAuditLog;
use Modules\Business\Models\Role;
use Modules\Business\Services\EffectivePermissionService;
use Modules\Business\Services\RoleManagementService;

class RoleController extends Controller
{
    public function __construct(
        protected RoleManagementService $roleService,
        protected EffectivePermissionService $effectivePermissions
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Role::class);

        $business = Business::query()->first();
        $search = trim((string) $request->string('search'));
        $filter = (string) $request->string('filter', 'all');
        $perPage = in_array((int) $request->integer('per_page', 10), [10, 25, 50, 100], true)
            ? (int) $request->integer('per_page', 10)
            : 10;

        $baseQuery = Role::query()->where(function ($q) use ($business) {
            $q->whereNull('business_id');
            if ($business) {
                $q->orWhere('business_id', $business->id);
            }
        });

        $metrics = [
            'total_roles' => (clone $baseQuery)->where('status', '!=', 'archived')->count(),
            'active_roles' => (clone $baseQuery)->where('status', 'active')->count(),
            'available_permissions' => Permission::query()->where('is_available', true)->count(),
            'assigned_employees' => Employee::query()
                ->when($business, fn ($q) => $q->where('business_id', $business->id))
                ->whereHas('user.roles')
                ->count(),
        ];

        $roles = (clone $baseQuery)
            ->with(['permissions:id,name,display_name,module,group,risk_level,is_available'])
            ->withCount(['permissions', 'users'])
            ->when($filter === 'all', fn ($q) => $q->where('status', '!=', 'archived'))
            ->when($filter === 'system', fn ($q) => $q->where('is_system_role', true)->where('status', '!=', 'archived'))
            ->when($filter === 'custom', fn ($q) => $q->where('is_system_role', false)->where('status', '!=', 'archived'))
            ->when($filter === 'active', fn ($q) => $q->where('status', 'active'))
            ->when($filter === 'archived', fn ($q) => $q->where('status', 'archived'))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->orderByDesc('is_system_role')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $permissions = Permission::query()
            ->orderBy('module')
            ->orderBy('group')
            ->orderBy('id')
            ->get();

        return Inertia::render('Business::Roles/Index', [
            'roles' => $roles,
            'metrics' => $metrics,
            'permissions' => $permissions,
            'filters' => [
                'search' => $search,
                'filter' => $filter,
                'per_page' => $perPage,
            ],
            'hasBusiness' => $business !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Role::class);

        $business = Business::query()->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'colour_variant' => ['nullable', 'string', 'max:32'],
            'icon' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'in:active,inactive'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer'],
        ]);

        $this->roleService->create($business, $request->user(), $validated);

        return redirect()
            ->route('restaurant.roles.index')
            ->with('success', 'Role created successfully.');
    }

    public function show(Role $role): Response
    {
        Gate::authorize('view', $role);

        $role->load([
            'permissions:id,name,display_name,description,module,group,risk_level,is_available',
            'users:id,name,email,status',
        ]);

        $auditLogs = RbacAuditLog::query()
            ->with('actor:id,name,email')
            ->where('role_id', $role->id)
            ->latest('created_at')
            ->limit(25)
            ->get();

        return Inertia::render('Business::Roles/Show', [
            'role' => $role,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('update', $role);

        $validated = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'colour_variant' => ['nullable', 'string', 'max:32'],
            'icon' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'in:active,inactive'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer'],
        ]);

        $this->roleService->update($role, $request->user(), $validated);

        return back()->with('success', 'Role permissions updated.');
    }

    public function clone(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('create', Role::class);

        $business = Business::query()->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $this->roleService->cloneRole($role, $business, $request->user(), $validated['name']);

        return redirect()
            ->route('restaurant.roles.index')
            ->with('success', 'Role cloned successfully.');
    }

    public function updateStatus(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('update', $role);

        $validated = $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        $this->roleService->updateStatus($role, $request->user(), $validated['status']);

        return back()->with('success', 'Role status updated.');
    }

    public function archive(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('archive', $role);

        $this->roleService->updateStatus($role, $request->user(), 'archived');

        return back()->with('success', 'Role archived.');
    }

    public function restore(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('archive', $role);

        $this->roleService->updateStatus($role, $request->user(), 'active');

        return back()->with('success', 'Role restored.');
    }

    public function assignEmployeeRoles(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('assign', Role::class);

        $validated = $request->validate([
            'role_ids' => ['array'],
            'role_ids.*' => ['string', 'max:26'],
        ]);

        $this->roleService->assignRolesToEmployee($employee, $request->user(), $validated['role_ids'] ?? []);

        return back()->with('success', 'Role assigned successfully.');
    }
}
