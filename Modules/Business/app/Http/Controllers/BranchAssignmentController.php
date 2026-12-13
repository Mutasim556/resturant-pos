<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;
use Modules\Business\Models\EmployeeBranchAssignment;
use Modules\Business\Models\RbacAuditLog;
use Modules\Business\Services\BranchAssignmentService;

class BranchAssignmentController extends Controller
{
    public function __construct(
        protected BranchAssignmentService $assignmentService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', EmployeeBranchAssignment::class);

        $business = Business::query()->first();
        $tab = (string) $request->string('tab', 'employees');
        $search = trim((string) $request->string('search'));

        $employees = Employee::query()
            ->when($business, fn ($q) => $q->where('business_id', $business->id))
            ->where('employment_status', '!=', 'archived')
            ->with([
                'primaryBranch:id,name,code,status',
                'user:id,email,status,is_admin',
                'branchAssignments' => fn ($q) => $q->where('status', 'active')->with('branch:id,name,code,status'),
            ])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            }))
            ->orderBy('first_name')
            ->get();

        $branches = $business
            ? Branch::query()
                ->where('business_id', $business->id)
                ->where('status', '!=', 'archived')
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'status', 'is_main_branch'])
            : collect();

        $activeAssignments = EmployeeBranchAssignment::query()
            ->when($business, fn ($q) => $q->where('business_id', $business->id))
            ->where('status', 'active')
            ->with(['employee:id,first_name,last_name,employee_code,job_title', 'branch:id,name,code'])
            ->latest()
            ->get();

        $history = RbacAuditLog::query()
            ->with('actor:id,name,email')
            ->whereIn('action', ['branch.assigned', 'branch.transferred', 'branch.revoked'])
            ->latest('created_at')
            ->limit(30)
            ->get();

        $assignedEmployeeCount = $employees->filter(fn ($e) => $e->branchAssignments->isNotEmpty())->count();
        $multiBranchCount = $employees->filter(fn ($e) => $e->branchAssignments->pluck('branch_id')->unique()->count() > 1)->count();

        return Inertia::render('Business::BranchAssignments/Index', [
            'employees' => $employees,
            'branches' => $branches,
            'assignments' => $activeAssignments,
            'history' => $history,
            'metrics' => [
                'assigned_employees' => $assignedEmployeeCount,
                'active_assignments' => $activeAssignments->count(),
                'multi_branch_employees' => $multiBranchCount,
                'unassigned_employees' => $employees->count() - $assignedEmployeeCount,
            ],
            'filters' => [
                'tab' => $tab,
                'search' => $search,
            ],
            'hasBusiness' => $business !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage', EmployeeBranchAssignment::class);

        $validated = $request->validate([
            'employee_id' => ['required', 'string', 'max:26'],
            'branch_ids' => ['required', 'array', 'min:1'],
            'branch_ids.*' => ['string', 'max:26'],
            'primary_branch_id' => ['nullable', 'string', 'max:26'],
            'assignment_type' => ['required', 'in:permanent,temporary'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'assignment_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $employee = Employee::query()->findOrFail($validated['employee_id']);
        $this->assignmentService->assign($employee, $request->user(), $validated);

        return back()->with('success', 'Branch assignments saved successfully.');
    }

    public function transfer(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('manage', EmployeeBranchAssignment::class);

        $validated = $request->validate([
            'branch_id' => ['required', 'string', 'max:26'],
            'keep_previous_access' => ['boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $destination = Branch::query()->findOrFail($validated['branch_id']);
        $this->assignmentService->transferPrimary(
            $employee,
            $destination,
            $request->user(),
            (bool) ($validated['keep_previous_access'] ?? true),
            $validated['reason'] ?? null
        );

        return back()->with('success', 'Employee transferred successfully.');
    }

    public function revoke(Request $request, EmployeeBranchAssignment $assignment): RedirectResponse
    {
        Gate::authorize('revoke', $assignment);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->assignmentService->revoke($assignment, $request->user(), $validated['reason'] ?? null);

        return back()->with('success', 'Branch access revoked.');
    }
}
