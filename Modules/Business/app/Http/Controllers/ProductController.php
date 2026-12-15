<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCategory;
use Modules\Business\Models\RestaurantModifierGroup;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Services\ProductService;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $business = Business::query()->first();
        $products = $business
            ? RestaurantProduct::query()
                ->with(['category', 'variants', 'modifierGroups'])
                ->where('business_id', $business->id)
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $modifierGroups = $business
            ? RestaurantModifierGroup::query()
                ->with(['options' => fn ($q) => $q->where('status', '!=', 'archived')->orderBy('sort_order')->orderBy('name')])
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantModifierGroup::STATUS_ARCHIVED)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn ($mg): array => [
                    'id' => $mg->id,
                    'name' => $mg->name,
                    'code' => $mg->code,
                    'selection_mode' => (int) $mg->max_selections === 1 ? 'single' : 'multiple',
                    'is_required' => (int) $mg->min_selections > 0,
                    'min_selections' => (int) $mg->min_selections,
                    'max_selections' => (int) $mg->max_selections,
                    'is_repeatable' => (bool) $mg->is_repeatable,
                    'colour_theme' => $mg->colour_theme ?? 'sage',
                    'status' => $mg->status,
                    'options' => $mg->options->map(fn ($opt): array => [
                        'id' => $opt->id,
                        'name' => $opt->name,
                        'price_pence' => (int) $opt->price_pence,
                        'max_quantity' => (int) $opt->max_quantity,
                        'is_default' => (bool) $opt->is_default,
                        'is_available' => (bool) $opt->is_available,
                    ])->values()->all(),
                ])
            : collect();

        $categories = $business
            ? RestaurantCategory::query()
                ->where('business_id', $business->id)
                ->where('status', RestaurantCategory::STATUS_ACTIVE)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'code', 'colour_theme', 'icon_key'])
            : collect();

        $mapped = $products->map(fn (RestaurantProduct $p): array => [
            'id' => $p->id,
            'category_id' => $p->category_id,
            'category_name' => $p->category?->name ?? 'Uncategorised',
            'category_colour' => $p->category?->colour_theme ?? 'sage',
            'category_icon' => $p->category?->icon_key ?? 'Utensils',
            'name' => $p->name,
            'slug' => $p->slug,
            'sku' => $p->sku,
            'barcode' => $p->barcode,
            'short_description' => $p->short_description,
            'description' => $p->description,
            'product_type' => $p->product_type,
            'pricing_mode' => $p->pricing_mode ?? 'simple',
            'base_price_pence' => $p->base_price_pence,
            'variants' => $p->variants->map(fn ($v): array => [
                'id' => $v->id,
                'name' => $v->name,
                'sku' => $v->sku,
                'barcode' => $v->barcode,
                'price_pence' => $v->price_pence,
                'is_available' => $v->is_available,
                'is_default' => $v->is_default,
                'status' => $v->status,
            ])->values()->all(),
            'image_url' => $p->image_path ? asset('storage/' . $p->image_path) : null,
            'modifier_groups' => $p->modifierGroups->map(fn ($mg): array => [
                'id' => $mg->id,
                'name' => $mg->name,
                'code' => $mg->code,
                'selection_mode' => (int) $mg->max_selections === 1 ? 'single' : 'multiple',
                'is_required' => (int) $mg->min_selections > 0,
                'min_selections' => (int) $mg->min_selections,
                'max_selections' => (int) $mg->max_selections,
                'is_repeatable' => (bool) $mg->is_repeatable,
                'colour_theme' => $mg->colour_theme ?? 'sage',
                'status' => $mg->status,
            ])->values()->all(),
            'dietary_claims' => $p->dietary_claims ?? [],
            'status' => $p->status,
            'version' => $p->version,
        ])->values();

        return Inertia::render('Business::Products/Index', [
            'products' => $mapped,
            'categories' => $categories,
            'modifierGroups' => $modifierGroups,
            'metrics' => [
                'total_products' => $mapped->where('status', '!=', RestaurantProduct::STATUS_ARCHIVED)->count(),
                'active_products' => $mapped->where('status', RestaurantProduct::STATUS_ACTIVE)->count(),
                'categories_count' => $mapped->where('status', '!=', RestaurantProduct::STATUS_ARCHIVED)->pluck('category_id')->unique()->count(),
                'archived_products' => $mapped->where('status', RestaurantProduct::STATUS_ARCHIVED)->count(),
            ],
        ]);
    }

    public function store(Request $request, ProductService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'category_id' => ['required', 'string'],
            'sku' => ['nullable', 'string', 'max:64'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'product_type' => ['nullable', 'in:food,beverage,other'],
            'pricing_mode' => ['nullable', 'in:simple,variable'],
            'base_price_pence' => ['nullable', 'integer', 'min:0'],
            'variants' => ['nullable', 'array'],
            'variants.*.name' => ['required_with:variants', 'string', 'max:120'],
            'variants.*.sku' => ['required_with:variants', 'string', 'max:64'],
            'variants.*.price_pence' => ['required_with:variants', 'integer', 'min:0'],
            'variants.*.is_available' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:draft,active,inactive'],
            'modifier_group_ids' => ['nullable', 'array'],
            'modifier_group_ids.*' => ['string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $service->create($business, $request->user(), $data, $request->file('image'));

        return back()->with('success', 'Product created.');
    }

    public function update(Request $request, string $product, ProductService $service): RedirectResponse
    {
        $model = RestaurantProduct::query()->findOrFail($product);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'category_id' => ['required', 'string'],
            'sku' => ['required', 'string', 'max:64'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'product_type' => ['nullable', 'in:food,beverage,other'],
            'pricing_mode' => ['nullable', 'in:simple,variable'],
            'base_price_pence' => ['nullable', 'integer', 'min:0'],
            'variants' => ['nullable', 'array'],
            'variants.*.name' => ['required_with:variants', 'string', 'max:120'],
            'variants.*.sku' => ['required_with:variants', 'string', 'max:64'],
            'variants.*.price_pence' => ['required_with:variants', 'integer', 'min:0'],
            'variants.*.is_available' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:draft,active,inactive'],
            'modifier_group_ids' => ['nullable', 'array'],
            'modifier_group_ids.*' => ['string'],
            'version' => ['nullable', 'integer'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $service->update($model, $request->user(), $data, $request->file('image'));

        return back()->with('success', 'Product updated.');
    }

    public function archive(Request $request, string $product, ProductService $service): RedirectResponse
    {
        $model = RestaurantProduct::query()->findOrFail($product);
        $service->archive($model, $request->user());

        return back()->with('success', 'Product archived.');
    }

    public function restore(Request $request, string $product, ProductService $service): RedirectResponse
    {
        $model = RestaurantProduct::query()->findOrFail($product);
        $service->restore($model, $request->user());

        return back()->with('success', 'Product restored.');
    }

    public function toggleStatus(Request $request, string $product, ProductService $service): RedirectResponse
    {
        $model = RestaurantProduct::query()->findOrFail($product);
        $nextStatus = $model->status === RestaurantProduct::STATUS_ACTIVE
            ? RestaurantProduct::STATUS_INACTIVE
            : RestaurantProduct::STATUS_ACTIVE;

        $service->update($model, $request->user(), [
            'status' => $nextStatus,
            'version' => $model->version,
        ]);

        return back()->with('success', "Product marked as {$nextStatus}.");
    }
}
