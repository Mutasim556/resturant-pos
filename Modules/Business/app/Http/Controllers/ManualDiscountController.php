<?php

namespace Modules\Business\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantManualDiscountAudit;
use Modules\Business\Models\RestaurantManualDiscountPolicy;
use Modules\Business\Models\RestaurantManualDiscountReason;
use Modules\Business\Models\RestaurantManualDiscountRequest;
use Modules\Business\Services\ManualDiscountEngine;

class ManualDiscountController extends Controller
{
    public function __construct(
        private readonly ManualDiscountEngine $engine,
    ) {}

    public function index(): Response
    {
        $business = Business::query()->firstOrFail();

        $policies = RestaurantManualDiscountPolicy::query()
            ->where('business_id', (string) $business->id)
            ->orderByDesc('id')
            ->get();

        $requests = RestaurantManualDiscountRequest::query()
            ->where('business_id', (string) $business->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $audits = RestaurantManualDiscountAudit::query()
            ->where('business_id', (string) $business->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $branches = Branch::query()
            ->where('business_id', $business->id)
            ->select(['id', 'name'])
            ->get();

        $reasons = RestaurantManualDiscountReason::query()
            ->where('business_id', $business->id)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $metrics = [
            'active_policies' => $policies->where('status', 'active')->whereNull('archived_at')->count(),
            'pending_approvals' => $requests->where('status', ManualDiscountEngine::STATUS_PENDING_APPROVAL)->count(),
            'approved_requests' => $requests->whereIn('status', [ManualDiscountEngine::STATUS_APPROVED, ManualDiscountEngine::STATUS_APPLIED])->count(),
            'denied_requests' => $requests->where('status', ManualDiscountEngine::STATUS_DENIED)->count(),
        ];

        return Inertia::render('Business::Pricing/ManualDiscounts', [
            'policies' => $policies,
            'requests' => $requests,
            'audits' => $audits,
            'branches' => $branches,
            'reasons' => $reasons,
            'metrics' => $metrics,
        ]);
    }

    public function storePolicy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'branch_id' => ['nullable', 'string', 'max:64'],
            'applicable_roles' => ['nullable', 'array'],
            'allow_percentage' => ['boolean'],
            'cashier_max_percentage_bps' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'allow_fixed_amount' => ['boolean'],
            'cashier_max_fixed_pence' => ['nullable', 'integer', 'min:0'],
            'supervisor_max_percentage_bps' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'supervisor_max_fixed_pence' => ['nullable', 'integer', 'min:0'],
            'approval_expiry_seconds' => ['integer', 'min:30', 'max:86400'],
            'allow_self_approval' => ['boolean'],
            'allow_promotion_stacking' => ['boolean'],
            'offline_enabled' => ['boolean'],
            'offline_max_percentage_bps' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'offline_max_fixed_pence' => ['nullable', 'integer', 'min:0'],
        ]);

        $business = Business::query()->firstOrFail();

