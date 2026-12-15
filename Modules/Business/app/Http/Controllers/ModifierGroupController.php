<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantModifierGroup;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Services\ModifierGroupService;

class ModifierGroupController extends Controller
{
    public function index(Request $request): Response
    {
        $business = Business::query()->first();
        $groups = $business
            ? RestaurantModifierGroup::query()
                ->with('products:id,name,sku')
                ->where('business_id', $business->id)
                ->orderBy('sort_order')
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $products = $business
            ? RestaurantProduct::query()
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantProduct::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'sku'])
            : collect();

        $mapped = $groups->map(fn (RestaurantModifierGroup $g): array => [
            'id' => $g->id,
            'code' => $g->code,
            'name' => $g->name,
            'display_name' => $g->display_name,
            'description' => $g->description,
            'selection_type' => $g->selection_type,
            'minimum_selections' => $g->minimum_selections,
            'maximum_selections' => $g->maximum_selections,
            'allow_repeat' => $g->allow_repeat,
            'default_selection_policy' => $g->default_selection_policy,
            'colour_theme' => $g->colour_theme,
            'status' => $g->status,
            'version' => $g->version,
            'product_ids' => $g->products->pluck('id')->values()->all(),
            'assigned_products_count' => $g->products->count(),
        ])->values();

        return Inertia::render('Business::ModifierGroups/Index', [
            'groups' => $mapped,
            'products' => $products,
            'metrics' => [
                'total_groups' => $mapped->where('status', 'active')->count(),
                'required_groups' => $mapped->where('status', 'active')->where('minimum_selections', '>', 0)->count(),
                'optional_groups' => $mapped->where('status', 'active')->where('minimum_selections', 0)->count(),
                'repeatable_groups' => $mapped->where('status', 'active')->where('allow_repeat', true)->count(),
            ],
        ]);
    }

    public function store(Request $request, ModifierGroupService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:40'],
            'display_name' => ['nullable', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:1000'],
            'selection_type' => ['required', 'in:single,multiple'],
            'minimum_selections' => ['required', 'integer', 'min:0'],
            'maximum_selections' => ['required', 'integer', 'min:1'],
            'allow_repeat' => ['nullable', 'boolean'],
            'colour_theme' => ['nullable', 'string', 'max:24'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['string'],
        ]);

        $service->create($business, $request->user(), $data);

        return back()->with('success', 'Modifier group created.');
    }

    public function update(Request $request, string $group, ModifierGroupService $service): RedirectResponse
    {
        $model = RestaurantModifierGroup::query()->findOrFail($group);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'display_name' => ['nullable', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:1000'],
            'selection_type' => ['required', 'in:single,multiple'],
            'minimum_selections' => ['required', 'integer', 'min:0'],
            'maximum_selections' => ['required', 'integer', 'min:1'],
            'allow_repeat' => ['nullable', 'boolean'],
            'colour_theme' => ['nullable', 'string', 'max:24'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['string'],
            'version' => ['nullable', 'integer'],
        ]);

        $service->update($model, $request->user(), $data);

        return back()->with('success', 'Modifier group updated.');
    }

    public function archive(Request $request, string $group, ModifierGroupService $service): RedirectResponse
    {
        $model = RestaurantModifierGroup::query()->findOrFail($group);
        $service->archive($model, $request->user());

        return back()->with('success', 'Modifier group archived.');
    }

    public function restore(Request $request, string $group, ModifierGroupService $service): RedirectResponse
    {
        $model = RestaurantModifierGroup::query()->findOrFail($group);
        $service->restore($model, $request->user());

        return back()->with('success', 'Modifier group restored.');
    }
}
