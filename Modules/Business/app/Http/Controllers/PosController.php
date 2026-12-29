<?php

declare(strict_types=1);

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $business = DB::table('businesses')->where('id', $businessId)->first();
        $branch = DB::table('branches')->where('business_id', $businessId)->orderBy('id')->first();

        $categories = DB::table('restaurant_categories')
            ->where('business_id', $businessId)
            ->orderBy('name')
            ->select('id', 'name', 'slug', 'parent_id')
            ->get()
            ->map(fn ($c) => [
                'id' => (string) $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'parent_id' => $c->parent_id !== null ? (string) $c->parent_id : null,
            ]);

        $products = DB::table('restaurant_products')
            ->where('business_id', $businessId)
            ->orderBy('name')
            ->select(
                'id',
                'category_id',
                'name',
                'sku',
                'barcode',
                'product_type',
                'base_price_pence',
                'image_path',
                'status'
            )
            ->get();

        $variants = Schema::hasTable('restaurant_product_variants')
            ? DB::table('restaurant_product_variants')
                ->where('business_id', $businessId)
                ->select('id', 'product_id', 'name', 'sku', 'barcode', 'price_pence', 'status')
                ->get()
                ->groupBy('product_id')
            : collect();

        $favouriteIds = Schema::hasTable('restaurant_pos_favourites')
            ? DB::table('restaurant_pos_favourites')
                ->where('business_id', $businessId)
                ->where('user_id', $userId)
                ->pluck('product_id')
                ->map(fn ($id) => (string) $id)
                ->values()
                ->all()
            : [];

        $categoryPivot = Schema::hasTable('restaurant_category_product')
            ? DB::table('restaurant_category_product')
                ->select('product_id', 'category_id')
                ->get()
                ->groupBy('product_id')
            : collect();

        $enrichedProducts = $products->map(function ($p) use ($variants) {
            $pVariants = $variants->get($p->id, collect())->values()->all();
            $primaryCatId = $p->category_id !== null ? (string) $p->category_id : null;

            return [
                'id' => (string) $p->id,
                'category_id' => $primaryCatId,
                'category_ids' => $primaryCatId !== null ? [$primaryCatId] : [],
                'name' => $p->name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'product_type' => $p->product_type,
                'base_price_pence' => $p->base_price_pence !== null ? (int) $p->base_price_pence : null,
                'image_path' => $p->image_path,
                'status' => $p->status,
                'variants' => $pVariants,
                'allergen_status' => 'unknown',
            ];
        });

        $draft = Schema::hasTable('restaurant_pos_draft_carts')
            ? DB::table('restaurant_pos_draft_carts')
                ->where('business_id', $businessId)
                ->where('user_id', $userId)
                ->where('status', 'draft')
                ->first()
            : null;

        $policyBusinessId = (string) ($business?->id ?? \Modules\Business\Models\Business::query()->first()?->id ?? $businessId);

        $manualDiscountPolicy = Schema::hasTable('restaurant_manual_discount_policies')
            ? \Modules\Business\Models\RestaurantManualDiscountPolicy::query()
                ->where('business_id', $policyBusinessId)
                ->where('status', 'active')
                ->whereNull('archived_at')
                ->orderByDesc('id')
                ->first()
            : null;

        $discountReasons = Schema::hasTable('restaurant_manual_discount_reasons')
            ? \Modules\Business\Models\RestaurantManualDiscountReason::query()
                ->whereIn('business_id', array_unique([$policyBusinessId, (string) $businessId]))
                ->where('is_active', true)
                ->orderBy('display_order')
                ->orderBy('id')
                ->get(['id', 'name', 'notes_required'])
            : collect();

        $heldCarts = Schema::hasTable('restaurant_pos_draft_carts')
            ? DB::table('restaurant_pos_draft_carts')
                ->where('business_id', $businessId)
                ->where('status', 'held')
                ->orderByDesc('held_at')
                ->limit(20)
                ->get(['draft_uid', 'hold_uid', 'hold_reference', 'hold_reason', 'hold_notes', 'held_at', 'subtotal_pence', 'lines_json', 'order_context_json'])
                ->map(fn ($h) => [
                    'draft_uid' => $h->draft_uid,
                    'hold_uid' => $h->hold_uid,
                    'hold_reference' => $h->hold_reference,
                    'hold_reason' => $h->hold_reason,
                    'hold_notes' => $h->hold_notes,
                    'held_at' => $h->held_at,
                    'subtotal_pence' => (int) $h->subtotal_pence,
                    'line_count' => count(json_decode((string) ($h->lines_json ?? '[]'), true) ?: []),
                    'order_context' => json_decode((string) ($h->order_context_json ?? 'null'), true),
                ])
            : collect();

        return Inertia::render('Business::Pos/Workspace', [
            'context' => [
                'business_name' => $business->name ?? 'Spice N Grill',
                'branch_name' => $branch->name ?? 'Southampton',
                'timezone' => 'Europe/London',
                'cashier_name' => $user?->name ?? 'Cashier',
                'connectivity_status' => 'ONLINE',
            ],
            'categories' => $categories,
            'products' => $enrichedProducts,
            'favouriteProductIds' => $favouriteIds,
            'draftCart' => $draft ? [
                'draft_uid' => $draft->draft_uid,
                'version' => (int) $draft->version,
                'lines' => json_decode((string) ($draft->lines_json ?? '[]'), true) ?: [],
                'order_context' => json_decode((string) ($draft->order_context_json ?? 'null'), true),
                'subtotal_pence' => (int) $draft->subtotal_pence,
            ] : null,
            'manualDiscountPolicy' => $manualDiscountPolicy ? [
                'id' => $manualDiscountPolicy->id,
                'name' => $manualDiscountPolicy->name,
                'version' => $manualDiscountPolicy->version,
                'cashier_max_percent_bps' => (int) $manualDiscountPolicy->cashier_max_percentage_bps,
                'cashier_max_fixed_pence' => (int) $manualDiscountPolicy->cashier_max_fixed_pence,
                'supervisor_max_percent_bps' => (int) $manualDiscountPolicy->supervisor_max_percentage_bps,
                'supervisor_max_fixed_pence' => (int) $manualDiscountPolicy->supervisor_max_fixed_pence,
                'stackable_with_promotions' => (bool) $manualDiscountPolicy->stackable_with_promotions,
                'offline_max_percent_bps' => (int) $manualDiscountPolicy->offline_max_percentage_bps,
                'offline_max_fixed_pence' => (int) $manualDiscountPolicy->offline_max_fixed_pence,
            ] : null,
            'discountReasons' => $discountReasons,
            'heldCarts' => $heldCarts,
        ]);
    }

    public function toggleFavourite(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'product_id' => ['required', 'string', 'max:64'],
        ]);
        $productId = (string) $validated['product_id'];

        $productExists = DB::table('restaurant_products')
            ->where('id', $productId)
            ->where('business_id', $businessId)
            ->exists();

        if (!$productExists) {
            return response()->json(['error' => 'Product not found in business scope.'], 404);
        }

        $existing = DB::table('restaurant_pos_favourites')
            ->where('business_id', $businessId)
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            DB::table('restaurant_pos_favourites')->where('id', $existing->id)->delete();
            $favourited = false;
        } else {
            DB::table('restaurant_pos_favourites')->insert([
                'business_id' => $businessId,
                'user_id' => $userId,
                'product_id' => $productId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $favourited = true;
        }

        $favouriteIds = DB::table('restaurant_pos_favourites')
            ->where('business_id', $businessId)
            ->where('user_id', $userId)
            ->pluck('product_id')
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();

        return response()->json([
            'favourited' => $favourited,
            'favourite_product_ids' => $favouriteIds,
        ]);
    }

    public function lookupBarcode(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $code = trim((string) $request->query('code', ''));

        if ($code === '' || strlen($code) > 64) {
            return response()->json(['status' => 'INVALID_BARCODE', 'message' => 'Enter a valid barcode.'], 422);
        }

        // Exact string match preserving leading zeros
        $productMatches = DB::table('restaurant_products')
            ->where('business_id', $businessId)
            ->where('barcode', $code)
            ->get();

        $variantMatches = Schema::hasTable('restaurant_product_variants')
            ? DB::table('restaurant_product_variants')
                ->where('business_id', $businessId)
                ->where('barcode', $code)
                ->get()
            : collect();

        $totalMatches = $productMatches->count() + $variantMatches->count();
        if ($totalMatches === 0) {
            return response()->json(['status' => 'NOT_FOUND', 'message' => "No product found for barcode {$code}."], 404);
        }
        if ($totalMatches > 1) {
            return response()->json(['status' => 'AMBIGUOUS_BARCODE', 'message' => "Multiple items match barcode {$code}."], 409);
        }

        if ($variantMatches->count() === 1) {
            $v = $variantMatches->first();
            if (($v->status ?? 'active') === 'sold_out') {
                return response()->json(['status' => 'SOLD_OUT', 'message' => 'Matched variant is sold out.'], 422);
            }

            return response()->json(['status' => 'FOUND', 'type' => 'variant', 'product_id' => (int) $v->product_id, 'variant_id' => (int) $v->id]);
        }

        $p = $productMatches->first();
        if (($p->status ?? 'active') === 'sold_out') {
            return response()->json(['status' => 'SOLD_OUT', 'message' => "{$p->name} is sold out."], 422);
        }

        return response()->json(['status' => 'FOUND', 'type' => 'product', 'product_id' => (int) $p->id]);
    }

    public function saveDraftCart(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'expected_version' => ['nullable', 'integer', 'min:0'],
            'lines' => ['present', 'array', 'max:200'],
            'lines.*.line_id' => ['required', 'string', 'max:64'],
            'lines.*.product_id' => ['required', 'string', 'max:64'],
            'lines.*.variant_id' => ['nullable', 'string', 'max:64'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'lines.*.notes' => ['nullable', 'string', 'max:250'],
            'lines.*.modifiers' => ['nullable', 'array'],
        ]);

        return DB::transaction(function () use ($businessId, $userId, $validated) {
            $draft = DB::table('restaurant_pos_draft_carts')
                ->where('business_id', $businessId)
                ->where('user_id', $userId)
                ->where('status', 'draft')
                ->lockForUpdate()
                ->first();

            if ($draft !== null && isset($validated['expected_version']) && (int) $draft->version !== (int) $validated['expected_version']) {
                return response()->json([
                    'status' => 'VERSION_CONFLICT',
                    'message' => 'Draft cart was modified elsewhere. Refresh to recover latest version.',
                    'current_version' => (int) $draft->version,
                ], 409);
            }

            $sanitizedLines = [];
            $subtotalPence = 0;

            foreach ($validated['lines'] as $line) {
                $product = DB::table('restaurant_products')
                    ->where('id', (string) $line['product_id'])
                    ->where('business_id', $businessId)
                    ->first();

                if ($product === null || ($product->status ?? 'active') === 'sold_out') {
                    return response()->json(['status' => 'PRODUCT_UNAVAILABLE', 'message' => 'One or more products are unavailable or sold out.'], 422);
                }

                $unitPrice = $product->base_price_pence !== null ? (int) $product->base_price_pence : null;
                $variantName = null;
                if (!empty($line['variant_id']) && Schema::hasTable('restaurant_product_variants')) {
                    $variant = DB::table('restaurant_product_variants')
                        ->where('id', (string) $line['variant_id'])
                        ->where('product_id', $product->id)
                        ->where('business_id', $businessId)
                        ->first();
                    if ($variant === null || ($variant->status ?? 'active') === 'sold_out') {
                        return response()->json(['status' => 'VARIANT_UNAVAILABLE', 'message' => 'Selected variant is unavailable.'], 422);
                    }
                    $unitPrice = $variant->price_pence !== null ? (int) $variant->price_pence : $unitPrice;
                    $variantName = $variant->name;
                }

                if ($unitPrice === null || $unitPrice < 0) {
                    return response()->json(['status' => 'PRICE_NOT_CONFIGURED', 'message' => "{$product->name} has no configured price."], 422);
                }

                $qty = (int) $line['quantity'];
                $lineTotal = $unitPrice * $qty;
                $subtotalPence += $lineTotal;

                $sanitizedLines[] = [
                    'line_id' => $line['line_id'],
                    'product_id' => (string) $product->id,
                    'product_name' => $product->name,
                    'variant_id' => $line['variant_id'] ?? null,
                    'variant_name' => $variantName,
                    'unit_price_pence' => $unitPrice,
                    'quantity' => $qty,
                    'notes' => isset($line['notes']) ? trim((string) $line['notes']) : '',
                    'modifiers' => $line['modifiers'] ?? [],
                    'line_total_pence' => $lineTotal,
                ];
            }

            if ($draft === null) {
                $draftUid = (string) Str::ulid();
                $newVersion = 1;
                DB::table('restaurant_pos_draft_carts')->insert([
                    'draft_uid' => $draftUid,
                    'business_id' => $businessId,
                    'user_id' => $userId,
                    'version' => $newVersion,
                    'status' => 'draft',
                    'lines_json' => json_encode($sanitizedLines, JSON_THROW_ON_ERROR),
                    'subtotal_pence' => $subtotalPence,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $draftUid = $draft->draft_uid;
                $newVersion = (int) $draft->version + 1;
                DB::table('restaurant_pos_draft_carts')
                    ->where('id', $draft->id)
                    ->update([
                        'version' => $newVersion,
                        'lines_json' => json_encode($sanitizedLines, JSON_THROW_ON_ERROR),
                        'subtotal_pence' => $subtotalPence,
                        'updated_at' => now(),
                    ]);
            }

            return response()->json([
                'status' => 'SAVED',
                'draft_uid' => $draftUid,
                'version' => $newVersion,
                'lines' => $sanitizedLines,
                'subtotal_pence' => $subtotalPence,
            ]);
        });
    }

    public function clearDraftCart(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $draft = DB::table('restaurant_pos_draft_carts')
            ->where('business_id', $businessId)
            ->where('user_id', $userId)
            ->where('status', 'draft')
            ->first();

        if ($draft !== null) {
            DB::table('restaurant_pos_draft_carts')
                ->where('id', $draft->id)
                ->update([
                    'version' => (int) $draft->version + 1,
                    'lines_json' => '[]',
                    'subtotal_pence' => 0,
                    'updated_at' => now(),
                ]);
        }

        return response()->json(['status' => 'CLEARED', 'version' => $draft ? ((int) $draft->version + 1) : 1]);
    }

    public function saveOrderContext(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'expected_version' => ['nullable', 'integer', 'min:1'],
            'order_type' => ['required', 'string', 'in:dine_in,takeaway,collection,telephone,delivery'],
            'order_channel' => ['nullable', 'string', 'in:pos,telephone'],
            'fulfilment_method' => ['nullable', 'string', 'in:dine_in,takeaway,collection,delivery'],
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'table_reference' => ['nullable', 'string', 'max:32'],
            'guest_reference' => ['nullable', 'string', 'max:64'],
            'delivery_postcode' => ['nullable', 'string', 'max:16'],
            'delivery_address' => ['nullable', 'string', 'max:250'],
            'order_instructions' => ['nullable', 'string', 'max:250'],
        ]);

        $orderType = $validated['order_type'];
        $channel = $orderType === 'telephone' ? 'telephone' : ($validated['order_channel'] ?? 'pos');
        $fulfilment = $orderType === 'telephone'
            ? ($validated['fulfilment_method'] ?? null)
            : $orderType;

        if ($orderType === 'telephone' && !in_array($fulfilment, ['collection', 'delivery'], true)) {
            return response()->json([
                'status' => 'FULFILMENT_REQUIRED',
                'message' => 'Telephone orders must specify collection or delivery fulfilment.',
            ], 422);
        }

        if ($fulfilment === 'delivery' && (empty(trim((string) ($validated['delivery_postcode'] ?? ''))) || empty(trim((string) ($validated['delivery_address'] ?? ''))))) {
            return response()->json([
                'status' => 'DELIVERY_DETAILS_REQUIRED',
                'message' => 'Delivery postcode and address are required for delivery fulfilment.',
            ], 422);
        }

        // Data minimisation: retain only fields relevant to the active order context
        $cleanContext = [
            'order_type' => $orderType,
            'order_channel' => $channel,
            'fulfilment_method' => $fulfilment,
            'guest_reference' => isset($validated['guest_reference']) ? trim((string) $validated['guest_reference']) : null,
            'order_instructions' => isset($validated['order_instructions']) ? trim((string) $validated['order_instructions']) : null,
        ];

        if ($fulfilment === 'dine_in') {
            $cleanContext['guest_count'] = $validated['guest_count'] ?? 1;
            $cleanContext['table_reference'] = isset($validated['table_reference']) ? trim((string) $validated['table_reference']) : null;
        }

        if ($fulfilment === 'delivery') {
            $cleanContext['delivery_postcode'] = strtoupper(trim((string) $validated['delivery_postcode']));
            $cleanContext['delivery_address'] = trim((string) $validated['delivery_address']);
        }

        return DB::transaction(function () use ($businessId, $userId, $validated, $cleanContext) {
            $draft = DB::table('restaurant_pos_draft_carts')
                ->where('business_id', $businessId)
                ->where('user_id', $userId)
                ->where('status', 'draft')
                ->lockForUpdate()
                ->first();

            if ($draft !== null && isset($validated['expected_version']) && (int) $draft->version !== (int) $validated['expected_version']) {
                return response()->json([
                    'status' => 'VERSION_CONFLICT',
                    'message' => 'Draft cart was modified elsewhere.',
                    'current_version' => (int) $draft->version,
                ], 409);
            }

            if ($draft === null) {
                $draftUid = (string) Str::ulid();
                $newVersion = 1;
                DB::table('restaurant_pos_draft_carts')->insert([
                    'draft_uid' => $draftUid,
                    'business_id' => $businessId,
                    'user_id' => $userId,
                    'version' => $newVersion,
                    'status' => 'draft',
                    'lines_json' => '[]',
                    'order_context_json' => json_encode($cleanContext, JSON_THROW_ON_ERROR),
                    'subtotal_pence' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $draftUid = $draft->draft_uid;
                $newVersion = (int) $draft->version + 1;
                DB::table('restaurant_pos_draft_carts')
                    ->where('id', $draft->id)
                    ->update([
                        'version' => $newVersion,
                        'order_context_json' => json_encode($cleanContext, JSON_THROW_ON_ERROR),
                        'updated_at' => now(),
                    ]);
            }

            return response()->json([
                'status' => 'CONTEXT_SAVED',
                'draft_uid' => $draftUid,
                'version' => $newVersion,
                'order_context' => $cleanContext,
            ]);
        });
    }

    public function pricingPreview(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $business = DB::table('businesses')->where('id', $businessId)->first();
        $policyBusinessId = (string) ($business?->id ?? \Modules\Business\Models\Business::query()->first()?->id ?? $businessId);

        $validated = $request->validate([
            'draft_uid' => ['nullable', 'string', 'max:64'],
            'draft_version' => ['required', 'integer', 'min:0'],
            'lines' => ['present', 'array', 'max:200'],
            'lines.*.line_id' => ['required', 'string', 'max:64'],
            'lines.*.product_id' => ['required', 'string', 'max:64'],
            'lines.*.variant_id' => ['nullable', 'string', 'max:64'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'lines.*.modifiers' => ['nullable', 'array'],
            'order_context' => ['nullable', 'array'],
            'coupon_code' => ['nullable', 'string', 'max:64'],
            'manual_discount_pence' => ['nullable', 'integer', 'min:0'],
        ]);

        $linesInput = $validated['lines'];
        $resolvedLines = [];
        $blockingErrors = [];
        $originalSubtotalPence = 0;

        foreach ($linesInput as $line) {
            $product = DB::table('restaurant_products')->where('id', $line['product_id'])->first();
            if (! $product) {
                $blockingErrors[] = "Product {$line['product_id']} not found.";
                continue;
            }

            $unitPricePence = null;
            $variantName = null;
            if (! empty($line['variant_id'])) {
                $variant = DB::table('restaurant_product_variants')
                    ->where('id', $line['variant_id'])
                    ->where('product_id', $product->id)
                    ->first();
                if (! $variant) {
                    $blockingErrors[] = "Variant {$line['variant_id']} not found for {$product->name}.";
                    continue;
                }
                $variantName = $variant->name;
                $rawVariantPrice = $variant->price_pence ?? $variant->base_price_pence ?? null;
                $unitPricePence = $rawVariantPrice !== null ? (int) $rawVariantPrice : null;
            } else {
                $rawProductPrice = $product->base_price_pence ?? $product->price_pence ?? null;
                $unitPricePence = $rawProductPrice !== null ? (int) $rawProductPrice : null;
            }

            if ($unitPricePence === null || $unitPricePence < 0) {
                $blockingErrors[] = "Price not configured for {$product->name}" . ($variantName ? " ({$variantName})" : '') . '.';
                continue;
            }

            $qty = (int) $line['quantity'];
            $lineTotalPence = $unitPricePence * $qty;
            $originalSubtotalPence += $lineTotalPence;

            $resolvedLines[] = [
                'line_id' => $line['line_id'],
                'product_id' => (string) $product->id,
                'product_name' => $product->name,
                'variant_id' => $line['variant_id'] ?? null,
                'variant_name' => $variantName,
                'quantity' => $qty,
                'unit_price_pence' => $unitPricePence,
                'modifier_total_pence' => 0,
                'original_line_pence' => $lineTotalPence,
                'discount_allocated_pence' => 0,
                'adjusted_line_pence' => $lineTotalPence,
                'tax_treatment' => 'STANDARD_20',
            ];
        }

        $manualDiscountPence = min($originalSubtotalPence, (int) ($validated['manual_discount_pence'] ?? 0));
        $promotionDiscountPence = 0;
        $couponDiscountPence = 0;
        $appliedOffers = [];
        $excludedOffers = [];

        // Check active VAT registration for synthetic/development VAT calculation
        $vatReg = Schema::hasTable('restaurant_vat_registrations')
            ? DB::table('restaurant_vat_registrations')->where('business_id', $policyBusinessId)->first()
            : null;
        $vatEnabled = $vatReg ? (bool) ($vatReg->is_vat_registered ?? false) : false;

        $totalDiscountPence = min($originalSubtotalPence, $promotionDiscountPence + $couponDiscountPence + $manualDiscountPence);
        $grossTotalPence = max(0, $originalSubtotalPence - $totalDiscountPence);

        // Inclusive 20% VAT bucket rounding: round(gross * 20 / 120)
        $vatTotalPence = $vatEnabled ? (int) round(($grossTotalPence * 20) / 120) : 0;
        $netTotalPence = $grossTotalPence - $vatTotalPence;

        return response()->json([
            'calculation_id' => 'calc_' . \Illuminate\Support\Str::ulid(),
            'draft_uid' => $validated['draft_uid'] ?? null,
            'draft_version' => (int) $validated['draft_version'],
            'status' => count($blockingErrors) > 0 ? 'BLOCKED' : 'VALID',
            'currency' => 'GBP',
            'calculated_at' => now()->toIso8601String(),
            'connectivity_status' => 'ONLINE',
            'calculation_source' => 'LARAVEL_AUTHORITATIVE',
            'original_subtotal_pence' => $originalSubtotalPence,
            'promotion_discount_pence' => $promotionDiscountPence,
            'coupon_discount_pence' => $couponDiscountPence,
            'manual_discount_pence' => $manualDiscountPence,
            'charges_pence' => 0,
            'gross_total_pence' => $grossTotalPence,
            'vat_enabled' => $vatEnabled,
            'vat_total_pence' => $vatTotalPence,
            'net_total_pence' => $netTotalPence,
            'vat_buckets' => [
                [
                    'treatment' => $vatEnabled ? 'Standard-rated (20%)' : 'VAT disabled (Non-VAT policy)',
                    'rate_bps' => $vatEnabled ? 2000 : 0,
                    'gross_pence' => $grossTotalPence,
                    'net_pence' => $netTotalPence,
                    'vat_pence' => $vatTotalPence,
                ],
            ],
            'lines' => $resolvedLines,
            'applied_offers' => $appliedOffers,
            'excluded_offers' => $excludedOffers,
            'blocking_errors' => $blockingErrors,
        ]);
    }

    public function holdDraftCart(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'draft_uid' => ['required', 'string', 'max:64'],
            'version' => ['required', 'integer', 'min:0'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'hold_reason' => ['nullable', 'string', 'max:120'],
            'hold_notes' => ['nullable', 'string', 'max:500'],
            'guest_reference' => ['nullable', 'string', 'max:120'],
            'pricing_snapshot' => ['nullable', 'array'],
        ]);

        // Idempotent replay check
        $existingByKey = DB::table('restaurant_pos_draft_carts')
            ->where('idempotency_key', $validated['idempotency_key'])
            ->first();
        if ($existingByKey) {
            return response()->json([
                'status' => 'HELD',
                'idempotent_replay' => true,
                'draft_uid' => $existingByKey->draft_uid,
                'hold_uid' => $existingByKey->hold_uid,
                'hold_reference' => $existingByKey->hold_reference,
                'held_at' => $existingByKey->held_at,
                'subtotal_pence' => (int) $existingByKey->subtotal_pence,
            ]);
        }

        return DB::transaction(function () use ($validated, $businessId, $userId) {
            $draft = DB::table('restaurant_pos_draft_carts')
                ->where('draft_uid', $validated['draft_uid'])
                ->where('business_id', $businessId)
                ->where('status', 'draft')
                ->lockForUpdate()
                ->first();

            if (! $draft) {
                $draft = DB::table('restaurant_pos_draft_carts')
                    ->where('business_id', $businessId)
                    ->where('user_id', $userId)
                    ->where('status', 'draft')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();
            }

            if (! $draft) {
                return response()->json(['status' => 'NOT_FOUND', 'message' => 'Active draft cart not found.'], 404);
            }

            $lines = json_decode((string) ($draft->lines_json ?? '[]'), true) ?: [];
            if (count($lines) === 0) {
                return response()->json(['status' => 'EMPTY_CART', 'message' => 'Cannot hold an empty cart.'], 422);
            }

            $holdUid = (string) \Illuminate\Support\Str::ulid();
            $holdRef = 'HLD-' . str_pad((string) $draft->id, 6, '0', STR_PAD_LEFT);
            $heldAt = now();

            $orderContext = json_decode((string) ($draft->order_context_json ?? '{}'), true) ?: [];
            if (! empty($validated['guest_reference'])) {
                $orderContext['customer_reference'] = $validated['guest_reference'];
            }

            DB::table('restaurant_pos_draft_carts')
                ->where('id', $draft->id)
                ->update([
                    'status' => 'held',
                    'hold_uid' => $holdUid,
                    'hold_reference' => $holdRef,
                    'hold_reason' => $validated['hold_reason'] ?? null,
                    'hold_notes' => $validated['hold_notes'] ?? null,
                    'held_by_user_id' => $userId,
                    'held_at' => $heldAt,
                    'pricing_snapshot_json' => isset($validated['pricing_snapshot']) ? json_encode($validated['pricing_snapshot']) : null,
                    'order_context_json' => json_encode($orderContext),
                    'idempotency_key' => $validated['idempotency_key'],
                    'version' => ((int) $draft->version) + 1,
                    'updated_at' => $heldAt,
                ]);

            return response()->json([
                'status' => 'HELD',
                'draft_uid' => $draft->draft_uid,
                'hold_uid' => $holdUid,
                'hold_reference' => $holdRef,
                'hold_reason' => $validated['hold_reason'] ?? null,
                'hold_notes' => $validated['hold_notes'] ?? null,
                'held_at' => $heldAt->toIso8601String(),
                'subtotal_pence' => (int) $draft->subtotal_pence,
                'line_count' => count($lines),
                'order_context' => $orderContext,
            ]);
        });
    }

    public function listHeldCarts(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $search = trim((string) $request->query('search', ''));

        $query = DB::table('restaurant_pos_draft_carts')
            ->where('business_id', $businessId)
            ->where('status', 'held')
            ->orderByDesc('held_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('hold_reference', 'like', "%{$search}%")
                    ->orWhere('hold_reason', 'like', "%{$search}%")
                    ->orWhere('order_context_json', 'like', "%{$search}%");
            });
        }

        $items = $query->limit(50)->get()->map(fn ($h) => [
            'draft_uid' => $h->draft_uid,
            'hold_uid' => $h->hold_uid,
            'hold_reference' => $h->hold_reference,
            'hold_reason' => $h->hold_reason,
            'hold_notes' => $h->hold_notes,
            'held_at' => $h->held_at,
            'subtotal_pence' => (int) $h->subtotal_pence,
            'lines' => json_decode((string) ($h->lines_json ?? '[]'), true) ?: [],
            'line_count' => count(json_decode((string) ($h->lines_json ?? '[]'), true) ?: []),
            'order_context' => json_decode((string) ($h->order_context_json ?? 'null'), true),
            'fencing_token' => (int) ($h->fencing_token ?? 0),
            'assigned_terminal_id' => $h->assigned_terminal_id,
            'lease_uid' => $h->lease_uid,
        ]);

        return response()->json(['held_carts' => $items]);
    }

    public function resumeHeldCart(Request $request, string $draftUid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        return DB::transaction(function () use ($draftUid, $businessId, $userId) {
            $held = DB::table('restaurant_pos_draft_carts')
                ->where('draft_uid', $draftUid)
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->first();

            if (! $held) {
                return response()->json(['status' => 'NOT_FOUND', 'message' => 'Held cart not found.'], 404);
            }

            if ($held->status !== 'held') {
                return response()->json([
                    'status' => 'CONFLICT_ALREADY_RESUMED',
                    'message' => 'This held cart has already been resumed or is currently locked by another session.',
                ], 409);
            }

            $leaseUid = 'lease_' . \Illuminate\Support\Str::ulid();
            $newFencingToken = ((int) ($held->fencing_token ?? 0)) + 1;
            $newVersion = ((int) $held->version) + 1;

            DB::table('restaurant_pos_draft_carts')
                ->where('business_id', $businessId)
                ->where('user_id', $userId)
                ->where('status', 'draft')
                ->where('id', '!=', $held->id)
                ->update([
                    'status' => 'discarded',
                    'updated_at' => now(),
                ]);

            DB::table('restaurant_pos_draft_carts')
                ->where('id', $held->id)
                ->update([
                    'status' => 'draft',
                    'user_id' => $userId,
                    'lease_uid' => $leaseUid,
                    'fencing_token' => $newFencingToken,
                    'lease_owner_user_id' => $userId,
                    'lease_expires_at' => now()->addMinutes(30),
                    'version' => $newVersion,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'status' => 'RESUMED',
                'draft_uid' => $held->draft_uid,
                'hold_reference' => $held->hold_reference,
                'lease_uid' => $leaseUid,
                'fencing_token' => $newFencingToken,
                'version' => $newVersion,
                'lines' => json_decode((string) ($held->lines_json ?? '[]'), true) ?: [],
                'order_context' => json_decode((string) ($held->order_context_json ?? 'null'), true),
                'subtotal_pence' => (int) $held->subtotal_pence,
            ]);
        });
    }

    public function transferHeldCart(Request $request, string $draftUid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);

        $validated = $request->validate([
            'destination_terminal_id' => ['required', 'string', 'max:64'],
            'reason' => ['nullable', 'string', 'max:250'],
        ]);

        return DB::transaction(function () use ($draftUid, $businessId, $validated) {
            $held = DB::table('restaurant_pos_draft_carts')
                ->where('draft_uid', $draftUid)
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->first();

            if (! $held) {
                return response()->json(['status' => 'NOT_FOUND', 'message' => 'Held cart not found.'], 404);
            }

            if ($held->status !== 'held') {
                return response()->json([
                    'status' => 'CONFLICT_LOCKED',
                    'message' => 'Cannot transfer an actively resumed cart. Return it to held state first.',
                ], 409);
            }

            $newFencingToken = ((int) ($held->fencing_token ?? 0)) + 1;
            $newVersion = ((int) $held->version) + 1;

            DB::table('restaurant_pos_draft_carts')
                ->where('id', $held->id)
                ->update([
                    'transferred_from_terminal_id' => $held->assigned_terminal_id,
                    'assigned_terminal_id' => $validated['destination_terminal_id'],
                    'transferred_at' => now(),
                    'fencing_token' => $newFencingToken,
                    'version' => $newVersion,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'status' => 'TRANSFERRED',
                'draft_uid' => $held->draft_uid,
                'hold_reference' => $held->hold_reference,
                'assigned_terminal_id' => $validated['destination_terminal_id'],
                'fencing_token' => $newFencingToken,
                'version' => $newVersion,
            ]);
        });
    }

    public function releaseHeldCartLease(Request $request, string $draftUid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);

        $validated = $request->validate([
            'lease_uid' => ['required', 'string', 'max:64'],
            'fencing_token' => ['required', 'integer', 'min:1'],
        ]);

        return DB::transaction(function () use ($draftUid, $businessId, $validated) {
            $cart = DB::table('restaurant_pos_draft_carts')
                ->where('draft_uid', $draftUid)
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->first();

            if (! $cart || $cart->lease_uid !== $validated['lease_uid'] || (int) $cart->fencing_token !== (int) $validated['fencing_token']) {
                return response()->json(['status' => 'STALE_LEASE', 'message' => 'Lease is invalid or superseded.'], 409);
            }

            DB::table('restaurant_pos_draft_carts')
                ->where('id', $cart->id)
                ->update([
                    'status' => 'held',
                    'lease_uid' => null,
                    'lease_owner_user_id' => null,
                    'lease_expires_at' => null,
                    'updated_at' => now(),
                ]);

            return response()->json(['status' => 'RELEASED', 'draft_uid' => $cart->draft_uid]);
        });
    }

    public function recoveryIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);

        $policy = DB::table('hold_expiry_policies')
            ->where('business_id', $businessId)
            ->orderByDesc('version')
            ->first();
        $draftTtlMinutes = (int) ($policy->draft_ttl_minutes ?? 240);

        $items = DB::table('restaurant_pos_draft_carts')
            ->where('business_id', $businessId)
            ->whereIn('status', ['held', 'draft'])
            ->whereNotNull('hold_reference')
            ->orderByDesc('held_at')
            ->limit(50)
            ->get()
            ->map(function ($h) use ($draftTtlMinutes) {
                $heldAt = $h->held_at ? \Illuminate\Support\Carbon::parse($h->held_at) : null;
                $draftExpired = $heldAt ? $heldAt->copy()->addMinutes($draftTtlMinutes)->isPast() : false;
                $leaseExpired = $h->lease_expires_at ? \Illuminate\Support\Carbon::parse($h->lease_expires_at)->isPast() : false;

                return [
                    'draft_uid' => $h->draft_uid,
                    'hold_reference' => $h->hold_reference,
                    'status' => $h->status,
                    'version' => (int) $h->version,
                    'fencing_token' => (int) ($h->fencing_token ?? 0),
                    'lease_uid' => $h->lease_uid,
                    'lease_state' => $h->lease_uid ? ($leaseExpired ? 'LEASE_EXPIRED' : 'LEASE_ACTIVE') : 'UNCLAIMED',
                    'draft_expiry_state' => $draftExpired ? 'DRAFT_EXPIRED' : 'WITHIN_TTL',
                    'pricing_state' => 'HISTORICAL_SNAPSHOT_ONLY',
                    'subtotal_pence' => (int) $h->subtotal_pence,
                    'line_count' => count(json_decode((string) ($h->lines_json ?? '[]'), true) ?: []),
                    'held_at' => $h->held_at,
                ];
            });

        $audits = DB::table('hold_recovery_audits')
            ->where('business_id', $businessId)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json([
            'items' => $items,
            'audits' => $audits,
            'policy_version' => (int) ($policy->version ?? 1),
        ]);
    }

    public function recoveryRestore(Request $request, string $draftUid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'expected_version' => ['required', 'integer', 'min:0'],
            'expected_lease_token' => ['required', 'integer', 'min:0'],
            'reason_code' => ['nullable', 'string', 'max:120'],
        ]);

        return DB::transaction(function () use ($draftUid, $businessId, $userId, $validated) {
            $cart = DB::table('restaurant_pos_draft_carts')
                ->where('draft_uid', $draftUid)
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->first();

            if (! $cart) {
                return response()->json(['status' => 'NOT_FOUND', 'message' => 'Hold record not found.'], 404);
            }

            if ((int) $cart->version !== (int) $validated['expected_version'] || (int) ($cart->fencing_token ?? 0) !== (int) $validated['expected_lease_token']) {
                return response()->json(['status' => 'CONFLICT', 'message' => 'Stale fencing token or draft version.'], 409);
            }

            DB::table('restaurant_pos_draft_carts')
                ->where('business_id', $businessId)
                ->where('user_id', $userId)
                ->where('status', 'draft')
                ->where('id', '!=', $cart->id)
                ->update(['status' => 'discarded', 'updated_at' => now()]);

            $newFencing = ((int) ($cart->fencing_token ?? 0)) + 1;
            $newVersion = ((int) $cart->version) + 1;
            $leaseUid = 'lease_' . \Illuminate\Support\Str::ulid();

            DB::table('restaurant_pos_draft_carts')
                ->where('id', $cart->id)
                ->update([
                    'status' => 'draft',
                    'user_id' => $userId,
                    'lease_uid' => $leaseUid,
                    'fencing_token' => $newFencing,
                    'lease_owner_user_id' => $userId,
                    'lease_expires_at' => now()->addMinutes(30),
                    'version' => $newVersion,
                    'updated_at' => now(),
                ]);

            DB::table('hold_recovery_audits')->insert([
                'audit_ulid' => 'aud_' . \Illuminate\Support\Str::ulid(),
                'business_id' => $businessId,
                'hold_draft_uid' => $cart->draft_uid,
                'action' => 'HOLD_RESTORED',
                'actor_user_id' => $userId,
                'before_version' => (int) $cart->version,
                'after_version' => $newVersion,
                'reason_code' => $validated['reason_code'] ?? 'RECOVERY_RESTORE',
                'created_at' => now(),
            ]);

            return response()->json([
                'status' => 'RESTORED',
                'draft_uid' => $cart->draft_uid,
                'version' => $newVersion,
                'fencing_token' => $newFencing,
                'lease_uid' => $leaseUid,
                'pricing_state' => 'HISTORICAL_SNAPSHOT_ONLY',
                'lines' => json_decode((string) ($cart->lines_json ?? '[]'), true) ?: [],
                'order_context' => json_decode((string) ($cart->order_context_json ?? 'null'), true),
            ]);
        });
    }

    public function recoveryDiscard(Request $request, string $draftUid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'reason_code' => ['required', 'string', 'max:120'],
        ]);

        return DB::transaction(function () use ($draftUid, $businessId, $userId, $validated) {
            $cart = DB::table('restaurant_pos_draft_carts')
                ->where('draft_uid', $draftUid)
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->first();

            if (! $cart) {
                return response()->json(['status' => 'NOT_FOUND', 'message' => 'Hold record not found.'], 404);
            }

            $newVersion = ((int) $cart->version) + 1;
            DB::table('restaurant_pos_draft_carts')
                ->where('id', $cart->id)
                ->update([
                    'status' => 'discarded',
                    'version' => $newVersion,
                    'updated_at' => now(),
                ]);

            DB::table('hold_recovery_audits')->insert([
                'audit_ulid' => 'aud_' . \Illuminate\Support\Str::ulid(),
                'business_id' => $businessId,
                'hold_draft_uid' => $cart->draft_uid,
                'action' => 'HOLD_DISCARDED',
                'actor_user_id' => $userId,
                'before_version' => (int) $cart->version,
                'after_version' => $newVersion,
                'reason_code' => $validated['reason_code'],
                'created_at' => now(),
            ]);

            return response()->json(['status' => 'DISCARDED', 'draft_uid' => $cart->draft_uid]);
        });
    }

    public function recoveryReconcile(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);

        $validated = $request->validate([
            'operation_ulid' => ['required', 'string', 'max:64'],
            'hold_draft_uid' => ['required', 'string', 'max:64'],
            'op_type' => ['required', 'string', 'max:32'],
        ]);

        $existing = DB::table('hold_recovery_operations')
            ->where('operation_ulid', $validated['operation_ulid'])
            ->first();

        if ($existing) {
            return response()->json(['status' => 'RECONCILED_EXISTING', 'operation' => $existing]);
        }

        DB::table('hold_recovery_operations')->insert([
            'operation_ulid' => $validated['operation_ulid'],
            'business_id' => $businessId,
            'hold_draft_uid' => $validated['hold_draft_uid'],
            'op_type' => $validated['op_type'],
            'status' => 'COMPLETED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 'RECONCILED_NEW', 'operation_ulid' => $validated['operation_ulid']], 201);
    }

    public function repriceHeldCartPreview(Request $request, string $draftUid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);

        $held = DB::table('restaurant_pos_draft_carts')
            ->where('draft_uid', $draftUid)
            ->where('business_id', $businessId)
            ->first();

        if (! $held) {
            return response()->json(['status' => 'NOT_FOUND', 'message' => 'Held cart not found.'], 404);
        }

        $lines = json_decode((string) ($held->lines_json ?? '[]'), true) ?: [];
        $diffs = [];
        $blockersCount = 0;
        $savedSubtotalPence = (int) $held->subtotal_pence;
        $repricedSubtotalPence = 0;

        foreach ($lines as $line) {
            $product = DB::table('restaurant_products')->where('id', $line['product_id'])->first();
            $currentUnitPence = null;
            $status = 'OK';

            if (! $product || ($product->status ?? 'active') === 'sold_out') {
                $status = 'UNAVAILABLE';
                $blockersCount++;
            } elseif (! empty($line['variant_id'])) {
                $variant = DB::table('restaurant_product_variants')->where('id', $line['variant_id'])->first();
                if (! $variant) {
                    $status = 'UNAVAILABLE';
                    $blockersCount++;
                } else {
                    $raw = $variant->price_pence ?? $variant->base_price_pence ?? null;
                    $currentUnitPence = $raw !== null ? (int) $raw : null;
                }
            } else {
                $raw = $product->base_price_pence ?? $product->price_pence ?? null;
                $currentUnitPence = $raw !== null ? (int) $raw : null;
            }

            if ($status === 'OK' && ($currentUnitPence === null || $currentUnitPence < 0)) {
                $status = 'UNRESOLVED_PRICE';
                $blockersCount++;
            }

            $qty = (int) ($line['quantity'] ?? 1);
            $savedUnitPence = (int) ($line['unit_price_pence'] ?? 0);
            $savedLinePence = $savedUnitPence * $qty;
            $repricedLinePence = ($currentUnitPence ?? $savedUnitPence) * $qty;
            $repricedSubtotalPence += $repricedLinePence;

            $diffs[] = [
                'line_id' => $line['line_id'],
                'product_name' => $product?->name ?? 'Unknown',
                'variant_name' => $line['variant_name'] ?? null,
                'quantity' => $qty,
                'saved_unit_pence' => $savedUnitPence,
                'current_unit_pence' => $currentUnitPence,
                'delta_pence' => $repricedLinePence - $savedLinePence,
                'status' => $status,
            ];
        }

        $evalUlid = 'eval_' . \Illuminate\Support\Str::ulid();
        DB::table('hold_reprice_evaluations')->insert([
            'evaluation_ulid' => $evalUlid,
            'hold_draft_uid' => $held->draft_uid,
            'business_id' => $businessId,
            'base_hold_version' => (int) $held->version,
            'evaluated_at' => now(),
            'status' => 'PENDING_CONFIRMATION',
            'saved_snapshot_json' => json_encode(['subtotal_pence' => $savedSubtotalPence]),
            'repriced_snapshot_json' => json_encode(['subtotal_pence' => $repricedSubtotalPence]),
            'diffs_json' => json_encode($diffs),
            'blockers_count' => $blockersCount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'evaluation_ulid' => $evalUlid,
            'draft_uid' => $held->draft_uid,
            'hold_reference' => $held->hold_reference,
            'base_hold_version' => (int) $held->version,
            'fencing_token' => (int) ($held->fencing_token ?? 0),
            'status' => 'PENDING_CONFIRMATION',
            'saved_total_pence' => $savedSubtotalPence,
            'repriced_total_pence' => $repricedSubtotalPence,
            'delta_pence' => $repricedSubtotalPence - $savedSubtotalPence,
            'blockers_count' => $blockersCount,
            'line_diffs' => $diffs,
        ]);
    }

    public function repriceHeldCartConfirm(Request $request, string $draftUid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'evaluation_ulid' => ['required', 'string', 'max:64'],
            'expected_version' => ['required', 'integer', 'min:0'],
            'expected_lease_token' => ['required', 'integer', 'min:0'],
        ]);

        return DB::transaction(function () use ($draftUid, $businessId, $userId, $validated) {
            $held = DB::table('restaurant_pos_draft_carts')
                ->where('draft_uid', $draftUid)
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->first();

            if (! $held) {
                return response()->json(['status' => 'NOT_FOUND', 'message' => 'Held cart not found.'], 404);
            }

            if ((int) $held->version !== (int) $validated['expected_version'] || (int) ($held->fencing_token ?? 0) !== (int) $validated['expected_lease_token']) {
                return response()->json(['status' => 'CONFLICT', 'message' => 'Stale hold version or fencing token.'], 409);
            }

            $eval = DB::table('hold_reprice_evaluations')
                ->where('evaluation_ulid', $validated['evaluation_ulid'])
                ->where('hold_draft_uid', $draftUid)
                ->first();

            if (! $eval) {
                return response()->json(['status' => 'NOT_FOUND', 'message' => 'Reprice evaluation not found.'], 404);
            }

            if ((int) $eval->blockers_count > 0) {
                return response()->json(['status' => 'BLOCKED', 'message' => 'Resolve unavailable or unpriced items before confirming.'], 422);
            }

            $repriced = json_decode((string) ($eval->repriced_snapshot_json ?? '{}'), true) ?: [];
            $saved = json_decode((string) ($eval->saved_snapshot_json ?? '{}'), true) ?: [];
            $deltaPence = ((int) ($repriced['subtotal_pence'] ?? 0)) - ((int) ($saved['subtotal_pence'] ?? 0));

            DB::table('hold_reprice_evaluations')
                ->where('id', $eval->id)
                ->update([
                    'status' => 'CONFIRMED',
                    'confirmed_by_user_id' => $userId,
                    'confirmed_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('hold_reprice_audits')->insert([
                'audit_ulid' => 'raud_' . \Illuminate\Support\Str::ulid(),
                'hold_draft_uid' => $draftUid,
                'evaluation_ulid' => $eval->evaluation_ulid,
                'action' => 'REPRICED_CONFIRMED',
                'actor_id' => $userId,
                'fence_version' => (int) ($held->fencing_token ?? 0),
                'delta_pence' => $deltaPence,
                'created_at' => now(),
            ]);

            return response()->json([
                'status' => 'REPRICED_CONFIRMED',
                'evaluation_ulid' => $eval->evaluation_ulid,
                'delta_pence' => $deltaPence,
            ]);
        });
    }

    public function allocateOrderNumber(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'operation_ulid' => ['required', 'string', 'max:64'],
            'device_id' => ['nullable', 'string', 'max:64'],
        ]);

        $existing = DB::table('order_numbering_audits')
            ->where('operation_ulid', $validated['operation_ulid'])
            ->where('business_id', $businessId)
            ->first();

        if ($existing) {
            return response()->json([
                'status' => 'IDEMPOTENT_REPLAY',
                'order_ulid' => $existing->order_ulid,
                'order_number' => $existing->order_number,
                'business_date' => $existing->business_date,
                'device_id' => $existing->device_id,
                'collision_recovery_count' => 0,
            ]);
        }

        $businessDate = now('Europe/London')->toDateString();
        $deviceId = $validated['device_id'] ?? 'POS-01';
        $branchId = 1;

        return DB::transaction(function () use ($businessId, $branchId, $deviceId, $businessDate, $userId, $validated) {
            $seqRow = DB::table('order_number_sequences')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('device_id', $deviceId)
                ->where('business_date', $businessDate)
                ->lockForUpdate()
                ->first();

            $nextSeq = $seqRow ? ((int) $seqRow->last_sequence) + 1 : 1;

            if ($seqRow) {
                DB::table('order_number_sequences')
                    ->where('id', $seqRow->id)
                    ->update(['last_sequence' => $nextSeq, 'updated_at' => now()]);
            } else {
                DB::table('order_number_sequences')->insert([
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'device_id' => $deviceId,
                    'business_date' => $businessDate,
                    'last_sequence' => $nextSeq,
                    'updated_at' => now(),
                ]);
            }

            $orderUlid = 'ord_' . \Illuminate\Support\Str::ulid();
            $dateCompact = str_replace('-', '', $businessDate);
            $orderNumber = 'SNG-' . $dateCompact . '-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            DB::table('order_numbering_audits')->insert([
                'audit_ulid' => 'ona_' . \Illuminate\Support\Str::ulid(),
                'business_id' => $businessId,
                'order_ulid' => $orderUlid,
                'order_number' => $orderNumber,
                'operation_ulid' => $validated['operation_ulid'],
                'business_date' => $businessDate,
                'event_type' => 'ALLOCATED',
                'attempt_count' => 1,
                'actor_id' => $userId,
                'device_id' => $deviceId,
                'created_at' => now(),
            ]);

            return response()->json([
                'status' => 'ALLOCATED',
                'order_ulid' => $orderUlid,
                'order_number' => $orderNumber,
                'business_date' => $businessDate,
                'device_id' => $deviceId,
                'collision_recovery_count' => 0,
            ], 201);
        });
    }

    public function orderIdentity(Request $request, string $orderUlid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);

        $audits = DB::table('order_numbering_audits')
            ->where('order_ulid', $orderUlid)
            ->where('business_id', $businessId)
            ->orderBy('id')
            ->get();

        if ($audits->isEmpty()) {
            return response()->json(['status' => 'NOT_FOUND', 'message' => 'Order identity not found.'], 404);
        }

        $first = $audits->first();
        return response()->json([
            'order_ulid' => $first->order_ulid,
            'order_number' => $first->order_number,
            'business_date' => $first->business_date,
            'device_id' => $first->device_id,
            'collision_recovery_count' => $audits->where('event_type', 'COLLISION_RECOVERED')->count(),
            'reprint_count' => $audits->where('event_type', 'REPRINT_PREVIEW')->count(),
            'audits' => $audits,
        ]);
    }

    public function orderReprintPreview(Request $request, string $orderUlid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);

        $first = DB::table('order_numbering_audits')
            ->where('order_ulid', $orderUlid)
            ->where('business_id', $businessId)
            ->first();

        if (! $first) {
            return response()->json(['status' => 'NOT_FOUND', 'message' => 'Order identity not found.'], 404);
        }

        DB::table('order_numbering_audits')->insert([
            'audit_ulid' => 'ona_' . \Illuminate\Support\Str::ulid(),
            'business_id' => $businessId,
            'order_ulid' => $first->order_ulid,
            'order_number' => $first->order_number,
            'business_date' => $first->business_date,
            'event_type' => 'REPRINT_PREVIEW',
            'attempt_count' => 1,
            'actor_id' => $userId,
            'device_id' => $first->device_id,
            'created_at' => now(),
        ]);

        $reprintCount = DB::table('order_numbering_audits')
            ->where('order_ulid', $orderUlid)
            ->where('event_type', 'REPRINT_PREVIEW')
            ->count();

        return response()->json([
            'status' => 'REPRINT_PREVIEW_ONLY',
            'order_ulid' => $first->order_ulid,
            'order_number' => $first->order_number,
            'reprint_count' => $reprintCount,
            'non_live_dev_notice' => 'Non-live development reprint preview. Original order_ulid and order_number preserved.',
        ]);
    }

    public function acceptOrder(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);
        $branchId = 1;

        $validated = $request->validate([
            'request_key' => ['required', 'string', 'max:100'],
            'draft_uid' => ['nullable', 'string', 'max:64'],
            'expected_version' => ['nullable', 'integer', 'min:0'],
            'live_checkout_requested' => ['boolean'],
        ]);

        if (! empty($validated['live_checkout_requested'])) {
            return response()->json([
                'status' => 'GATE_BLOCKED',
                'message' => 'Live checkout is blocked: payment and kitchen gates are closed in isolated development mode.',
            ], 422);
        }

        $existing = DB::table('order_acceptance_requests')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('request_key', $validated['request_key'])
            ->first();

        if ($existing) {
            $decoded = json_decode((string) $existing->response_json, true) ?: [];
            return response()->json(array_merge($decoded, ['idempotent_replay' => true]));
        }

        return DB::transaction(function () use ($businessId, $branchId, $userId, $validated) {
            $draft = null;
            if (! empty($validated['draft_uid'])) {
                $draft = DB::table('restaurant_pos_draft_carts')
                    ->where('draft_uid', $validated['draft_uid'])
                    ->where('business_id', $businessId)
                    ->lockForUpdate()
                    ->first();
            }

            $businessDate = now('Europe/London')->toDateString();
            $deviceId = 'POS-01';
            $seqRow = DB::table('order_number_sequences')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('device_id', $deviceId)
                ->where('business_date', $businessDate)
                ->lockForUpdate()
                ->first();

            $nextSeq = $seqRow ? ((int) $seqRow->last_sequence) + 1 : 1;
            if ($seqRow) {
                DB::table('order_number_sequences')->where('id', $seqRow->id)->update(['last_sequence' => $nextSeq, 'updated_at' => now()]);
            } else {
                DB::table('order_number_sequences')->insert([
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'device_id' => $deviceId,
                    'business_date' => $businessDate,
                    'last_sequence' => $nextSeq,
                    'updated_at' => now(),
                ]);
            }

            $orderUlid = 'ord_' . \Illuminate\Support\Str::ulid();
            $orderNumber = 'SNG-' . str_replace('-', '', $businessDate) . '-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $subtotalPence = $draft ? (int) $draft->subtotal_pence : 0;
            $payload = [
                'order_ulid' => $orderUlid,
                'order_number' => $orderNumber,
                'draft_uid' => $draft?->draft_uid,
                'subtotal_pence' => $subtotalPence,
                'lines' => $draft ? (json_decode((string) $draft->lines_json, true) ?: []) : [],
            ];
            $snapshotHash = hash('sha256', json_encode($payload));
            $gates = [
                'payment_gate_open' => false,
                'kitchen_gate_open' => false,
                'live_checkout_allowed' => false,
            ];

            DB::table('order_acceptance_snapshots')->insert([
                'snapshot_ulid' => 'snap_' . \Illuminate\Support\Str::ulid(),
                'order_ulid' => $orderUlid,
                'snapshot_hash' => $snapshotHash,
                'payload_json' => json_encode($payload),
                'totals_pence_json' => json_encode(['subtotal_pence' => $subtotalPence]),
                'tax_policy_state' => 'VAT_DISABLED_DEV',
                'created_at' => now(),
            ]);

            DB::table('order_acceptance_audits')->insert([
                'audit_ulid' => 'oaa_' . \Illuminate\Support\Str::ulid(),
                'order_ulid' => $orderUlid,
                'request_key' => $validated['request_key'],
                'snapshot_hash' => $snapshotHash,
                'event_type' => 'order.accepted.v1',
                'gates_json' => json_encode($gates),
                'actor_id' => $userId,
                'device_id' => $deviceId,
                'created_at' => now(),
            ]);

            $responsePayload = [
                'status' => 'ACCEPTED',
                'order_ulid' => $orderUlid,
                'order_number' => $orderNumber,
                'snapshot_hash' => $snapshotHash,
                'outbox_event' => 'order.accepted.v1',
                'gates' => $gates,
            ];

            DB::table('order_acceptance_requests')->insert([
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'request_key' => $validated['request_key'],
                'order_ulid' => $orderUlid,
                'order_number' => $orderNumber,
                'snapshot_hash' => $snapshotHash,
                'status' => 'ACCEPTED',
                'response_json' => json_encode($responsePayload),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json($responsePayload, 201);
        });
    }

    public function orderAcceptanceDetails(Request $request, string $orderUlid): JsonResponse
    {
        $snapshot = DB::table('order_acceptance_snapshots')->where('order_ulid', $orderUlid)->first();
        if (! $snapshot) {
            return response()->json(['status' => 'NOT_FOUND'], 404);
        }
        $audits = DB::table('order_acceptance_audits')->where('order_ulid', $orderUlid)->get();
        return response()->json([
            'snapshot' => $snapshot,
            'audits' => $audits,
        ]);
    }

    public function storeOrderAmendment(Request $request, string $orderUlid): JsonResponse
    {
        $user = $request->user();
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'operation_ulid' => ['required', 'string', 'max:64'],
            'delta_pence' => ['required', 'integer'],
            'reason_code' => ['required', 'string', 'max:64'],
            'reason_note' => ['nullable', 'string', 'max:500'],
        ]);

        $existing = DB::table('order_amendments')->where('operation_ulid', $validated['operation_ulid'])->first();
        if ($existing) {
            return response()->json(['status' => 'IDEMPOTENT_REPLAY', 'amendment' => $existing]);
        }

        $amendmentUlid = 'amd_' . \Illuminate\Support\Str::ulid();
        $baseVersion = 1;
        $newVersion = 2;

        DB::table('order_amendments')->insert([
            'amendment_ulid' => $amendmentUlid,
            'order_ulid' => $orderUlid,
            'base_version' => $baseVersion,
            'new_version' => $newVersion,
            'operation_ulid' => $validated['operation_ulid'],
            'delta_pence_json' => json_encode(['delta_pence' => (int) $validated['delta_pence']]),
            'kitchen_delta_json' => json_encode(['action' => 'MODIFY', 'dispatch' => 'BLOCKED_DEV']),
            'reason_code' => $validated['reason_code'],
            'reason_note' => $validated['reason_note'] ?? null,
            'actor_id' => $userId,
            'device_id' => 'POS-01',
            'created_at' => now(),
        ]);

        DB::table('order_modification_audits')->insert([
            'audit_ulid' => 'oma_' . \Illuminate\Support\Str::ulid(),
            'order_ulid' => $orderUlid,
            'tier' => 'ACCEPTED_AMENDMENT',
            'operation_ulid' => $validated['operation_ulid'],
            'from_version' => $baseVersion,
            'to_version' => $newVersion,
            'delta_pence' => (int) $validated['delta_pence'],
            'actor_id' => $userId,
            'device_id' => 'POS-01',
            'metadata_json' => json_encode(['outbox_event' => 'order.amended.v1']),
            'created_at' => now(),
        ]);

        return response()->json([
            'status' => 'AMENDED',
            'amendment_ulid' => $amendmentUlid,
            'order_ulid' => $orderUlid,
            'new_version' => $newVersion,
            'delta_pence' => (int) $validated['delta_pence'],
            'outbox_event' => 'order.amended.v1',
        ], 201);
    }

    public function storeOrderReversal(Request $request, string $orderUlid): JsonResponse
    {
        $user = $request->user();
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'operation_ulid' => ['required', 'string', 'max:64'],
            'reversed_pence' => ['required', 'integer', 'min:0'],
            'reason_code' => ['required', 'string', 'max:64'],
            'reason_note' => ['required', 'string', 'max:500'],
        ]);

        $existing = DB::table('order_reversals')->where('operation_ulid', $validated['operation_ulid'])->first();
        if ($existing) {
            return response()->json(['status' => 'IDEMPOTENT_REPLAY', 'reversal' => $existing]);
        }

        $reversalUlid = 'rev_' . \Illuminate\Support\Str::ulid();
        DB::table('order_reversals')->insert([
            'reversal_ulid' => $reversalUlid,
            'order_ulid' => $orderUlid,
            'reversal_type' => 'FULL_VOID',
            'reversed_pence' => (int) $validated['reversed_pence'],
            'operation_ulid' => $validated['operation_ulid'],
            'reason_code' => $validated['reason_code'],
            'reason_note' => $validated['reason_note'],
            'actor_id' => $userId,
            'supervisor_id' => $userId,
            'device_id' => 'POS-01',
            'created_at' => now(),
        ]);

        DB::table('order_modification_audits')->insert([
            'audit_ulid' => 'oma_' . \Illuminate\Support\Str::ulid(),
            'order_ulid' => $orderUlid,
            'tier' => 'POSTED_REVERSAL',
            'operation_ulid' => $validated['operation_ulid'],
            'from_version' => 1,
            'to_version' => 2,
            'delta_pence' => -((int) $validated['reversed_pence']),
            'actor_id' => $userId,
            'supervisor_id' => $userId,
            'device_id' => 'POS-01',
            'metadata_json' => json_encode(['outbox_event' => 'order.reversed.v1']),
            'created_at' => now(),
        ]);

        return response()->json([
            'status' => 'REVERSED',
            'reversal_ulid' => $reversalUlid,
            'order_ulid' => $orderUlid,
            'reversed_pence' => (int) $validated['reversed_pence'],
            'outbox_event' => 'order.reversed.v1',
        ], 201);
    }

    public function orderModifications(string $orderUlid): JsonResponse
    {
        return response()->json([
            'amendments' => DB::table('order_amendments')->where('order_ulid', $orderUlid)->get(),
            'reversals' => DB::table('order_reversals')->where('order_ulid', $orderUlid)->get(),
            'audits' => DB::table('order_modification_audits')->where('order_ulid', $orderUlid)->get(),
        ]);
    }

    public function tendersIndex(): JsonResponse
    {
        $tenders = [
            ['code' => 'CASH', 'label' => 'Cash', 'supports_offline_dev' => true, 'requires_provider_ref' => false, 'live_capture_allowed' => false],
            ['code' => 'CARD', 'label' => 'Card (Sandbox)', 'supports_offline_dev' => false, 'requires_provider_ref' => true, 'live_capture_allowed' => false],
            ['code' => 'ONLINE', 'label' => 'Online (Sandbox)', 'supports_offline_dev' => false, 'requires_provider_ref' => true, 'live_capture_allowed' => false],
            ['code' => 'VOUCHER', 'label' => 'Voucher', 'supports_offline_dev' => true, 'requires_provider_ref' => true, 'live_capture_allowed' => false],
            ['code' => 'STORE_CREDIT', 'label' => 'Store Credit', 'supports_offline_dev' => false, 'requires_provider_ref' => false, 'live_capture_allowed' => false],
        ];

        return response()->json(['tenders' => $tenders]);
    }

    public function storePaymentAttempt(Request $request, string $orderUlid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);
        $branchId = 1;

        if ($request->hasAny(['pan', 'card_number', 'cvv', 'pin'])) {
            return response()->json(['status' => 'REJECTED_SENSITIVE', 'message' => 'Raw PAN/PIN/CVV fields are forbidden.'], 422);
        }

        $validated = $request->validate([
            'tender_code' => ['required', 'in:CASH,CARD,ONLINE,VOUCHER,STORE_CREDIT'],
            'attempt_key' => ['required', 'string', 'max:100'],
            'amount_pence' => ['required', 'integer', 'min:1'],
            'live_capture_requested' => ['boolean'],
        ]);

        if (! empty($validated['live_capture_requested'])) {
            return response()->json([
                'status' => 'GATE_BLOCKED',
                'message' => 'Live payment capture is blocked in isolated development mode.',
            ], 422);
        }

        $existing = DB::table('payment_attempts')
            ->where('branch_id', $branchId)
            ->where('attempt_key', $validated['attempt_key'])
            ->first();

        if ($existing) {
            return response()->json(['status' => 'IDEMPOTENT_REPLAY', 'attempt' => $existing]);
        }

        $attemptUlid = 'pay_' . \Illuminate\Support\Str::ulid();
        $status = $validated['tender_code'] === 'CASH' ? 'SETTLED_DEV' : 'AUTHORIZED_SANDBOX';

        DB::table('payment_attempts')->insert([
            'attempt_ulid' => $attemptUlid,
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'order_ulid' => $orderUlid,
            'tender_code' => $validated['tender_code'],
            'attempt_key' => $validated['attempt_key'],
            'amount_pence' => (int) $validated['amount_pence'],
            'currency' => 'GBP',
            'status' => $status,
            'provider_ref_masked' => 'DEV-****-0001',
            'idempotency_hash' => hash('sha256', $validated['attempt_key']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('payment_attempt_audits')->insert([
            'audit_ulid' => 'paa_' . \Illuminate\Support\Str::ulid(),
            'attempt_ulid' => $attemptUlid,
            'order_ulid' => $orderUlid,
            'event_type' => 'ATTEMPT_RECORDED',
            'from_status' => 'INITIATED',
            'to_status' => $status,
            'actor_id' => $userId,
            'device_id' => 'POS-01',
            'metadata_json' => json_encode(['tender_code' => $validated['tender_code'], 'live_capture_allowed' => false]),
            'created_at' => now(),
        ]);

        return response()->json([
            'status' => $status,
            'attempt_ulid' => $attemptUlid,
            'order_ulid' => $orderUlid,
            'tender_code' => $validated['tender_code'],
            'amount_pence' => (int) $validated['amount_pence'],
        ], 201);
    }

    public function orderPaymentAttempts(string $orderUlid): JsonResponse
    {
        return response()->json([
            'attempts' => DB::table('payment_attempts')->where('order_ulid', $orderUlid)->get(),
            'audits' => DB::table('payment_attempt_audits')->where('order_ulid', $orderUlid)->get(),
        ]);
    }

    public function currentCashShift(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $registerId = (string) $request->query('register_id', 'REG-01');

        $shift = DB::table('cash_shifts')
            ->where('business_id', $businessId)
            ->where('register_id', $registerId)
            ->orderByDesc('id')
            ->first();

        $audits = $shift
            ? DB::table('cash_shift_audits')->where('shift_ulid', $shift->shift_ulid)->orderByDesc('id')->limit(20)->get()
            : collect();

        return response()->json([
            'shift' => $shift,
            'audits' => $audits,
        ]);
    }

    public function openCashShift(Request $request): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);
        $branchId = 1;

        $validated = $request->validate([
            'register_id' => ['required', 'string', 'max:64'],
            'opening_float_pence' => ['required', 'integer', 'min:0'],
            'operation_ulid' => ['required', 'string', 'max:64'],
        ]);

        $existingOp = DB::table('cash_shift_operations')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $validated['operation_ulid'])
            ->first();

        if ($existingOp) {
            return response()->json(json_decode((string) $existingOp->response_json, true) ?: []);
        }

        return DB::transaction(function () use ($businessId, $branchId, $userId, $validated) {
            $activeKey = "{$businessId}:{$branchId}:{$validated['register_id']}";
            $alreadyOpen = DB::table('cash_shifts')
                ->where('active_lock_key', $activeKey)
                ->lockForUpdate()
                ->first();

            if ($alreadyOpen) {
                return response()->json([
                    'status' => 'CONFLICT_ACTIVE_SHIFT',
                    'message' => 'An active shift is already open for this register.',
                    'shift' => $alreadyOpen,
                ], 409);
            }

            $shiftUlid = 'shf_' . \Illuminate\Support\Str::ulid();
            $businessDate = now('Europe/London')->toDateString();
            $openingFloat = (int) $validated['opening_float_pence'];

            DB::table('cash_shifts')->insert([
                'shift_ulid' => $shiftUlid,
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'register_id' => $validated['register_id'],
                'assigned_user_id' => $userId,
                'business_date' => $businessDate,
                'status' => 'OPEN',
                'shift_version' => 1,
                'opening_float_pence' => $openingFloat,
                'expected_cash_pence' => $openingFloat,
                'opened_at' => now(),
                'active_lock_key' => $activeKey,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('cash_shift_audits')->insert([
                'audit_ulid' => 'csa_' . \Illuminate\Support\Str::ulid(),
                'shift_ulid' => $shiftUlid,
                'operation_ulid' => $validated['operation_ulid'],
                'event_type' => 'SHIFT_OPENED',
                'from_status' => null,
                'to_status' => 'OPEN',
                'from_version' => 0,
                'to_version' => 1,
                'amount_pence' => $openingFloat,
                'actor_id' => $userId,
                'created_at' => now(),
            ]);

            $shift = DB::table('cash_shifts')->where('shift_ulid', $shiftUlid)->first();
            $payload = ['status' => 'OPEN', 'shift' => $shift];

            DB::table('cash_shift_operations')->insert([
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'operation_ulid' => $validated['operation_ulid'],
                'shift_ulid' => $shiftUlid,
                'action' => 'OPEN',
                'response_json' => json_encode($payload),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json($payload, 201);
        });
    }

    public function lockCashShift(Request $request, string $shiftUlid): JsonResponse
    {
        $user = $request->user();
        $userId = (int) ($user?->id ?? 0);

        return DB::transaction(function () use ($shiftUlid, $userId) {
            $shift = DB::table('cash_shifts')->where('shift_ulid', $shiftUlid)->lockForUpdate()->first();
            if (! $shift || $shift->status !== 'OPEN') {
                return response()->json(['status' => 'INVALID_STATE', 'message' => 'Shift must be OPEN to lock.'], 409);
            }

            $newVersion = ((int) $shift->shift_version) + 1;
            DB::table('cash_shifts')->where('id', $shift->id)->update([
                'status' => 'LOCKED_FOR_COUNT',
                'shift_version' => $newVersion,
                'locked_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('cash_shift_audits')->insert([
                'audit_ulid' => 'csa_' . \Illuminate\Support\Str::ulid(),
                'shift_ulid' => $shiftUlid,
                'event_type' => 'SHIFT_LOCKED',
                'from_status' => 'OPEN',
                'to_status' => 'LOCKED_FOR_COUNT',
                'from_version' => (int) $shift->shift_version,
                'to_version' => $newVersion,
                'amount_pence' => (int) $shift->expected_cash_pence,
                'actor_id' => $userId,
                'created_at' => now(),
            ]);

            return response()->json(['status' => 'LOCKED_FOR_COUNT', 'shift' => DB::table('cash_shifts')->where('id', $shift->id)->first()]);
        });
    }

    public function closeCashShift(Request $request, string $shiftUlid): JsonResponse
    {
        $user = $request->user();
        $userId = (int) ($user?->id ?? 0);

        $validated = $request->validate([
            'counted_cash_pence' => ['required', 'integer', 'min:0'],
            'close_note' => ['nullable', 'string', 'max:500'],
        ]);

        return DB::transaction(function () use ($shiftUlid, $userId, $validated) {
            $shift = DB::table('cash_shifts')->where('shift_ulid', $shiftUlid)->lockForUpdate()->first();
            if (! $shift || ! in_array($shift->status, ['OPEN', 'LOCKED_FOR_COUNT'], true)) {
                return response()->json(['status' => 'INVALID_STATE', 'message' => 'Shift cannot be closed from current state.'], 409);
            }

            $counted = (int) $validated['counted_cash_pence'];
            $variance = $counted - (int) $shift->expected_cash_pence;
            $newVersion = ((int) $shift->shift_version) + 1;

            DB::table('cash_shifts')->where('id', $shift->id)->update([
                'status' => 'CLOSED',
                'shift_version' => $newVersion,
                'counted_cash_pence' => $counted,
                'variance_pence' => $variance,
                'closed_at' => now(),
                'close_note' => $validated['close_note'] ?? null,
                'active_lock_key' => null,
                'updated_at' => now(),
            ]);

            DB::table('cash_shift_audits')->insert([
                'audit_ulid' => 'csa_' . \Illuminate\Support\Str::ulid(),
                'shift_ulid' => $shiftUlid,
                'event_type' => 'SHIFT_CLOSED',
                'from_status' => $shift->status,
                'to_status' => 'CLOSED',
                'from_version' => (int) $shift->shift_version,
                'to_version' => $newVersion,
                'amount_pence' => $counted,
                'actor_id' => $userId,
                'created_at' => now(),
            ]);

            return response()->json(['status' => 'CLOSED', 'shift' => DB::table('cash_shifts')->where('id', $shift->id)->first()]);
        });
    }

    public function cashCheckout(Request $request, string $orderUlid): JsonResponse
    {
        $user = $request->user();
        $businessId = (int) ($user?->business_id ?? 1);
        $userId = (int) ($user?->id ?? 0);
        $branchId = 1;

        $validated = $request->validate([
            'checkout_key' => ['required', 'string', 'max:100'],
            'payable_pence' => ['required', 'integer', 'min:1'],
            'tendered_pence' => ['required', 'integer', 'min:1'],
            'register_id' => ['nullable', 'string', 'max:64'],
        ]);

        if ((int) $validated['tendered_pence'] < (int) $validated['payable_pence']) {
            return response()->json([
                'status' => 'INSUFFICIENT_TENDER',
                'message' => 'Tendered cash must be greater than or equal to payable amount.',
            ], 422);
        }

        $existing = DB::table('cash_checkout_operations')
            ->where('branch_id', $branchId)
            ->where('checkout_key', $validated['checkout_key'])
            ->first();

        if ($existing) {
            return response()->json(array_merge(
                json_decode((string) $existing->response_json, true) ?: [],
                ['idempotent_replay' => true]
            ));
        }

        $registerId = $validated['register_id'] ?? 'REG-01';

        return DB::transaction(function () use ($businessId, $branchId, $userId, $orderUlid, $registerId, $validated) {
            $shift = DB::table('cash_shifts')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('register_id', $registerId)
                ->where('status', 'OPEN')
                ->lockForUpdate()
                ->first();

            if (! $shift) {
                return response()->json([
                    'status' => 'NO_OPEN_SHIFT',
                    'message' => 'An OPEN cash shift is required on this register before cash checkout.',
                ], 409);
            }

            $payable = (int) $validated['payable_pence'];
            $tendered = (int) $validated['tendered_pence'];
            $change = $tendered - $payable;
            $attemptUlid = 'pay_' . \Illuminate\Support\Str::ulid();

            DB::table('payment_attempts')->insert([
                'attempt_ulid' => $attemptUlid,
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'order_ulid' => $orderUlid,
                'tender_code' => 'CASH',
                'attempt_key' => $validated['checkout_key'],
                'amount_pence' => $payable,
                'currency' => 'GBP',
                'status' => 'SETTLED_DEV',
                'provider_ref_masked' => 'CASH-DEV',
                'idempotency_hash' => hash('sha256', $validated['checkout_key']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('cash_drawer_events')->insert([
                'event_ulid' => 'cde_' . \Illuminate\Support\Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'shift_ulid' => $shift->shift_ulid,
                'order_ulid' => $orderUlid,
                'attempt_ulid' => $attemptUlid,
                'checkout_key' => $validated['checkout_key'],
                'event_type' => 'CASH_SALE_TENDER',
                'amount_pence' => $payable,
                'signed_delta_pence' => $payable,
                'actor_id' => $userId,
                'device_id' => $registerId,
                'created_at' => now(),
            ]);

            $newExpected = ((int) $shift->expected_cash_pence) + $payable;
            $newVersion = ((int) $shift->shift_version) + 1;

            DB::table('cash_shifts')->where('id', $shift->id)->update([
                'expected_cash_pence' => $newExpected,
                'shift_version' => $newVersion,
                'updated_at' => now(),
            ]);

            DB::table('cash_checkout_audits')->insert([
                'audit_ulid' => 'cca_' . \Illuminate\Support\Str::ulid(),
                'order_ulid' => $orderUlid,
                'shift_ulid' => $shift->shift_ulid,
                'checkout_key' => $validated['checkout_key'],
                'event_type' => 'order.cash_checkout.v1',
                'totals_json' => json_encode(['payable_pence' => $payable, 'tendered_pence' => $tendered, 'change_pence' => $change]),
                'actor_id' => $userId,
                'device_id' => $registerId,
                'created_at' => now(),
            ]);

            $payload = [
                'status' => 'CASH_CHECKOUT_DEV_RECORDED',
                'order_ulid' => $orderUlid,
                'shift_ulid' => $shift->shift_ulid,
                'attempt_ulid' => $attemptUlid,
                'payable_pence' => $payable,
                'tendered_pence' => $tendered,
                'change_pence' => $change,
                'expected_cash_pence' => $newExpected,
                'outbox_event' => 'order.cash_checkout.v1',
            ];

            DB::table('cash_checkout_operations')->insert([
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'checkout_key' => $validated['checkout_key'],
                'order_ulid' => $orderUlid,
                'shift_ulid' => $shift->shift_ulid,
                'attempt_ulid' => $attemptUlid,
                'payable_pence' => $payable,
                'tendered_pence' => $tendered,
                'change_pence' => $change,
                'response_json' => json_encode($payload),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json($payload, 201);
        });
    }

    public function cashCheckoutDetails(string $orderUlid): JsonResponse
    {
        return response()->json([
            'operations' => DB::table('cash_checkout_operations')->where('order_ulid', $orderUlid)->get(),
            'drawer_events' => DB::table('cash_drawer_events')->where('order_ulid', $orderUlid)->get(),
            'audits' => DB::table('cash_checkout_audits')->where('order_ulid', $orderUlid)->get(),
        ]);
    }

    public function cardDiscoveryIndex(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\CardProviderDiscoveryService::class);

        return response()->json($service->getOrCreateDefaultProfile($businessId, $branchId));
    }

    public function cardDiscoveryUpdate(Request $request, string $profile): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\CardProviderDiscoveryService::class);

        $result = $service->updateProfile(
            $businessId,
            $branchId,
            $profile,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        );

        return response()->json($result);
    }

    public function cardDiscoveryEvaluateGate(Request $request, string $profile): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $row = DB::table('card_provider_profiles')
            ->where(function ($q) use ($profile) {
                if (is_numeric($profile)) {
                    $q->where('id', (int) $profile);
                } else {
                    $q->where('ulid', $profile);
                }
            })
            ->first();

        if (! $row) {
            return response()->json(['message' => 'Card provider discovery profile not found.'], 404);
        }
        if ((int) $row->branch_id !== $branchId) {
            return response()->json(['message' => 'Cross-branch card discovery access denied.'], 403);
        }

        $service = app(\Modules\Business\Services\CardProviderDiscoveryService::class);
        return response()->json([
            'gate' => $service->evaluateGate($row),
        ]);
    }

    public function cardAuthorize(Request $request, string $attempt): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\SandboxCardGatewayService::class);

        return response()->json($service->authorize(
            $businessId,
            $branchId,
            $attempt,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function cardCapture(Request $request, string $attempt): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\SandboxCardGatewayService::class);

        return response()->json($service->capture(
            $businessId,
            $branchId,
            $attempt,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function cardSimulateOutcome(Request $request, string $attempt): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\SandboxCardGatewayService::class);

        return response()->json($service->simulateOutcome(
            $businessId,
            $branchId,
            $attempt,
            (string) $request->input('outcome', 'DECLINED'),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function cardWebhook(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\CardWebhookService::class);

        return response()->json($service->handleWebhook(
            $businessId,
            $branchId,
            (string) $request->input('provider_code', 'SNG_CARD_SANDBOX'),
            (string) $request->input('event_id', ''),
            (string) ($request->header('X-Card-Signature') ?: $request->input('signature', '')),
            (string) $request->getContent(),
            $request->input('payment_attempt_id') ? (int) $request->input('payment_attempt_id') : null
        ));
    }

    public function offlineCashQueue(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $deviceId = (string) ($request->input('device_id') ?: 'REG-01');
        $service = app(\Modules\Business\Services\OfflineCashFallbackService::class);

        return response()->json($service->getQueueAndAllowance($businessId, $branchId, $deviceId));
    }

    public function offlineCashJournal(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $deviceId = (string) ($request->input('device_id') ?: 'REG-01');
        $service = app(\Modules\Business\Services\OfflineCashFallbackService::class);

        return response()->json($service->recordJournal(
            $businessId,
            $branchId,
            $deviceId,
            $request->all(),
            $request->user()?->id
        ));
    }

    public function offlineCashReconcile(Request $request, string $journal): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\OfflineCashFallbackService::class);

        return response()->json($service->reconcileJournal(
            $businessId,
            $branchId,
            $journal,
            $request->user()?->id
        ));
    }

    public function offlineCardQueue(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\OfflineCardPolicyService::class);

        return response()->json($service->getQueueAndPolicy($businessId, $branchId));
    }

    public function offlineCardDefer(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\OfflineCardPolicyService::class);

        return response()->json($service->defer(
            $businessId,
            $branchId,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function offlineCardResolve(Request $request, string $record): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\OfflineCardPolicyService::class);

        return response()->json($service->resolve(
            $businessId,
            $branchId,
            $record,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function splitTendersIndex(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $payablePence = (int) $request->input('payable_pence', 0);
        $service = app(\Modules\Business\Services\SplitTenderService::class);

        return response()->json($service->getSplitTenders($businessId, $branchId, $order, $payablePence));
    }

    public function splitTendersAddLeg(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\SplitTenderService::class);

        return response()->json($service->addLeg(
            $businessId,
            $branchId,
            $order,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function splitTendersRetryLeg(Request $request, int $order, string $leg): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\SplitTenderService::class);

        return response()->json($service->retryLeg(
            $businessId,
            $branchId,
            $order,
            $leg,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function splitTendersFinalize(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\SplitTenderService::class);

        return response()->json($service->finalize(
            $businessId,
            $branchId,
            $order,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function orderRefundsIndex(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $settledOrderPence = (int) $request->input('settled_order_pence', 0);
        $service = app(\Modules\Business\Services\RefundService::class);

        return response()->json($service->getRefunds($businessId, $branchId, $order, $settledOrderPence));
    }

    public function orderRefundsStore(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\RefundService::class);

        return response()->json($service->recordRefund(
            $businessId,
            $branchId,
            $order,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function orderRefundsReconcile(Request $request, int $order, string $refund): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\RefundService::class);

        return response()->json($service->reconcileRefund(
            $businessId,
            $branchId,
            $order,
            $refund,
            $request->user()?->id
        ));
    }

    public function drawerOperationsIndex(Request $request, int $shift): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\DrawerOperationService::class);

        return response()->json($service->getOperations($businessId, $branchId, $shift));
    }

    public function drawerOperationsStore(Request $request, int $shift): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\DrawerOperationService::class);

        return response()->json($service->recordOperation(
            $businessId,
            $branchId,
            $shift,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function shiftZReportShow(Request $request, int $shift): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ShiftCloseService::class);

        return response()->json($service->getZReport($businessId, $branchId, $shift));
    }

    public function shiftZReportLock(Request $request, int $shift): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ShiftCloseService::class);

        return response()->json($service->lockZReport(
            $businessId,
            $branchId,
            $shift,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function orderReceiptShow(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $format = (string) ($request->input('format') ?: '80mm');
        $service = app(\Modules\Business\Services\ReceiptLayoutService::class);

        return response()->json($service->buildReceipt($businessId, $branchId, $order, $format));
    }

    public function orderReceiptReprint(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ReceiptLayoutService::class);

        return response()->json($service->reprint(
            $businessId,
            $branchId,
            $order,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function printBridgePrinters(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PrintBridgeService::class);

        return response()->json($service->getPrinters($businessId, $branchId));
    }

    public function printBridgeUpsertPrinter(Request $request, string $assignment): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PrintBridgeService::class);

        return response()->json($service->upsertPrinter($businessId, $branchId, $assignment, $request->all()));
    }

    public function printBridgeDispatchJob(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PrintBridgeService::class);

        return response()->json($service->dispatchJob(
            $businessId,
            $branchId,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function printBridgeRetryJob(Request $request, string $job): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PrintBridgeService::class);

        return response()->json($service->retryJob(
            $businessId,
            $branchId,
            $job,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function printBridgeReconcileUnknown(Request $request, string $job): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PrintBridgeService::class);

        return response()->json($service->reconcileUnknown(
            $businessId,
            $branchId,
            $job,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function printBridgeDrawerKick(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PrintBridgeService::class);

        return response()->json($service->drawerKick(
            $businessId,
            $branchId,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function reconciliationRunsIndex(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PaymentReconciliationService::class);

        return response()->json($service->getRuns($businessId, $branchId));
    }

    public function reconciliationVerify(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PaymentReconciliationService::class);

        return response()->json($service->verifyBranch(
            $businessId,
            $branchId,
            $request->all(),
            $request->user()?->id
        ));
    }

    public function orderHistory(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $search = trim((string) $request->input('search', ''));
        $limit = min(50, max(1, (int) $request->input('limit', 25)));

        $query = DB::table('order_acceptance_snapshots')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('payload_json', 'like', "%{$search}%")
                    ->orWhere('order_ulid', 'like', "%{$search}%");
            });
        }

        $orders = $query->limit($limit)->get()->map(function ($order) {
            $snapshot = json_decode((string) ($order->payload_json ?? '{}'), true) ?? [];
            $cashOp = DB::table('cash_checkout_operations')
                ->where('order_ulid', $order->order_ulid)
                ->orderByDesc('id')
                ->first();

            return [
                'id' => (int) $order->id,
                'order_ulid' => $order->order_ulid,
                'order_number' => $snapshot['order_number'] ?? $order->order_ulid,
                'order_type' => $order->order_type ?? 'takeaway',
                'status' => $order->status ?? 'ACCEPTED',
                'payable_pence' => (int) ($cashOp->payable_pence ?? $snapshot['grand_total_pence'] ?? $snapshot['gross_total_pence'] ?? 0),
                'tendered_pence' => (int) ($cashOp->tendered_pence ?? $cashOp->payable_pence ?? $snapshot['grand_total_pence'] ?? 0),
                'change_pence' => (int) ($cashOp->change_pence ?? 0),
                'payment_status' => $cashOp ? 'PAID_DEV' : 'UNPAID_ACCEPTED',
                'method' => $cashOp ? 'Cash' : 'Unpaid',
                'items' => $snapshot['lines'] ?? [],
                'created_at' => $order->created_at,
            ];
        });

        return response()->json([
            'orders' => $orders,
        ]);
    }

    public function lastReceipt(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $order = DB::table('order_acceptance_snapshots')
            ->orderByDesc('id')
            ->first();

        if (! $order) {
            return response()->json(['order' => null]);
        }

        $snapshot = json_decode((string) ($order->payload_json ?? '{}'), true) ?? [];
        $cashOp = DB::table('cash_checkout_operations')
            ->where('order_ulid', $order->order_ulid)
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'order' => [
                'id' => (int) $order->id,
                'order_ulid' => $order->order_ulid,
                'order_number' => $snapshot['order_number'] ?? $order->order_ulid,
                'order_type' => $order->order_type ?? 'takeaway',
                'payable_pence' => (int) ($cashOp->payable_pence ?? $snapshot['grand_total_pence'] ?? $snapshot['gross_total_pence'] ?? 0),
                'tendered_pence' => (int) ($cashOp->tendered_pence ?? $cashOp->payable_pence ?? $snapshot['grand_total_pence'] ?? 0),
                'change_pence' => (int) ($cashOp->change_pence ?? 0),
                'method' => $cashOp ? 'Cash' : 'Unpaid',
                'items' => $snapshot['lines'] ?? [],
                'created_at' => $order->created_at,
            ],
        ]);
    }

    public function kitchenStationsIndex(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenStationConfigService::class);

        return response()->json($service->listStations($businessId, $branchId));
    }

    public function kitchenStationsStore(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenStationConfigService::class);

        return response()->json($service->createStation(
            $businessId,
            $branchId,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function kitchenStationsUpdate(Request $request, string $station): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenStationConfigService::class);

        return response()->json($service->updateStation(
            $businessId,
            $branchId,
            $station,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function kitchenStationsArchive(Request $request, string $station): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenStationConfigService::class);

        return response()->json($service->archiveStation(
            $businessId,
            $branchId,
            $station,
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function kitchenStationsDryRunRoute(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenStationConfigService::class);

        return response()->json($service->dryRunRoute(
            $businessId,
            $branchId,
            (array) $request->input('lines', [])
        ));
    }

    public function kitchenTasksIndex(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenTaskGenerationService::class);

        return response()->json($service->getTasksForOrder($businessId, $branchId, $order));
    }

    public function kitchenTasksGenerate(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenTaskGenerationService::class);

        return response()->json($service->generateForOrder(
            $businessId,
            $branchId,
            $order,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function kitchenWorkflowIndex(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenWorkflowService::class);

        return response()->json($service->getWorkflow($businessId, $branchId));
    }

    public function kitchenTaskTransition(Request $request, string $task): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenWorkflowService::class);

        return response()->json($service->transition(
            $businessId,
            $branchId,
            $task,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function kitchenTaskItemCompletion(Request $request, string $task): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenWorkflowService::class);

        return response()->json($service->updateItemCompletion(
            $businessId,
            $branchId,
            $task,
            (int) $request->input('completed_quantity', 0)
        ));
    }

    public function kitchenTaskRecall(Request $request, string $task): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenWorkflowService::class);

        return response()->json($service->recall(
            $businessId,
            $branchId,
            $task,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function kdsDisplay(Request $request)
    {
        return \Inertia\Inertia::render('Business::Kitchen/KdsDisplay');
    }

    public function kdsData(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $stationId = $request->input('station_id');
        $includeCompleted = filter_var($request->input('include_completed', false), FILTER_VALIDATE_BOOLEAN);

        $stations = DB::table('kitchen_stations')
            ->where('branch_id', $branchId)
            ->where('active', true)
            ->orderBy('station_code')
            ->get();

        $query = DB::table('kitchen_tasks')
            ->where('branch_id', $branchId)
            ->orderBy('id');

        if ($stationId) {
            $query->where('kitchen_station_id', (int) $stationId);
        }

        if (! $includeCompleted) {
            $query->whereNotIn('workflow_status', ['PACKED_COMPLETE', 'CANCELLED']);
        }

        $tasks = $query->limit(100)->get()->map(function ($t) {
            $snap = json_decode((string) ($t->snapshot_json ?? '{}'), true) ?? [];
            $allergens = $snap['allergens'] ?? null;

            return [
                'id' => (int) $t->id,
                'task_ulid' => $t->task_ulid,
                'order_id' => (int) $t->order_id,
                'kitchen_station_id' => (int) $t->kitchen_station_id,
                'workflow_status' => $t->workflow_status ?? 'NEW',
                'task_version' => (int) ($t->task_version ?? 1),
                'quantity' => (int) $t->quantity,
                'completed_quantity' => (int) ($t->completed_quantity ?? 0),
                'product_name' => $snap['product_name'] ?? $snap['name'] ?? $t->source_line_ref,
                'modifiers' => $snap['modifiers'] ?? [],
                'allergen_summary' => ! empty($allergens) ? $allergens : 'UNVERIFIED_SNAP',
                'calibration_status' => $t->calibration_status ?? 'ILLUSTRATIVE_UNVERIFIED',
                'created_at' => $t->created_at,
            ];
        });

        return response()->json([
            'server_now' => now()->toIso8601String(),
            'stations' => $stations,
            'tasks' => $tasks,
        ]);
    }

    public function expediterIndex(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenExpediterSyncService::class);

        return response()->json($service->getExpediterBoard($businessId, $branchId));
    }

    public function expediterMarkReady(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenExpediterSyncService::class);

        return response()->json($service->markOrderReady(
            $businessId,
            $branchId,
            $order,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function kitchenQueueOrdered(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $stationId = $request->input('station_id') ? (int) $request->input('station_id') : null;
        $service = app(\Modules\Business\Services\KitchenQueuePriorityService::class);

        return response()->json($service->getOrderedQueue($businessId, $branchId, $stationId));
    }

    public function kitchenTaskPriorityOverride(Request $request, string $task): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenQueuePriorityService::class);

        return response()->json($service->priorityOverride(
            $businessId,
            $branchId,
            $task,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function kitchenWaitTimeEstimate(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenWaitTimeService::class);

        return response()->json($service->estimate(
            $businessId,
            $branchId,
            $request->all(),
            $request->user()?->id,
            $request->input('device_id')
        ));
    }

    public function kitchenWaitTimeHistory(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenWaitTimeService::class);

        return response()->json($service->history($businessId, $branchId));
    }

    public function kitchenCalibrationSummary(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenWaitTimeCalibrationService::class);

        return response()->json($service->summary($businessId, $branchId));
    }

    public function kitchenCalibrationObservation(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenWaitTimeCalibrationService::class);

        return response()->json($service->recordObservation($businessId, $branchId, $request->all()));
    }

    public function kitchenCalibrationProposal(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenWaitTimeCalibrationService::class);

        return response()->json($service->createProposal(
            $businessId,
            $branchId,
            $request->all(),
            (int) ($request->user()?->id ?? 1)
        ));
    }

    public function kitchenCalibrationApprove(Request $request, string $proposal): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenWaitTimeCalibrationService::class);

        return response()->json($service->approveProposal(
            $businessId,
            $branchId,
            $proposal,
            $request->all(),
            (int) ($request->user()?->id ?? 1)
        ));
    }

    public function kitchenEtaBoard(Request $request): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\OrderEtaNotificationService::class);

        return response()->json($service->getEtaBoard($businessId, $branchId));
    }

    public function kitchenEtaNotify(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\OrderEtaNotificationService::class);

        return response()->json($service->notify($businessId, $branchId, $order, $request->all()));
    }

    public function kitchenFlagDelay(Request $request, int $order): JsonResponse
    {
        $branchId = (int) ($request->input('branch_id') ?: ($request->user()?->branch_id ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\OrderEtaNotificationService::class);

        return response()->json($service->flagDelay($businessId, $branchId, $order, $request->all()));
    }

    public function kitchenStressRuns(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $limit = (int) $request->input('limit', 20);
        $service = app(\Modules\Business\Services\KitchenStressVerificationService::class);

        return response()->json($service->getRuns($businessId, $branchId, $limit));
    }

    public function kitchenStressVerify(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\KitchenStressVerificationService::class);

        return response()->json($service->verifyBranch($businessId, $branchId, $request->all(), $request->user()?->id));
    }

    public function dineInFloor(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\FloorTableService::class);

        return \Inertia\Inertia::render('DineIn/FloorManagement', [
            'initialFloor' => $service->getFloorState($businessId, $branchId),
        ]);
    }

    public function dineInFloorState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\FloorTableService::class);

        return response()->json($service->getFloorState($businessId, $branchId));
    }

    public function dineInSeatTable(Request $request, int $table): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\FloorTableService::class);
        $res = $service->seatTable($businessId, $branchId, $table, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInMergeTables(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\FloorTableService::class);
        $res = $service->mergeTables($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInTransferTable(Request $request, int $table): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\FloorTableService::class);
        $res = $service->transferTable($businessId, $branchId, $table, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInAssignServer(Request $request, int $table): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\FloorTableService::class);
        $res = $service->assignServer($businessId, $branchId, $table, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInUpdateTableStatus(Request $request, int $table): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\FloorTableService::class);
        $res = $service->updateStatus($businessId, $branchId, $table, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInReservations(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ReservationService::class);

        return \Inertia\Inertia::render('DineIn/Reservations', [
            'initialData' => $service->getReservations($businessId, $branchId, $request->input('date')),
        ]);
    }

    public function dineInReservationsState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ReservationService::class);

        return response()->json($service->getReservations($businessId, $branchId, $request->input('date')));
    }

    public function dineInCreateReservation(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ReservationService::class);
        $res = $service->createReservation($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInSeatReservation(Request $request, int $reservation): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ReservationService::class);
        $res = $service->seatReservation($businessId, $branchId, $reservation, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInCancelReservation(Request $request, int $reservation): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ReservationService::class);
        $res = $service->transitionWithReason($businessId, $branchId, $reservation, 'CANCELLED', $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInNoShowReservation(Request $request, int $reservation): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ReservationService::class);
        $res = $service->transitionWithReason($businessId, $branchId, $reservation, 'NO_SHOW', $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInWaitlist(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\WaitlistService::class);

        return \Inertia\Inertia::render('DineIn/Waitlist', [
            'initialData' => $service->getWaitlist($businessId, $branchId),
        ]);
    }

    public function dineInWaitlistState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\WaitlistService::class);

        return response()->json($service->getWaitlist($businessId, $branchId));
    }

    public function dineInJoinWaitlist(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\WaitlistService::class);
        $res = $service->joinWaitlist($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInNotifyWaitlist(Request $request, int $entry): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\WaitlistService::class);
        $res = $service->notifyEntry($businessId, $branchId, $entry, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInSeatWaitlist(Request $request, int $entry): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\WaitlistService::class);
        $res = $service->seatEntry($businessId, $branchId, $entry, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInExpireWaitlist(Request $request, int $entry): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\WaitlistService::class);
        $res = $service->transitionWithReason($businessId, $branchId, $entry, 'EXPIRED', $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dineInCancelWaitlist(Request $request, int $entry): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\WaitlistService::class);
        $res = $service->transitionWithReason($businessId, $branchId, $entry, 'CANCELLED', $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function takeawayPickups(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\TakeawayPickupService::class);

        return \Inertia\Inertia::render('Takeaway/PickupBoard', [
            'initialData' => $service->getPickups($businessId, $branchId, $request->input('date')),
        ]);
    }

    public function takeawayPickupsState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\TakeawayPickupService::class);

        return response()->json($service->getPickups($businessId, $branchId, $request->input('date')));
    }

    public function takeawayBookPickup(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\TakeawayPickupService::class);
        $res = $service->bookPickup($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function takeawayHandoffPickup(Request $request, int $pickup): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\TakeawayPickupService::class);
        $res = $service->handoffPickup($businessId, $branchId, $pickup, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function takeawayUnclaimedPickup(Request $request, int $pickup): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\TakeawayPickupService::class);
        $res = $service->markUnclaimed($businessId, $branchId, $pickup, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function deliveryZones(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\DeliveryZoneService::class);

        return \Inertia\Inertia::render('Delivery/ZonesSetup', [
            'initialData' => $service->getZonesState($businessId, $branchId),
        ]);
    }

    public function deliveryZonesState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\DeliveryZoneService::class);

        return response()->json($service->getZonesState($businessId, $branchId));
    }

    public function deliveryCreateZone(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\DeliveryZoneService::class);
        $res = $service->createZone($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function deliveryUpdateZone(Request $request, int $zone): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\DeliveryZoneService::class);
        $res = $service->updateZone($businessId, $branchId, $zone, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function deliveryUpdateSettings(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\DeliveryZoneService::class);
        $res = $service->updateSettings($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function deliveryEligibilityDryRun(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\DeliveryZoneService::class);
        $res = $service->evaluateEligibility($businessId, $branchId, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function deliveryDispatches(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\CourierDispatchService::class);

        return \Inertia\Inertia::render('Delivery/CourierDispatch', [
            'initialData' => $service->getDispatchesState($businessId, $branchId),
        ]);
    }

    public function deliveryDispatchesState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\CourierDispatchService::class);

        return response()->json($service->getDispatchesState($businessId, $branchId));
    }

    public function deliveryAssignDispatch(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\CourierDispatchService::class);
        $res = $service->assignDispatch($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function deliveryPickupDispatch(Request $request, int $dispatch): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\CourierDispatchService::class);
        $res = $service->confirmPickup($businessId, $branchId, $dispatch, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function deliveryDeliverDispatch(Request $request, int $dispatch): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\CourierDispatchService::class);
        $res = $service->confirmDelivery($businessId, $branchId, $dispatch, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function deliveryFailDispatch(Request $request, int $dispatch): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\CourierDispatchService::class);
        $res = $service->recordFailedAttempt($businessId, $branchId, $dispatch, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function deliveryReassignDispatch(Request $request, int $dispatch): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\CourierDispatchService::class);
        $res = $service->reassignCourier($businessId, $branchId, $dispatch, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function channelIsolationSuite(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ChannelIsolationVerificationService::class);

        return \Inertia\Inertia::render('Delivery/ChannelIsolationSuite', [
            'initialData' => $service->getRuns($businessId, $branchId),
        ]);
    }

    public function channelIsolationRuns(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ChannelIsolationVerificationService::class);

        return response()->json($service->getRuns($businessId, $branchId));
    }

    public function channelIsolationVerify(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\ChannelIsolationVerificationService::class);

        return response()->json($service->verifyBranch($businessId, $branchId, $request->all(), $request->user()?->id));
    }

    public function loyaltyVouchers(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\LoyaltyVoucherService::class);

        return \Inertia\Inertia::render('Admin/LoyaltyVouchers', [
            'initialData' => $service->getVouchersState($businessId, $branchId),
        ]);
    }

    public function loyaltyVouchersState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\LoyaltyVoucherService::class);

        return response()->json($service->getVouchersState($businessId, $branchId));
    }

    public function createVoucher(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\LoyaltyVoucherService::class);
        $res = $service->createVoucher($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function dryRunVoucher(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\LoyaltyVoucherService::class);
        $res = $service->dryRunEligibility($businessId, $branchId, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function redeemVoucher(Request $request, int $voucher): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\LoyaltyVoucherService::class);
        $res = $service->redeemVoucher($businessId, $branchId, $voucher, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function revokeVoucher(Request $request, int $voucher): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\LoyaltyVoucherService::class);
        $res = $service->revokeVoucher($businessId, $branchId, $voucher, $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function storefrontVerificationSuite(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\StorefrontPrivacyVerificationService::class);

        return \Inertia\Inertia::render('Admin/StorefrontPrivacySuite', [
            'initialData' => $service->getRuns($businessId, $branchId),
        ]);
    }

    public function storefrontVerificationRuns(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\StorefrontPrivacyVerificationService::class);

        return response()->json($service->getRuns($businessId, $branchId));
    }

    public function storefrontVerificationVerify(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\StorefrontPrivacyVerificationService::class);

        return response()->json($service->verifyBranch($businessId, $branchId, $request->all(), $request->user()?->id));
    }

    public function inventoryLedger(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryLedgerService::class);

        return \Inertia\Inertia::render('Inventory/StockLedger', [
            'initialData' => $service->getLedgerState($businessId, $branchId),
        ]);
    }

    public function inventoryLedgerState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryLedgerService::class);

        return response()->json($service->getLedgerState($businessId, $branchId));
    }

    public function inventoryCreateIngredient(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryLedgerService::class);
        $res = $service->createIngredient($businessId, $branchId, $request->all());

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryRecordEntry(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryLedgerService::class);
        $res = $service->recordEntry($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryRecipes(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\RecipeBomService::class);

        return \Inertia\Inertia::render('Inventory/RecipesBom', [
            'initialData' => $service->getRecipesState($businessId, $branchId),
        ]);
    }

    public function inventoryRecipesState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\RecipeBomService::class);

        return response()->json($service->getRecipesState($businessId, $branchId));
    }

    public function inventoryCreateRecipe(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\RecipeBomService::class);
        $res = $service->createBom($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryUpdateRecipe(Request $request, int $bom): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\RecipeBomService::class);
        $res = $service->updateBom($businessId, $branchId, $bom, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryDryRunRecipe(Request $request, int $bom): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\RecipeBomService::class);
        $res = $service->dryRunBom($businessId, $branchId, $bom);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryPurchaseOrders(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PurchaseOrderService::class);

        return \Inertia\Inertia::render('Inventory/SuppliersPurchaseOrders', [
            'initialData' => $service->getState($businessId, $branchId),
        ]);
    }

    public function inventoryPurchaseOrdersState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PurchaseOrderService::class);

        return response()->json($service->getState($businessId, $branchId));
    }

    public function inventoryCreatePo(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PurchaseOrderService::class);
        $res = $service->createPo($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventorySubmitPo(Request $request, int $po): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PurchaseOrderService::class);
        $res = $service->submitPo($businessId, $branchId, $po, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryApprovePo(Request $request, int $po): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PurchaseOrderService::class);
        $res = $service->approvePo($businessId, $branchId, $po, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryCancelPo(Request $request, int $po): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\PurchaseOrderService::class);
        $res = $service->cancelPo($businessId, $branchId, $po, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryGrns(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\GoodsReceivingService::class);

        return \Inertia\Inertia::render('Inventory/GoodsReceiving', [
            'initialData' => $service->getGrnsState($businessId, $branchId),
        ]);
    }

    public function inventoryGrnsState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\GoodsReceivingService::class);

        return response()->json($service->getGrnsState($businessId, $branchId));
    }

    public function inventoryReceivePo(Request $request, int $po): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\GoodsReceivingService::class);
        $res = $service->receivePo($businessId, $branchId, $po, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryTransfer(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryReconciliationService::class);
        $res = $service->transferStock($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryWastage(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryReconciliationService::class);
        $res = $service->recordWastage($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryStocktakes(Request $request): \Inertia\Response
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryReconciliationService::class);

        return \Inertia\Inertia::render('Inventory/TransfersStocktake', [
            'initialData' => $service->getStocktakesState($businessId, $branchId),
        ]);
    }

    public function inventoryStocktakesState(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $requestedBranchId = $request->input('branch_id');
        if ($userBranchId !== null && $requestedBranchId !== null && (int) $requestedBranchId !== (int) $userBranchId) {
            return response()->json(['message' => 'Cross-branch access forbidden.'], 403);
        }

        $branchId = (int) ($requestedBranchId ?: ($userBranchId ?? 1));
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryReconciliationService::class);

        return response()->json($service->getStocktakesState($businessId, $branchId));
    }

    public function inventoryCreateStocktake(Request $request): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryReconciliationService::class);
        $res = $service->createStocktake($businessId, $branchId, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventorySubmitStocktake(Request $request, int $session): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryReconciliationService::class);
        $res = $service->submitStocktake($businessId, $branchId, $session, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function inventoryApproveVariance(Request $request, int $session): JsonResponse
    {
        $branchId = (int) ($request->user()?->branch_id ?? 1);
        $businessId = (int) ($request->user()?->business_id ?? 1);
        $service = app(\Modules\Business\Services\InventoryReconciliationService::class);
        $res = $service->approveVariance($businessId, $branchId, $session, $request->all(), $request->user()?->id);

        return response()->json($res, $res['status_code'] ?? 200);
    }
}
