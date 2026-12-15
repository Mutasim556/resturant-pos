<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantIngredient;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantRecipe;
use Modules\Business\Services\AllergenPropagationService;
use Modules\Business\Services\RecipeManagementService;

class RecipeController extends Controller
{
    public function index(Request $request, AllergenPropagationService $propagation): Response
    {
        $business = Business::query()->first();

        $recipes = $business
            ? RestaurantRecipe::query()
                ->with(['currentVersion.ingredients.ingredient', 'versions'])
                ->where('business_id', $business->id)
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

        $ingredients = $business
            ? RestaurantIngredient::query()
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantIngredient::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'dimension', 'canonical_unit'])
            : collect();

        $mapped = $recipes->map(function (RestaurantRecipe $r) use ($business, $propagation): array {
            $ver = $r->currentVersion;
            $propagated = ($business && $ver) ? $propagation->propagateForRecipeVersion($business, $ver) : [];

            return [
                'id' => $r->id,
                'name' => $r->name,
                'target_type' => $r->target_type,
                'target_id' => $r->target_id,
                'status' => $r->status,
                'version_number' => $ver?->version_number ?? 1,
                'versions_count' => $r->versions->count(),
                'ingredients' => $ver ? $ver->ingredients->map(fn ($ri): array => [
                    'id' => $ri->id,
                    'ingredient_id' => $ri->ingredient_id,
                    'ingredient_name' => $ri->ingredient?->name ?? '',
                    'quantity' => $ri->quantity,
                    'unit_code' => $ri->unit_code,
                    'canonical_quantity' => $ri->canonical_quantity,
                    'canonical_unit' => $ri->canonical_unit,
                ])->values()->all() : [],
                'propagated_allergens' => $propagated,
            ];
        })->values();

        $active = $mapped->where('status', '!=', RestaurantRecipe::STATUS_ARCHIVED);

        return Inertia::render('Business::FoodSafety/Recipes/Index', [
            'recipes' => $mapped,
            'products' => $products,
            'ingredients' => $ingredients,
            'metrics' => [
                'total_recipes' => $active->count(),
                'complete_recipes' => $active->filter(fn ($r) => count($r['ingredients']) > 0)->count(),
                'unknown_findings' => $active->sum(fn ($r) => collect($r['propagated_allergens'])->where('presence', 'unknown')->count()),
                'archived_recipes' => $mapped->where('status', RestaurantRecipe::STATUS_ARCHIVED)->count(),
            ],
        ]);
    }

    public function store(Request $request, RecipeManagementService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'target_type' => ['required', 'in:product,variant,modifier_option'],
            'target_id' => ['required', 'string'],
            'status' => ['nullable', 'in:draft,active'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'ingredients' => ['required', 'array', 'min:1'],
            'ingredients.*.ingredient_id' => ['required', 'string'],
            'ingredients.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'ingredients.*.unit_code' => ['required', 'string'],
        ]);

        $service->createRecipe($business, $request->user(), $data);

        return back()->with('success', 'Recipe created.');
    }

    public function storeRevision(Request $request, string $recipe, RecipeManagementService $service): RedirectResponse
    {
        $model = RestaurantRecipe::query()->findOrFail($recipe);
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:140'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'ingredients' => ['required', 'array', 'min:1'],
            'ingredients.*.ingredient_id' => ['required', 'string'],
            'ingredients.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'ingredients.*.unit_code' => ['required', 'string'],
        ]);

        $service->createRevision($model, $request->user(), $data);

        return back()->with('success', 'New recipe version created.');
    }

    public function archive(string $recipe, RecipeManagementService $service): RedirectResponse
    {
        $model = RestaurantRecipe::query()->findOrFail($recipe);
        $service->archive($model);

        return back()->with('success', 'Recipe archived.');
    }

    public function restore(string $recipe, RecipeManagementService $service): RedirectResponse
    {
        $model = RestaurantRecipe::query()->findOrFail($recipe);
        $service->restore($model);

        return back()->with('success', 'Recipe restored.');
    }
}
