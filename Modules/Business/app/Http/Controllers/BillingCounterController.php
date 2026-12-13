<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\BillingCounter;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\Employee;
use Modules\Business\Services\BillingCounterService;

class BillingCounterController extends Controller
{
    public function __construct(
        protected BillingCounterService $counterService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', BillingCounter::class);

        $business = Business::query()->first();
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'all');
        $branchId = (string) $request->string('branch_id', '');
        $perPage = in_array((int) $request->integer('per_page', 10), [10, 25, 50, 100], true)
            ? (int) $request->integer('per_page', 10)
            : 10;

        $baseQuery = BillingCounter::query()
            ->when($business, fn ($q) => $q->where('business_id', $business->id))
            ->when(! $business, fn ($q) => $q->whereRaw('1 = 0'));

        $metrics = [
            'total' => (clone $baseQuery)->where('status', '!=', 'archived')->count(),
            'active' => (clone $baseQuery)->where('status', 'active')->count(),
            'inactive' => (clone $baseQuery)->where('status', 'inactive')->count(),
            'configured' => (clone $baseQuery)->where('status', '!=', 'archived')->whereNotNull('location_description')->count(),
        ];

        $counters = (clone $baseQuery)
            ->with(['branch:id,name,code,status'])
            ->withCount(['employeeAssignments' => fn ($q) => $q->where('status', 'active')])
            ->when($status === 'all', fn ($q) => $q->where('status', '!=', 'archived'))
            ->when($status === 'active', fn ($q) => $q->where('status', 'active'))
            ->when($status === 'inactive', fn ($q) => $q->where('status', 'inactive'))
            ->when($status === 'archived', fn ($q) => $q->where('status', 'archived'))
            ->when($branchId !== '', fn ($q) => $q->where('branch_id', $branchId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('counter_type', 'like', "%{$search}%")
                    ->orWhere('location_description', 'like', "%{$search}%");
            }))
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $branches = $business
            ? Branch::query()->where('business_id', $business->id)->where('status', '!=', 'archived')->orderBy('name')->get(['id', 'name', 'code', 'status'])
            : collect();

        $employees = $business
            ? Employee::query()->where('business_id', $business->id)->where('employment_status', 'active')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'employee_code', 'job_title'])
            : collect();

        return Inertia::render('Business::Counters/Index', [
            'counters' => $counters,
            'metrics' => $metrics,
            'branches' => $branches,
            'employees' => $employees,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'branch_id' => $branchId,
                'per_page' => $perPage,
            ],
            'hasBusiness' => $business !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', BillingCounter::class);

        $business = Business::query()->firstOrFail();

        $validated = $request->validate([
            'branch_id' => ['required', 'string', 'max:26'],
            'code' => ['nullable', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:120'],
            'display_name' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'counter_type' => ['required', 'in:main_billing,takeaway,dine_in,telephone,collection,mobile_pos,backup,general'],
            'location_description' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive'],
            'is_default' => ['boolean'],
            'colour_variant' => ['nullable', 'string', 'max:32'],
            'settings' => ['nullable', 'array'],
            'employee_ids' => ['nullable', 'array'],
            'employee_ids.*' => ['string', 'max:26'],
        ]);

        $this->counterService->create($business, $request->user(), $validated);

        return redirect()
            ->route('restaurant.counters.index')
            ->with('success', 'Counter created successfully.');
    }

    public function show(BillingCounter $counter): Response
    {
        Gate::authorize('view', $counter);

        $counter->load([
            'branch:id,name,code,status',
            'employeeAssignments' => fn ($q) => $q->where('status', 'active')->with('employee:id,first_name,last_name,employee_code,job_title'),
        ]);

        return Inertia::render('Business::Counters/Show', [
            'counter' => $counter,
        ]);
    }

    public function update(Request $request, BillingCounter $counter): RedirectResponse
    {
        Gate::authorize('update', $counter);

        $validated = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:120'],
            'display_name' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'counter_type' => ['required', 'in:main_billing,takeaway,dine_in,telephone,collection,mobile_pos,backup,general'],
            'location_description' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive'],
            'is_default' => ['boolean'],
            'colour_variant' => ['nullable', 'string', 'max:32'],
            'settings' => ['nullable', 'array'],
            'employee_ids' => ['nullable', 'array'],
            'employee_ids.*' => ['string', 'max:26'],
        ]);

        $this->counterService->update($counter, $request->user(), $validated);

        return back()->with('success', 'Counter details updated.');
    }

    public function setDefault(Request $request, BillingCounter $counter): RedirectResponse
    {
        Gate::authorize('update', $counter);

        $this->counterService->setDefault($counter, $request->user());

        return back()->with('success', 'Default counter updated.');
    }

    public function updateStatus(Request $request, BillingCounter $counter): RedirectResponse
    {
        Gate::authorize('update', $counter);

        $validated = $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        $this->counterService->updateStatus($counter, $request->user(), $validated['status']);

        return back()->with('success', $validated['status'] === 'active' ? 'Counter activated.' : 'Counter deactivated.');
    }

    public function archive(Request $request, BillingCounter $counter): RedirectResponse
    {
        Gate::authorize('archive', $counter);

        $this->counterService->updateStatus($counter, $request->user(), 'archived');

        return back()->with('success', 'Counter archived.');
    }

    public function restore(Request $request, BillingCounter $counter): RedirectResponse
    {
        Gate::authorize('archive', $counter);

        $this->counterService->updateStatus($counter, $request->user(), 'active');

        return back()->with('success', 'Counter restored.');
    }
}
