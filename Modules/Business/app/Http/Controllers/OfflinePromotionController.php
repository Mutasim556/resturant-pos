<?php

namespace Modules\Business\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantOfflinePromotionPolicy;
use Modules\Business\Models\RestaurantPromotion;
use Modules\Business\Models\RestaurantPromotionQuotaEvent;
use Modules\Business\Models\RestaurantPromotionQuotaGrant;
use Modules\Business\Services\OfflinePromotionPolicyEngine;

class OfflinePromotionController extends Controller
{
    public function __construct(
        private readonly OfflinePromotionPolicyEngine $engine,
    ) {}

    public function index(): Response
    {
        $business = Business::query()->firstOrFail();

        $policies = RestaurantOfflinePromotionPolicy::query()
            ->where('business_id', (string) $business->id)
            ->orderByDesc('id')
            ->get();

        $grants = RestaurantPromotionQuotaGrant::query()
            ->where('business_id', (string) $business->id)
            ->orderByDesc('id')
            ->get();

        $events = RestaurantPromotionQuotaEvent::query()
            ->where('business_id', (string) $business->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $promotions = RestaurantPromotion::query()
            ->where('business_id', (string) $business->id)
            ->whereNull('archived_at')
            ->select(['id', 'code', 'internal_name', 'current_version_number'])
            ->get();

        $branches = Branch::query()
            ->where('business_id', $business->id)
            ->select(['id', 'name'])
            ->get();

        $metrics = [
            'offline_enabled_promotions' => $policies->where('status', 'active')->where('connectivity_mode', '!=', 'ONLINE_ONLY')->count(),
            'active_quota_grants' => $grants->where('status', 'ACTIVE')->count(),
            'pending_sync_events' => $events->where('status', 'PENDING')->count(),
            'conflicts_requiring_review' => $events->where('status', 'CONFLICT')->count(),
        ];

        return Inertia::render('Business::Pricing/OfflinePromotions', [
            'policies' => $policies,
            'grants' => $grants,
            'events' => $events,
            'promotions' => $promotions,
            'branches' => $branches,
            'metrics' => $metrics,
        ]);
    }

    public function storePolicy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'promotion_id' => ['required', 'integer'],
            'promotion_version_number' => ['integer', 'min:1'],
            'branch_id' => ['nullable', 'string', 'max:64'],
            'connectivity_mode' => ['required', 'string', 'in:ONLINE_ONLY,BRANCH_OFFLINE_ALLOWED,DEVICE_OFFLINE_ALLOWED,DISABLED'],
            'category' => ['required', 'string', 'in:DETERMINISTIC,GLOBALLY_LIMITED,CUSTOMER_SPECIFIC,ONLINE_ONLY'],
            'max_snapshot_age_seconds' => ['integer', 'min:60', 'max:86400'],
            'authority_expiry_seconds' => ['integer', 'min:60', 'max:604800'],
            'requires_quota_grant' => ['boolean'],
            'requires_customer_verification' => ['boolean'],
        ]);

        $business = Business::query()->firstOrFail();

        RestaurantOfflinePromotionPolicy::query()->create([
            'policy_uid' => (string) Str::ulid(),
            'business_id' => (string) $business->id,
            'promotion_id' => $validated['promotion_id'],
            'promotion_version_number' => $validated['promotion_version_number'] ?? 1,
            'branch_id' => $validated['branch_id'] ?? null,
            'connectivity_mode' => $validated['connectivity_mode'],
            'category' => $validated['category'],
            'max_snapshot_age_seconds' => $validated['max_snapshot_age_seconds'] ?? 3600,
            'authority_expiry_seconds' => $validated['authority_expiry_seconds'] ?? 14400,
            'requires_quota_grant' => (bool) ($validated['requires_quota_grant'] ?? false),
            'requires_customer_verification' => (bool) ($validated['requires_customer_verification'] ?? false),
            'status' => 'draft',
            'version_number' => 1,
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('restaurant.pricing.offline-promotions.index')
            ->with('success', 'Offline promotion policy draft saved.');
    }

    public function activatePolicy(Request $request, RestaurantOfflinePromotionPolicy $policy): RedirectResponse
    {
        if (! $request->user()?->is_admin) {
            abort(403, 'Only authorised administrators can activate offline promotion policies.');
        }

        $policy->update([
            'status' => 'active',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
        ]);

        return redirect()->route('restaurant.pricing.offline-promotions.index')
            ->with('success', 'Offline promotion policy activated.');
    }
}
