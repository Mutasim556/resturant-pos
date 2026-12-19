<?php

namespace Modules\Business\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantTaxClassification;
use Modules\Business\Models\RestaurantTaxRate;
use Modules\Business\Models\RestaurantVatRegistration;
use Modules\Business\Services\TaxPolicyResolver;

class VatManagementController extends Controller
{
    public function __construct(
        private readonly TaxPolicyResolver $resolver,
    ) {}

    public function index(): Response
    {
        $business = Business::query()->firstOrFail();

        $registration = RestaurantVatRegistration::query()
            ->where('business_id', $business->id)
            ->orderByDesc('version_number')
            ->first();

        $rates = RestaurantTaxRate::query()
            ->where('business_id', $business->id)
            ->orderByDesc('effective_from')
            ->get();

        $classifications = RestaurantTaxClassification::query()
            ->where('business_id', $business->id)
            ->whereNull('archived_at')
            ->orderByDesc('id')
            ->get();

        $products = RestaurantProduct::query()
            ->where('business_id', $business->id)
            ->select(['id', 'name', 'sku', 'product_type'])
            ->orderBy('name')
            ->get();

        $regStatus = $registration?->registration_status ?? 'unknown';
        $regLabel = match ($regStatus) {
            'unknown' => 'Not Assessed',
            'not_registered' => 'Not Registered',
            'required_pending' => 'Registration Pending',
            'registered' => 'VAT Registered',
            'deregistered' => 'Deregistered',
            'exempt' => 'Exempt',
            default => 'Reassessment Required',
        };

        $stdRate = $rates->where('treatment_category', 'standard_rated')->where('status', 'active')->first();
        $redRate = $rates->where('treatment_category', 'reduced_rated')->where('status', 'active')->first();
        $zeroRate = $rates->where('treatment_category', 'zero_rated')->where('status', 'active')->first();

        $metrics = [
            'standard_rate_bps' => $stdRate ? (int) $stdRate->rate_bps : null,
            'reduced_rate_bps' => $redRate ? (int) $redRate->rate_bps : null,
            'zero_rate_bps' => $zeroRate ? (int) $zeroRate->rate_bps : null,
            'registration_status' => $regStatus,
            'registration_status_label' => $regLabel,
            'reviewed_rules' => $classifications->where('review_status', 'approved')->count(),
            'pending_reviews' => $classifications->where('review_status', 'pending_accountant_review')->count(),
        ];

        return Inertia::render('Business::Pricing/VatManagement', [
            'registration' => $registration,
            'rates' => $rates,
            'classifications' => $classifications,
            'products' => $products,
            'metrics' => $metrics,
        ]);
    }

    public function saveRegistration(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'legal_business_name' => ['required', 'string', 'max:180'],
            'registration_status' => ['required', 'in:unknown,not_registered,required_pending,registered,deregistered,exempt,reassessment_required'],
            'vat_number' => ['nullable', 'string', 'max:32'],
            'effective_from' => ['nullable', 'date'],
            'evidence_reference' => ['nullable', 'string', 'max:500'],
        ]);

        $business = Business::query()->firstOrFail();
        $normalisedVat = $this->resolver->normaliseVatNumber($validated['vat_number'] ?? null);
        $latestVer = (int) RestaurantVatRegistration::query()->where('business_id', $business->id)->max('version_number');

        RestaurantVatRegistration::query()->create([
            'registration_uid' => (string) Str::ulid(),
            'business_id' => (string) $business->id,
            'legal_business_name' => $validated['legal_business_name'],
            'registration_status' => $validated['registration_status'],
            'vat_number' => $normalisedVat,
            'effective_from' => $validated['effective_from'] ?? null,
            'evidence_reference' => $validated['evidence_reference'] ?? null,
            'review_status' => 'draft',
            'version_number' => $latestVer + 1,
        ]);

        return redirect()->route('restaurant.pricing.vat.index')
            ->with('success', 'VAT registration draft saved.');
    }

    public function storeRate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:120'],
            'treatment_category' => ['required', 'in:standard_rated,reduced_rated,zero_rated,exempt,outside_scope'],
            'rate_bps' => ['required', 'integer', 'min:0', 'max:10000'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after:effective_from'],
        ]);

        $business = Business::query()->firstOrFail();
        $from = Carbon::parse($validated['effective_from'], 'UTC');
        $to = ! empty($validated['effective_to']) ? Carbon::parse($validated['effective_to'], 'UTC') : null;

        $this->resolver->assertNoOverlappingRate((string) $business->id, $validated['treatment_category'], $from, $to);

        RestaurantTaxRate::query()->create([
            'rate_uid' => (string) Str::ulid(),
            'business_id' => (string) $business->id,
            'code' => $validated['code'],
            'name' => $validated['name'],
            'treatment_category' => $validated['treatment_category'],
            'rate_bps' => $validated['rate_bps'],
            'jurisdiction' => 'UK',
            'effective_from' => $from,
            'effective_to' => $to,
            'version_number' => 1,
            'status' => 'active',
        ]);

        return redirect()->route('restaurant.pricing.vat.index')
            ->with('success', 'Effective-dated VAT rate saved.');
    }

    public function storeClassification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:150'],
            'eat_in_treatment' => ['required', 'string', 'max:40'],
            'takeaway_treatment' => ['required', 'string', 'max:40'],
            'delivery_treatment' => ['required', 'string', 'max:40'],
            'supply_type' => ['required', 'in:single_supply,multiple_supplies,principal_with_ancillary,unresolved'],
            'supporting_reference' => ['nullable', 'string', 'max:500'],
        ]);

        $business = Business::query()->firstOrFail();

        RestaurantTaxClassification::query()->create([
            'classification_uid' => (string) Str::ulid(),
            'business_id' => (string) $business->id,
            'code' => $validated['code'],
            'name' => $validated['name'],
            'treatment_category' => $validated['eat_in_treatment'],
            'eat_in_treatment' => $validated['eat_in_treatment'],
            'takeaway_treatment' => $validated['takeaway_treatment'],
            'delivery_treatment' => $validated['delivery_treatment'],
            'supply_type' => $validated['supply_type'],
            'supporting_reference' => $validated['supporting_reference'] ?? null,
            'review_status' => 'draft',
            'version_number' => 1,
        ]);

        return redirect()->route('restaurant.pricing.vat.index')
            ->with('success', 'Tax classification draft created.');
    }

    public function simulate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classification_id' => ['nullable', 'integer'],
            'supply_context' => ['required', 'in:eat_in,takeaway,collection,delivery'],
        ]);

        $business = Business::query()->firstOrFail();
        $classification = ! empty($validated['classification_id'])
            ? RestaurantTaxClassification::query()->where('business_id', $business->id)->find($validated['classification_id'])
            : null;

        return response()->json($this->resolver->resolve(
            (string) $business->id,
            $classification,
            $validated['supply_context']
        ));
    }
}