        RestaurantManualDiscountPolicy::query()->create([
            'policy_uid' => (string) Str::ulid(),
            'business_id' => (string) $business->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'applicable_roles' => $validated['applicable_roles'] ?? ['cashier', 'supervisor', 'manager'],
            'allow_percentage' => (bool) ($validated['allow_percentage'] ?? true),
            'cashier_max_percentage_bps' => $validated['cashier_max_percentage_bps'] ?? null,
            'allow_fixed_amount' => (bool) ($validated['allow_fixed_amount'] ?? true),
            'cashier_max_fixed_pence' => $validated['cashier_max_fixed_pence'] ?? null,
            'supervisor_max_percentage_bps' => $validated['supervisor_max_percentage_bps'] ?? null,
            'supervisor_max_fixed_pence' => $validated['supervisor_max_fixed_pence'] ?? null,
            'approval_expiry_seconds' => $validated['approval_expiry_seconds'] ?? 300,
            'allow_self_approval' => (bool) ($validated['allow_self_approval'] ?? false),
            'allow_promotion_stacking' => (bool) ($validated['allow_promotion_stacking'] ?? false),
            'offline_enabled' => (bool) ($validated['offline_enabled'] ?? false),
            'offline_max_percentage_bps' => $validated['offline_max_percentage_bps'] ?? null,
            'offline_max_fixed_pence' => $validated['offline_max_fixed_pence'] ?? null,
            'status' => 'draft',
            'version_number' => 1,
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('restaurant.pricing.manual-discounts.index')
            ->with('success', 'Manual discount policy draft saved.');
    }

    public function activatePolicy(Request $request, RestaurantManualDiscountPolicy $policy): RedirectResponse
    {
        if (! $request->user()?->is_admin) {
            abort(403, 'Only authorised administrators can activate discount policies.');
        }

        $policy->update([
            'status' => 'active',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
        ]);

        return redirect()->route('restaurant.pricing.manual-discounts.index')
            ->with('success', 'Manual discount policy activated.');
    }

    public function archivePolicy(RestaurantManualDiscountPolicy $policy): RedirectResponse
    {
        $policy->update([
            'status' => 'archived',
            'archived_at' => now(),
        ]);

        return redirect()->route('restaurant.pricing.manual-discounts.index')
            ->with('success', 'Manual discount policy archived.');
    }

    public function requestDiscount(Request $request): JsonResponse
    {
        $business = Business::query()->firstOrFail();

        $req = $this->engine->requestDiscount(array_merge($request->all(), [
            'business_id' => (string) $business->id,
            'requested_by' => $request->user()?->id ?? 0,
        ]));

        return response()->json($req, 201);
    }

    public function approveRequest(Request $request, RestaurantManualDiscountRequest $discountRequest): JsonResponse|RedirectResponse
    {
        $updated = $this->engine->approveRequest($discountRequest, (int) ($request->user()?->id ?? 0));

        if ($request->wantsJson()) {
            return response()->json($updated);
        }

        return redirect()->route('restaurant.pricing.manual-discounts.index')
            ->with('success', 'Discount request approved.');
    }

    public function denyRequest(Request $request, RestaurantManualDiscountRequest $discountRequest): JsonResponse|RedirectResponse
    {
        $updated = $this->engine->denyRequest($discountRequest, (int) ($request->user()?->id ?? 0), (string) $request->input('denial_reason', 'Denied by supervisor'));

        if ($request->wantsJson()) {
            return response()->json($updated);
        }

        return redirect()->route('restaurant.pricing.manual-discounts.index')
            ->with('success', 'Discount request denied.');
    }

    public function applyRequest(Request $request, RestaurantManualDiscountRequest $discountRequest): JsonResponse
    {
        $business = Business::query()->firstOrFail();
        $updated = $this->engine->applyApprovedRequest($discountRequest, array_merge($request->all(), [
            'business_id' => (string) $business->id,
        ]));

        return response()->json($updated);
    }

    public function cancelRequest(Request $request, RestaurantManualDiscountRequest $discountRequest): JsonResponse
    {
        $updated = $this->engine->cancelRequest($discountRequest, (int) ($request->user()?->id ?? 0));

        return response()->json($updated);
    }

    public function updatePolicy(Request $request, RestaurantManualDiscountPolicy $policy): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'branch_id' => ['nullable', 'string', 'max:64'],
            'cashier_max_percentage_bps' => ['required', 'integer', 'min:0', 'max:10000'],
            'cashier_max_fixed_pence' => ['required', 'integer', 'min:0'],
            'supervisor_max_percentage_bps' => ['required', 'integer', 'min:0', 'max:10000'],
            'supervisor_max_fixed_pence' => ['required', 'integer', 'min:0'],
            'offline_enabled' => ['boolean'],
            'offline_max_percentage_bps' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'offline_max_fixed_pence' => ['nullable', 'integer', 'min:0'],
        ]);

        $policy->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'branch_id' => $validated['branch_id'] ?: null,
            'cashier_max_percentage_bps' => (int) $validated['cashier_max_percentage_bps'],
            'cashier_max_fixed_pence' => (int) $validated['cashier_max_fixed_pence'],
            'supervisor_max_percentage_bps' => (int) $validated['supervisor_max_percentage_bps'],
            'supervisor_max_fixed_pence' => (int) $validated['supervisor_max_fixed_pence'],
            'offline_enabled' => (bool) ($validated['offline_enabled'] ?? false),
            'offline_max_percentage_bps' => (int) ($validated['offline_max_percentage_bps'] ?? 0),
            'offline_max_fixed_pence' => (int) ($validated['offline_max_fixed_pence'] ?? 0),
        ]);

        return redirect()->route('restaurant.pricing.manual-discounts.index')
            ->with('success', 'Manual discount policy updated.');
    }

    public function deactivatePolicy(RestaurantManualDiscountPolicy $policy): RedirectResponse
    {
        $policy->update(['status' => 'draft']);

        return redirect()->route('restaurant.pricing.manual-discounts.index')
            ->with('success', 'Manual discount policy deactivated.');
    }

    public function destroyPolicy(RestaurantManualDiscountPolicy $policy): RedirectResponse
    {
        $hasRequests = RestaurantManualDiscountRequest::query()->where('policy_id', $policy->id)->exists();
        if ($hasRequests) {
            $policy->update(['status' => 'archived', 'archived_at' => now()]);
        } else {
            $policy->delete();
        }

        return redirect()->route('restaurant.pricing.manual-discounts.index')
            ->with('success', 'Manual discount policy removed.');
    }

    public function storeReason(Request $request): RedirectResponse|JsonResponse
    {
        $business = Business::query()->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'notes_required' => ['boolean'],
            'display_order' => ['integer', 'min:0'],
        ]);

        $reason = RestaurantManualDiscountReason::query()->create([
            'business_id' => $business->id,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'notes_required' => (bool) ($validated['notes_required'] ?? false),
            'is_active' => true,
            'display_order' => (int) ($validated['display_order'] ?? 0),
        ]);

        if ($request->wantsJson()) {
            return response()->json($reason, 201);
        }

        return redirect()->route('restaurant.pricing.manual-discounts.index')
            ->with('success', 'Discount reason added.');
    }

    public function toggleReason(Request $request, RestaurantManualDiscountReason $reason): RedirectResponse|JsonResponse
    {
        $reason->update(['is_active' => ! $reason->is_active]);

        if ($request->wantsJson()) {
            return response()->json($reason);
        }

        return redirect()->route('restaurant.pricing.manual-discounts.index')
            ->with('success', 'Discount reason updated.');
    }
}
