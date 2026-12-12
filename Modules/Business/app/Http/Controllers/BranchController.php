<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Http\Requests\StoreBranchRequest;
use Modules\Business\Http\Requests\UpdateBranchRequest;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Services\BranchManagementService;
use Modules\Business\Services\BranchScheduleService;

class BranchController extends Controller
{
    public function __construct(
        protected BranchManagementService $management,
        protected BranchScheduleService $schedule,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Branch::class);
        $business = $this->resolveBusiness($request);

        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = Branch::query()
            ->where('business_id', $business->id)
            ->with(['operatingHours', 'specialHours', 'settings']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('postcode', 'like', "%{$search}%");
            });
        }

        $branches = $query->orderByDesc('is_main_branch')->orderBy('name')->get()->map(
            fn (Branch $b) => [
                'id' => $b->id,
                'code' => $b->code,
                'name' => $b->name,
                'display_name' => $b->display_name ?? $b->name,
                'description' => $b->description,
                'status' => $b->status,
                'trading_status' => $this->schedule->evaluateStatus($b),
                'is_main_branch' => $b->is_main_branch,
                'email' => $b->email,
                'telephone' => $b->telephone,
                'secondary_telephone' => $b->secondary_telephone,
                'address_line_1' => $b->address_line_1,
                'address_line_2' => $b->address_line_2,
                'city' => $b->city,
                'county' => $b->county,
                'postcode' => $b->postcode,
                'country' => $b->country,
                'timezone' => $b->timezone,
                'version' => $b->version,
                'operating_hours' => $b->operatingHours,
                'settings' => $b->settings->pluck('value', 'key'),
                'updated_at' => $b->updated_at?->toIso8601String(),
            ]
        );

        $all = Branch::query()->where('business_id', $business->id)->with(['operatingHours', 'specialHours'])->get();

        return Inertia::render('Business::Branches/Index', [
            'branches' => $branches,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
            'summary' => [
                'total' => $all->where('status', '!=', 'archived')->count(),
                'active' => $all->where('status', 'active')->count(),
                'open' => $all->filter(fn (Branch $b) => $this->schedule->evaluateStatus($b) === 'OPEN')->count(),
                'inactive' => $all->where('status', 'inactive')->count(),
                'archived' => $all->where('status', 'archived')->count(),
            ],
            'activeBranchId' => $request->session()->get('active_branch_id'),
        ]);
    }

    public function store(StoreBranchRequest $request): RedirectResponse
    {
        Gate::authorize('create', Branch::class);
        $business = $this->resolveBusiness($request);

        $data = $request->validated();
        if (! empty($data['code'])) {
            $exists = Branch::query()
                ->where('business_id', $business->id)
                ->where('code', $data['code'])
                ->exists();
            if ($exists) {
                return back()->withErrors(['code' => 'Branch code already exists in this business.']);
            }
        }

        DB::transaction(function () use ($business, $data, $request): void {
            $branch = $this->management->create($business, $data, $request->user()?->id);

            $hours = $request->input('operating_hours', []);
            if (is_array($hours)) {
                foreach ($hours as $row) {
                    $branch->operatingHours()->create([
                        'day_of_week' => (int) ($row['day_of_week'] ?? 0),
                        'is_closed' => (bool) ($row['is_closed'] ?? false),
                        'is_24_hours' => (bool) ($row['is_24_hours'] ?? false),
                        'open_time' => ! empty($row['is_closed']) || ! empty($row['is_24_hours']) ? null : ($row['open_time'] ?? null),
                        'close_time' => ! empty($row['is_closed']) || ! empty($row['is_24_hours']) ? null : ($row['close_time'] ?? null),
                        'crosses_midnight' => (bool) ($row['crosses_midnight'] ?? false),
                        'session_index' => (int) ($row['session_index'] ?? 0),
                    ]);
                }
            }

            $settings = $request->input('settings', []);
            if (is_array($settings)) {
                foreach ($settings as $key => $value) {
                    $branch->settings()->updateOrCreate(
                        ['key' => (string) $key],
                        ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
                    );
                }
            }
        });

        return back()->with('status', 'Branch created successfully.');
    }

    public function show(Request $request, Branch $branch): Response
    {
        $this->ensureBusinessOwnership($request, $branch);
        Gate::authorize('view', $branch);
        $branch->load(['operatingHours', 'specialHours', 'settings']);

        return Inertia::render('Business::Branches/Show', [
            'branch' => [
                'id' => $branch->id,
                'code' => $branch->code,
                'name' => $branch->name,
                'display_name' => $branch->display_name ?? $branch->name,
                'description' => $branch->description,
                'email' => $branch->email,
                'telephone' => $branch->telephone,
                'secondary_telephone' => $branch->secondary_telephone,
                'address_line_1' => $branch->address_line_1,
                'address_line_2' => $branch->address_line_2,
                'city' => $branch->city,
                'county' => $branch->county,
                'postcode' => $branch->postcode,
                'country' => $branch->country,
                'timezone' => $branch->timezone,
                'status' => $branch->status,
                'trading_status' => $this->schedule->evaluateStatus($branch),
                'is_main_branch' => $branch->is_main_branch,
                'version' => $branch->version,
                'operating_hours' => $branch->operatingHours,
                'special_hours' => $branch->specialHours,
                'settings' => $branch->settings->pluck('value', 'key'),
            ],
        ]);
    }

    public function update(UpdateBranchRequest $request, Branch $branch): RedirectResponse
    {
        $this->ensureBusinessOwnership($request, $branch);
        Gate::authorize('update', $branch);

        if ((int) $request->validated('version') !== (int) $branch->version) {
            return back()->withErrors(['version' => 'This branch was updated by another administrator. Please refresh.']);
        }

        $data = $request->validated();
        unset($data['version']);

        $branch->fill($data);
        $branch->version = $branch->version + 1;
        $branch->updated_by = $request->user()?->id;
        $branch->save();

        return back()->with('status', 'Branch details updated.');
    }

    public function updateStatus(Request $request, Branch $branch): RedirectResponse
    {
        $this->ensureBusinessOwnership($request, $branch);
        Gate::authorize('update', $branch);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $branch->status = $validated['status'];
        $branch->version = $branch->version + 1;
        $branch->updated_by = $request->user()?->id;
        $branch->save();

        return back()->with('status', 'Branch status updated.');
    }

    public function updateHours(Request $request, Branch $branch): RedirectResponse
    {
        $this->ensureBusinessOwnership($request, $branch);
        Gate::authorize('update', $branch);

        $validated = $request->validate([
            'hours' => ['required', 'array'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'hours.*.is_closed' => ['required', 'boolean'],
            'hours.*.is_24_hours' => ['required', 'boolean'],
            'hours.*.open_time' => ['nullable', 'date_format:H:i'],
            'hours.*.close_time' => ['nullable', 'date_format:H:i'],
            'hours.*.crosses_midnight' => ['boolean'],
            'hours.*.session_index' => ['integer', 'min:0'],
        ]);

        DB::transaction(function () use ($branch, $validated): void {
            $branch->operatingHours()->delete();
            foreach ($validated['hours'] as $row) {
                $branch->operatingHours()->create([
                    'day_of_week' => $row['day_of_week'],
                    'is_closed' => $row['is_closed'],
                    'is_24_hours' => $row['is_24_hours'],
                    'open_time' => $row['is_closed'] || $row['is_24_hours'] ? null : ($row['open_time'] ?? null),
                    'close_time' => $row['is_closed'] || $row['is_24_hours'] ? null : ($row['close_time'] ?? null),
                    'crosses_midnight' => (bool) ($row['crosses_midnight'] ?? false),
                    'session_index' => $row['session_index'] ?? 0,
                ]);
            }
        });

        return back()->with('status', 'Opening hours saved.');
    }

    public function updateSettings(Request $request, Branch $branch): RedirectResponse
    {
        $this->ensureBusinessOwnership($request, $branch);
        Gate::authorize('update', $branch);

        $validated = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            $branch->settings()->updateOrCreate(
                ['key' => (string) $key],
                ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
            );
        }

        return back()->with('status', 'Branch preferences updated.');
    }

    public function setMain(Request $request, Branch $branch): RedirectResponse
    {
        $this->ensureBusinessOwnership($request, $branch);
        Gate::authorize('update', $branch);

        $this->management->setMainBranch($branch, $request->user()?->id);

        return back()->with('status', 'Main branch updated.');
    }

    public function archive(Request $request, Branch $branch): RedirectResponse
    {
        $this->ensureBusinessOwnership($request, $branch);
        Gate::authorize('update', $branch);

        $branch->status = 'archived';
        $branch->archived_at = now();
        $branch->is_main_branch = false;
        $branch->version = $branch->version + 1;
        $branch->updated_by = $request->user()?->id;
        $branch->save();

        return back()->with('status', 'Branch archived.');
    }

    public function restore(Request $request, Branch $branch): RedirectResponse
    {
        $this->ensureBusinessOwnership($request, $branch);
        Gate::authorize('update', $branch);

        $branch->status = 'inactive';
        $branch->archived_at = null;
        $branch->version = $branch->version + 1;
        $branch->updated_by = $request->user()?->id;
        $branch->save();

        return back()->with('status', 'Branch restored.');
    }

    public function switchContext(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', Branch::class);
        $business = $this->resolveBusiness($request);

        $validated = $request->validate([
            'branch_id' => ['required', 'string'],
        ]);

        $branch = Branch::query()
            ->where('business_id', $business->id)
            ->where('id', $validated['branch_id'])
            ->where('status', '!=', 'archived')
            ->first();

        if (! $branch) {
            return back()->withErrors(['branch_id' => 'Selected branch is not available.']);
        }

        $request->session()->put('active_branch_id', $branch->id);

        return back()->with('status', "Switched branch context to {$branch->name}.");
    }

    protected function resolveBusiness(Request $request): Business
    {
        return Business::query()->firstOrCreate(
            ['code' => 'DEFAULT'],
            [
                'display_name' => config('app.name', 'Restaurant POS'),
                'country' => 'United Kingdom',
                'legal_structure' => 'sole_trader',
                'currency' => 'GBP',
                'display_locale' => 'en-GB',
                'timezone' => 'Europe/London',
                'date_format' => 'DD/MM/YYYY',
                'time_format' => '24h',
                'created_by' => $request->user()?->id,
            ]
        );
    }

    protected function ensureBusinessOwnership(Request $request, Branch $branch): void
    {
        $business = $this->resolveBusiness($request);
        if ($branch->business_id !== $business->id) {
            abort(403);
        }
    }
}
