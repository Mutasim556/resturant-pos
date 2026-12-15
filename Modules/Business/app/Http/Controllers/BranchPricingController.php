<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCombo;
use Modules\Business\Models\RestaurantModifierOption;
use Modules\Business\Models\RestaurantPriceEntry;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;
use Modules\Business\Services\BranchPricingService;

class BranchPricingController extends Controller
{
    public function index(Request $request): Response
    {
        $business = Business::query()->first();

        $entries = $business
            ? RestaurantPriceEntry::query()
                ->with(['branch'])
                ->where('business_id', $business->id)
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $branches = $business
            ? Branch::query()->where('business_id', $business->id)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();

        $products = $business
            ? RestaurantProduct::query()
                ->with(['variants:id,product_id,name,sku,price_pence'])
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantProduct::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'pricing_mode', 'base_price_pence'])
            : collect();

        $combos = $business
            ? RestaurantCombo::query()
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantCombo::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'price_pence'])
            : collect();

        $options = $business
            ? RestaurantModifierOption::query()
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantModifierOption::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'price_pence'])
            : collect();

        $targetNames = [];
        foreach ($products as $p) {
            $targetNames["product:{$p->id}"] = "{$p->name} ({$p->sku})";
            foreach ($p->variants as $v) {
                $targetNames["variant:{$v->id}"] = "{$p->name} — {$v->name} ({$v->sku})";
            }
        }
        foreach ($combos as $c) {
            $targetNames["combo:{$c->id}"] = "{$c->name} ({$c->code})";
        }
        foreach ($options as $o) {
            $targetNames["modifier_option:{$o->id}"] = "{$o->name} ({$o->code})";
        }

        $mapped = $entries->map(fn (RestaurantPriceEntry $e): array => [
            'id' => $e->id,
            'target_type' => $e->target_type,
            'target_id' => $e->target_id,
            'target_name' => $targetNames["{$e->target_type}:{$e->target_id}"] ?? $e->target_id,
            'branch_id' => $e->branch_id,
            'branch_name' => $e->branch?->name ?? 'All Branches',
            'order_origin' => $e->order_origin,
            'fulfilment_method' => $e->fulfilment_method,
            'price_pence' => $e->price_pence,
            'currency_code' => $e->currency_code,
            'effective_from' => $e->effective_from?->toIso8601String(),
            'effective_until' => $e->effective_until?->toIso8601String(),
            'reason' => $e->reason,
            'status' => $e->status,
            'version' => $e->version,
        ])->values();

        $published = $mapped->where('status', RestaurantPriceEntry::STATUS_PUBLISHED);

        return Inertia::render('Business::BranchPricing/Index', [
            'entries' => $mapped,
            'branches' => $branches,
            'products' => $products,
            'combos' => $combos,
            'options' => $options,
            'metrics' => [
                'total_entries' => $published->count(),
                'branch_overrides' => $published->whereNotNull('branch_id')->count(),
                'channel_overrides' => $published->filter(fn ($e) => $e['order_origin'] !== null || $e['fulfilment_method'] !== null)->count(),
                'scheduled_entries' => $published->filter(fn ($e) => $e['effective_from'] !== null)->count(),
            ],
        ]);
    }

    public function store(Request $request, BranchPricingService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'target_type' => ['required', 'in:product,variant,modifier_option,combo,serving_size'],
            'target_id' => ['required', 'string'],
            'branch_id' => ['nullable', 'string'],
            'order_origin' => ['nullable', 'in:pos,website,third_party'],
            'fulfilment_method' => ['nullable', 'in:dine_in,takeaway,collection,delivery'],
            'price_pence' => ['required', 'integer', 'min:0'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:draft,published'],
        ]);

        $service->createEntry($business, $request->user(), $data);

        return back()->with('success', 'Price override saved.');
    }

    public function update(Request $request, string $entry, BranchPricingService $service): RedirectResponse
    {
        $model = RestaurantPriceEntry::query()->findOrFail($entry);
        $data = $request->validate([
            'branch_id' => ['nullable', 'string'],
            'order_origin' => ['nullable', 'in:pos,website,third_party'],
            'fulfilment_method' => ['nullable', 'in:dine_in,takeaway,collection,delivery'],
            'price_pence' => ['required', 'integer', 'min:0'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:draft,published'],
            'version' => ['nullable', 'integer'],
        ]);

        $service->updateEntry($model, $request->user(), $data);

        return back()->with('success', 'Price override updated.');
    }

    public function withdraw(Request $request, string $entry, BranchPricingService $service): RedirectResponse
    {
        $model = RestaurantPriceEntry::query()->findOrFail($entry);
        $service->withdrawEntry($model, $request->user());

        return back()->with('success', 'Price override withdrawn.');
    }

    public function simulate(Request $request, BranchPricingService $service): JsonResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'target_type' => ['required', 'in:product,variant,modifier_option,combo,serving_size'],
            'target_id' => ['required', 'string'],
            'branch_id' => ['nullable', 'string'],
            'order_origin' => ['nullable', 'in:pos,website,third_party'],
            'fulfilment_method' => ['nullable', 'in:dine_in,takeaway,collection,delivery'],
            'at' => ['nullable', 'date'],
        ]);

        $at = ! empty($data['at']) ? CarbonImmutable::parse($data['at']) : null;

        $result = $service->resolvePrice(
            $business,
            $data['target_type'],
            $data['target_id'],
            $data['branch_id'] ?? null,
            $data['order_origin'] ?? null,
            $data['fulfilment_method'] ?? null,
            $at
        );

        return response()->json($result);
    }
}
