<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Http\Requests\StoreEmployeeRequest;
use Modules\Business\Http\Requests\UpdateEmployeeRequest;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;
use Modules\Business\Services\EmployeeManagementService;
use Modules\Business\Services\EmployeePhotoService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function __construct(
        protected EmployeeManagementService $employeeService,
        protected EmployeePhotoService $photoService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Employee::class);

        $business = Business::query()->first();

        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'all');
        $branchId = (string) $request->string('branch_id', '');
        $jobTitle = (string) $request->string('job_title', '');
        $perPage = in_array((int) $request->integer('per_page', 10), [10, 25, 50, 100], true)
            ? (int) $request->integer('per_page', 10)
            : 10;

        $baseQuery = Employee::query()
            ->when($business, fn ($q) => $q->where('business_id', $business->id))
            ->when(! $business, fn ($q) => $q->whereRaw('1 = 0'));

        $metrics = [
            'total' => (clone $baseQuery)->where('employment_status', '!=', 'archived')->count(),
            'active' => (clone $baseQuery)->where('employment_status', 'active')->count(),
            'login_enabled' => (clone $baseQuery)
                ->where('employment_status', '!=', 'archived')
                ->whereHas('user', fn ($q) => $q->where('status', 'active'))
                ->count(),
            'inactive' => (clone $baseQuery)->whereIn('employment_status', ['inactive', 'left_employment'])->count(),
        ];

        $employees = (clone $baseQuery)
            ->with(['primaryBranch:id,name,code,status', 'branches:id,name,code,status', 'user:id,email,status,is_admin'])
            ->when($status === 'all', fn ($q) => $q->where('employment_status', '!=', 'archived'))
            ->when($status === 'active', fn ($q) => $q->where('employment_status', 'active'))
            ->when($status === 'inactive', fn ($q) => $q->whereIn('employment_status', ['inactive', 'left_employment']))
            ->when($status === 'archived', fn ($q) => $q->where('employment_status', 'archived'))
            ->when($branchId !== '', fn ($q) => $q->where(function ($sub) use ($branchId) {
                $sub->where('primary_branch_id', $branchId)
                    ->orWhereHas('branches', fn ($b) => $b->where('branches.id', $branchId));
            }))
            ->when($jobTitle !== '', fn ($q) => $q->where('job_title', $jobTitle))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('display_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('work_email', 'like', "%{$search}%")
                    ->orWhere('telephone', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            }))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->paginate($perPage)
            ->withQueryString();

        $branches = $business
            ? Branch::query()
                ->where('business_id', $business->id)
                ->where('status', '!=', 'archived')
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'status', 'is_main_branch'])
            : collect();

        return Inertia::render('Business::Employees/Index', [
            'employees' => $employees,
            'metrics' => $metrics,
            'branches' => $branches,
            'nextEmployeeCode' => $business ? $this->employeeService->generateNextCode($business) : 'EMP-001',
            'filters' => [
                'search' => $search,
                'status' => $status,
                'branch_id' => $branchId,
                'job_title' => $jobTitle,
                'per_page' => $perPage,
            ],
            'hasBusiness' => $business !== null,
        ]);
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $business = Business::query()->firstOrFail();

        $employee = $this->employeeService->create($business, $request->user(), $request->validated());

        if ($request->hasFile('photo')) {
            $this->photoService->store($employee, $request->file('photo'));
        }

        return redirect()
            ->route('restaurant.employees.index')
            ->with('success', 'Employee created successfully.');
    }

    public function show(Employee $employee): Response
    {
        Gate::authorize('view', $employee);

        $employee->load(['primaryBranch:id,name,code,status', 'branches:id,name,code,status', 'user:id,email,status,is_admin,email_verified_at']);

        $branches = Branch::query()
            ->where('business_id', $employee->business_id)
            ->where('status', '!=', 'archived')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'status', 'is_main_branch']);

        return Inertia::render('Business::Employees/Show', [
            'employee' => $employee,
            'branches' => $branches,
        ]);
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $this->employeeService->update($employee, $request->user(), $request->validated());

        if ($request->hasFile('photo')) {
            $this->photoService->store($employee, $request->file('photo'));
        }

        return back()->with('success', 'Employee profile updated.');
    }

    public function updateStatus(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $validated = $request->validate([
            'employment_status' => ['required', 'string'],
        ]);

        $this->employeeService->updateEmploymentStatus($employee, $request->user(), $validated['employment_status']);

        return back()->with('success', 'Employment status updated.');
    }

    public function toggleAccountStatus(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $validated = $request->validate([
            'status' => ['required', 'in:active,disabled'],
        ]);

        $this->employeeService->toggleAccountStatus($employee, $request->user(), $validated['status']);

        return back()->with('success', $validated['status'] === 'active' ? 'Login access enabled.' : 'Login access disabled.');
    }

    public function storePhoto(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $this->photoService->store($employee, $request->file('photo'));

        return back()->with('success', 'Employee photograph updated.');
    }

    public function destroyPhoto(Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $this->photoService->delete($employee);

        return back()->with('success', 'Employee photograph removed.');
    }

    public function showPhoto(Employee $employee): StreamedResponse
    {
        Gate::authorize('view', $employee);

        abort_unless(
            $employee->profile_photo_path && Storage::disk('local')->exists($employee->profile_photo_path),
            404
        );

        return Storage::disk('local')->response($employee->profile_photo_path);
    }

    public function archive(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('archive', $employee);

        $this->employeeService->archive($employee, $request->user());

        return back()->with('success', 'Employee archived.');
    }

    public function restore(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('archive', $employee);

        $this->employeeService->restore($employee, $request->user());

        return back()->with('success', 'Employee restored.');
    }
}
