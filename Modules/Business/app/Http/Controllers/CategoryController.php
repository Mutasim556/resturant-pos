<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCategory;
use Modules\Business\Services\CategoryService;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $business = Business::query()->first();
        $categories = $business
            ? RestaurantCategory::query()
                ->where('business_id', $business->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        $byId = $categories->keyBy('id');

        $mapped = $categories->map(function (RestaurantCategory $cat) use ($byId, $categories): array {
            $effectiveVisible = $cat->is_visible && $cat->status === RestaurantCategory::STATUS_ACTIVE;
            $cursor = $cat->parent_id ? $byId->get($cat->parent_id) : null;
            while ($cursor && $effectiveVisible) {
                if (! $cursor->is_visible || $cursor->status !== RestaurantCategory::STATUS_ACTIVE) {
                    $effectiveVisible = false;
                    break;
                }
                $cursor = $cursor->parent_id ? $byId->get($cursor->parent_id) : null;
            }

            return [
                'id' => $cat->id,
                'parent_id' => $cat->parent_id,
                'parent_name' => $cat->parent_id ? $byId->get($cat->parent_id)?->name : null,
                'code' => $cat->code,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'description' => $cat->description,
                'icon_key' => $cat->icon_key,
                'colour_theme' => $cat->colour_theme,
                'sort_order' => $cat->sort_order,
                'is_visible' => $cat->is_visible,
                'effective_visible' => $effectiveVisible,
                'status' => $cat->status,
                'version' => $cat->version,
                'children_count' => $categories->where('parent_id', $cat->id)->count(),
            ];
        })->values();

        return Inertia::render('Business::Categories/Index', [
            'categories' => $mapped,
            'metrics' => [
                'root_categories' => $mapped->whereNull('parent_id')->where('status', 'active')->count(),
                'active_categories' => $mapped->where('status', 'active')->count(),
                'subcategories' => $mapped->whereNotNull('parent_id')->where('status', 'active')->count(),
                'effectively_hidden' => $mapped->where('status', 'active')->where('effective_visible', false)->count(),
            ],
        ]);
    }

    public function store(Request $request, CategoryService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:40'],
            'parent_id' => ['nullable', 'string'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon_key' => ['nullable', 'string', 'max:40'],
            'colour_theme' => ['nullable', 'string', 'max:24'],
            'is_visible' => ['nullable', 'boolean'],
        ]);

        $service->create($business, $request->user(), $data);

        return back()->with('success', 'Category created.');
    }

    public function update(Request $request, string $category, CategoryService $service): RedirectResponse
    {
        $model = RestaurantCategory::query()->findOrFail($category);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'string'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon_key' => ['nullable', 'string', 'max:40'],
            'colour_theme' => ['nullable', 'string', 'max:24'],
            'is_visible' => ['nullable', 'boolean'],
            'version' => ['nullable', 'integer'],
        ]);

        $service->update($model, $request->user(), $data);

        return back()->with('success', 'Category updated.');
    }

    public function toggleVisibility(Request $request, string $category, CategoryService $service): RedirectResponse
    {
        $model = RestaurantCategory::query()->findOrFail($category);
        $service->update($model, $request->user(), [
            'is_visible' => ! $model->is_visible,
            'version' => $model->version,
        ]);

        return back()->with('success', 'Category visibility updated.');
    }

    public function reorder(Request $request, CategoryService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'parent_id' => ['nullable', 'string'],
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => ['string'],
        ]);

        $service->reorder($business, $data['parent_id'] ?? null, $data['ordered_ids']);

        return back()->with('success', 'Categories reordered.');
    }

    public function archive(Request $request, string $category, CategoryService $service): RedirectResponse
    {
        $model = RestaurantCategory::query()->findOrFail($category);
        $service->archive($model, $request->user());

        return back()->with('success', 'Category archived.');
    }

    public function restore(Request $request, string $category, CategoryService $service): RedirectResponse
    {
        $model = RestaurantCategory::query()->findOrFail($category);
        $service->restore($model, $request->user());

        return back()->with('success', 'Category restored.');
    }
}
