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
use Modules\Business\Models\Device;
use Modules\Business\Services\DeviceRegistrationService;

class DeviceController extends Controller
{
    public function __construct(
        protected DeviceRegistrationService $deviceService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Device::class);

        $business = Business::query()->first();
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'all');
        $branchId = (string) $request->string('branch_id', '');
        $perPage = in_array((int) $request->integer('per_page', 10), [10, 25, 50, 100], true)
            ? (int) $request->integer('per_page', 10)
            : 10;

        $baseQuery = Device::query()
            ->when($business, fn ($q) => $q->where('business_id', $business->id))
            ->when(! $business, fn ($q) => $q->whereRaw('1 = 0'));

        $metrics = [
            'total' => (clone $baseQuery)->where('status', '!=', 'archived')->count(),
            'registered' => (clone $baseQuery)->where('status', 'registered')->count(),
            'pending' => (clone $baseQuery)->whereIn('status', ['pending_registration', 'pending_approval'])->count(),
            'revoked' => (clone $baseQuery)->where('status', 'revoked')->count(),
        ];

        $devices = (clone $baseQuery)
            ->with(['branch:id,name,code', 'counter:id,name,code', 'latestRegistration:id,device_id,status,expires_at'])
            ->when($status === 'all', fn ($q) => $q->where('status', '!=', 'archived'))
            ->when($status === 'registered', fn ($q) => $q->where('status', 'registered'))
            ->when($status === 'pending', fn ($q) => $q->whereIn('status', ['pending_registration', 'pending_approval']))
            ->when($status === 'suspended', fn ($q) => $q->where('status', 'suspended'))
            ->when($status === 'revoked', fn ($q) => $q->where('status', 'revoked'))
            ->when($status === 'archived', fn ($q) => $q->where('status', 'archived'))
            ->when($branchId !== '', fn ($q) => $q->where('branch_id', $branchId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('device_type', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $branches = $business
            ? Branch::query()->where('business_id', $business->id)->where('status', '!=', 'archived')->orderBy('name')->get(['id', 'name', 'code'])
            : collect();

        $counters = $business
            ? BillingCounter::query()->where('business_id', $business->id)->where('status', 'active')->orderBy('name')->get(['id', 'branch_id', 'name', 'code'])
            : collect();

        return Inertia::render('Business::Devices/Index', [
            'devices' => $devices,
            'metrics' => $metrics,
            'branches' => $branches,
            'counters' => $counters,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'branch_id' => $branchId,
                'per_page' => $perPage,
            ],
            'hasBusiness' => $business !== null,
            'generatedPairingCode' => $request->session()->get('generated_pairing_code'),
            'pairedDeviceName' => $request->session()->get('paired_device_name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Device::class);

        $business = Business::query()->firstOrFail();

        $validated = $request->validate([
            'branch_id' => ['required', 'string', 'max:26'],
            'counter_id' => ['nullable', 'string', 'max:26'],
            'code' => ['nullable', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:120'],
            'device_type' => ['required', 'in:pos_terminal,mobile_pos,kitchen_display,customer_display,admin_device,collection_display,kiosk,branch_server'],
            'location_description' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->deviceService->createRegistration($business, $request->user(), $validated);

        return redirect()
            ->route('restaurant.devices.index')
            ->with('success', 'Device registration created.')
            ->with('generated_pairing_code', $result['pairing_code'])
            ->with('paired_device_name', $result['device']->name);
    }

    public function show(Device $device): Response
    {
        Gate::authorize('view', $device);

        $device->load(['branch:id,name,code', 'counter:id,name,code', 'latestRegistration']);

        return Inertia::render('Business::Devices/Show', [
            'device' => $device,
        ]);
    }

    public function approve(Request $request, Device $device): RedirectResponse
    {
        Gate::authorize('approve', $device);

        $this->deviceService->approve($device, $request->user());

        return back()->with('success', 'Device approved successfully.');
    }

    public function reject(Request $request, Device $device): RedirectResponse
    {
        Gate::authorize('approve', $device);

        $this->deviceService->reject($device, $request->user());

        return back()->with('success', 'Device registration rejected.');
    }

    public function suspend(Request $request, Device $device): RedirectResponse
    {
        Gate::authorize('manage', $device);

        $this->deviceService->suspend($device, $request->user());

        return back()->with('success', 'Device suspended.');
    }

    public function restoreAccess(Request $request, Device $device): RedirectResponse
    {
        Gate::authorize('manage', $device);

        $this->deviceService->restoreAccess($device, $request->user());

        return back()->with('success', 'Device access restored.');
    }

    public function revoke(Request $request, Device $device): RedirectResponse
    {
        Gate::authorize('manage', $device);

        $this->deviceService->revoke($device, $request->user());

        return back()->with('success', 'Device credential revoked.');
    }

    public function archive(Request $request, Device $device): RedirectResponse
    {
        Gate::authorize('manage', $device);

        $this->deviceService->archive($device, $request->user());

        return back()->with('success', 'Device archived.');
    }
}
