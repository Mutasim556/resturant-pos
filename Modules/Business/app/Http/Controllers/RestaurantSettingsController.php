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
use Modules\Business\Models\RbacAuditLog;
use Modules\Business\Models\RestaurantSetting;
use Modules\Business\Services\EffectiveSettingsService;
use Modules\Business\Services\SettingsRegistry;

class RestaurantSettingsController extends Controller
{
    public function __construct(
        protected EffectiveSettingsService $settingsService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RestaurantSetting::class);

        $business = Business::query()->first();
        $scopeType = (string) $request->string('scope_type', 'business');
        $scopeId = (string) $request->string('scope_id', $business?->id ?? '');

        if (! in_array($scopeType, ['business', 'branch', 'counter', 'device'], true)) {
            $scopeType = 'business';
        }
        if ($scopeType === 'business' || $scopeId === '') {
            $scopeType = 'business';
            $scopeId = $business?->id ?? '';
        }

        $effective = $business ? $this->settingsService->resolveAll($business, $scopeType, $scopeId) : [];

        $metrics = [
            'configured' => $business ? RestaurantSetting::query()->where('business_id', $business->id)->count() : 0,
            'active_settings' => count(array_filter(SettingsRegistry::all(), fn ($s) => $s['availability'] === 'active')),
            'branch_overrides' => $business ? RestaurantSetting::query()->where('business_id', $business->id)->where('scope_type', 'branch')->count() : 0,
            'recent_changes' => RbacAuditLog::query()->whereIn('action', ['settings.updated', 'settings.reset'])->count(),
        ];

        $history = RbacAuditLog::query()
            ->with('actor:id,name,email')
            ->whereIn('action', ['settings.updated', 'settings.reset'])
            ->latest('created_at')
            ->limit(20)
            ->get();

        return Inertia::render('Business::Settings/Index', [
            'definitions' => array_values(SettingsRegistry::all()),
            'effective' => $effective,
            'metrics' => $metrics,
            'history' => $history,
            'scope' => [
                'type' => $scopeType,
                'id' => $scopeId,
            ],
            'scopes' => [
                'branches' => $business ? Branch::query()->where('business_id', $business->id)->where('status', '!=', 'archived')->get(['id', 'name', 'code']) : [],
                'counters' => $business ? BillingCounter::query()->where('business_id', $business->id)->where('status', '!=', 'archived')->get(['id', 'name', 'code']) : [],
                'devices' => $business ? Device::query()->where('business_id', $business->id)->where('status', '!=', 'archived')->get(['id', 'name', 'code']) : [],
            ],
            'businessName' => $business?->display_name ?? 'Restaurant POS',
            'hasBusiness' => $business !== null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('update', RestaurantSetting::class);

        $business = Business::query()->firstOrFail();

        $validated = $request->validate([
            'scope_type' => ['required', 'in:business,branch,counter,device'],
            'scope_id' => ['required', 'string', 'max:26'],
            'setting_key' => ['required', 'string', 'max:120'],
            'value' => ['present'],
        ]);

        $this->settingsService->updateSetting(
            $business,
            $request->user(),
            $validated['scope_type'],
            $validated['scope_id'],
            $validated['setting_key'],
            $validated['value']
        );

        return back()->with('success', 'Settings saved successfully.');
    }

    public function reset(Request $request): RedirectResponse
    {
        Gate::authorize('reset', RestaurantSetting::class);

        $business = Business::query()->firstOrFail();

        $validated = $request->validate([
            'scope_type' => ['required', 'in:branch,counter,device'],
            'scope_id' => ['required', 'string', 'max:26'],
            'setting_key' => ['required', 'string', 'max:120'],
        ]);

        $this->settingsService->resetToInherited(
            $business,
            $request->user(),
            $validated['scope_type'],
            $validated['scope_id'],
            $validated['setting_key']
        );

        return back()->with('success', 'Setting restored to inherited value.');
    }
}
