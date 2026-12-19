<?php

declare(strict_types=1);

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Services\CouponCodeNormalizer;

class CouponController extends Controller
{
    public function __construct(
        private readonly CouponCodeNormalizer $normalizer
    ) {}

    public function index(Request $request): Response
    {
        $businessId = (int) ($request->user()?->business_id ?? 1);

        $coupons = DB::table('restaurant_coupons')
            ->where('business_id', $businessId)
            ->orderByDesc('id')
            ->get();

        $promotions = DB::table('restaurant_promotions')
            ->where('business_id', $businessId)
            ->select('id', 'internal_name as name', 'code')
            ->orderBy('internal_name')
            ->get();

        $reservations = DB::table('restaurant_coupon_reservations')
            ->where('business_id', $businessId)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $metrics = [
            'total' => $coupons->whereNull('deleted_at')->count(),
            'draft' => $coupons->whereNull('deleted_at')->where('lifecycle_status', 'draft')->count(),
            'committed' => (int) $coupons->whereNull('deleted_at')->sum('committed_count'),
            'reserved' => (int) $coupons->whereNull('deleted_at')->sum('reserved_count'),
            'archived' => $coupons->whereNotNull('deleted_at')->count(),
        ];

        return Inertia::render('Business::Pricing/Coupons', [
            'coupons' => $coupons,
            'promotions' => $promotions,
            'reservations' => $reservations,
            'metrics' => $metrics,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $businessId = (int) ($request->user()?->business_id ?? 1);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'display_code' => ['required', 'string', 'max:32'],
            'description' => ['nullable', 'string', 'max:1000'],
            'promotion_id' => ['nullable', 'integer'],
            'code_mode' => ['required', 'string', 'in:manual,generated,public,single_use,limited_use,unlimited_use,verified_customer'],
            'total_limit' => ['nullable', 'integer', 'min:0'],
            'per_customer_limit' => ['nullable', 'integer', 'min:0'],
            'requires_verified_identity' => ['boolean'],
            'requires_first_order' => ['boolean'],
        ]);

        $normalized = $this->normalizer->normalize($validated['display_code']);

        $exists = DB::table('restaurant_coupons')
            ->where('business_id', $businessId)
            ->where('normalized_code', $normalized)
            ->exists();

        if ($exists) {
            return back()->withErrors(['display_code' => "Coupon code {$normalized} already exists for this business."]);
        }

        DB::table('restaurant_coupons')->insert([
            'uuid' => (string) Str::uuid(),
            'business_id' => $businessId,
            'promotion_id' => $validated['promotion_id'] ?? null,
            'display_code' => trim($validated['display_code']),
            'normalized_code' => $normalized,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'code_mode' => $validated['code_mode'],
            'lifecycle_status' => 'draft',
            'total_limit' => $validated['total_limit'] ?? null,
            'per_customer_limit' => $validated['per_customer_limit'] ?? null,
            'requires_verified_identity' => (bool) ($validated['requires_verified_identity'] ?? false),
            'requires_first_order' => (bool) ($validated['requires_first_order'] ?? false),
            'committed_count' => 0,
            'reserved_count' => 0,
            'version' => 1,
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Coupon {$normalized} saved as draft.");
    }

    public function update(Request $request, int $coupon): RedirectResponse
    {
        $businessId = (int) ($request->user()?->business_id ?? 1);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'display_code' => ['required', 'string', 'max:32'],
            'description' => ['nullable', 'string', 'max:1000'],
            'promotion_id' => ['nullable', 'integer'],
            'code_mode' => ['required', 'string', 'in:manual,generated,public,single_use,limited_use,unlimited_use,verified_customer'],
            'total_limit' => ['nullable', 'integer', 'min:0'],
            'per_customer_limit' => ['nullable', 'integer', 'min:0'],
            'requires_verified_identity' => ['boolean'],
            'requires_first_order' => ['boolean'],
        ]);

        $normalized = $this->normalizer->normalize($validated['display_code']);

        $exists = DB::table('restaurant_coupons')
            ->where('business_id', $businessId)
            ->where('normalized_code', $normalized)
            ->where('id', '!=', $coupon)
            ->exists();

        if ($exists) {
            return back()->withErrors(['display_code' => "Coupon code {$normalized} already exists for this business."]);
        }

        DB::table('restaurant_coupons')
            ->where('id', $coupon)
            ->where('business_id', $businessId)
            ->update([
                'promotion_id' => $validated['promotion_id'] ?? null,
                'display_code' => trim($validated['display_code']),
                'normalized_code' => $normalized,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'code_mode' => $validated['code_mode'],
                'total_limit' => $validated['total_limit'] ?? null,
                'per_customer_limit' => $validated['per_customer_limit'] ?? null,
                'requires_verified_identity' => (bool) ($validated['requires_verified_identity'] ?? false),
                'requires_first_order' => (bool) ($validated['requires_first_order'] ?? false),
                'version' => DB::raw('version + 1'),
                'updated_by' => $request->user()?->id,
                'updated_at' => now(),
            ]);

        return back()->with('success', "Coupon {$normalized} updated.");
    }

    public function archive(Request $request, int $coupon): RedirectResponse
    {
        $businessId = (int) ($request->user()?->business_id ?? 1);
        DB::table('restaurant_coupons')
            ->where('id', $coupon)
            ->where('business_id', $businessId)
            ->update(['lifecycle_status' => 'archived', 'deleted_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Coupon archived.');
    }

    public function restore(Request $request, int $coupon): RedirectResponse
    {
        $businessId = (int) ($request->user()?->business_id ?? 1);
        DB::table('restaurant_coupons')
            ->where('id', $coupon)
            ->where('business_id', $businessId)
            ->update(['lifecycle_status' => 'draft', 'deleted_at' => null, 'updated_at' => now()]);

        return back()->with('success', 'Coupon restored to draft.');
    }
}
