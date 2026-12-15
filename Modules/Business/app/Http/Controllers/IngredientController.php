<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantIngredient;
use Modules\Business\Models\RestaurantIngredientCategory;
use Modules\Business\Services\IngredientService;

class IngredientController extends Controller
{
    public function index(Request $request): Response
    {
        $business = Business::query()->first();

        $ingredients = $business
            ? RestaurantIngredient::query()
                ->with(['category', 'specifications'])
                ->where('business_id', $business->id)
                ->orderBy('name')
                ->get()
            : collect();

        $categories = $business
            ? RestaurantIngredientCategory::query()
                ->where('business_id', $business->id)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'colour_theme'])
            : collect();

        $mapped = $ingredients->map(fn (RestaurantIngredient $i): array => [
            'id' => $i->id,
            'category_id' => $i->category_id,
            'category_name' => $i->category?->name ?? 'Uncategorised',
            'name' => $i->name,
            'code' => $i->code,
            'description' => $i->description,
            'dimension' => $i->dimension,
            'canonical_unit' => $i->canonical_unit,
            'purchase_unit_name' => $i->purchase_unit_name,
            'purchase_unit_quantity' => $i->purchase_unit_quantity,
            'purchase_unit_code' => $i->purchase_unit_code,
            'image_url' => $i->image_path ? asset('storage/' . $i->image_path) : null,
            'colour_theme' => $i->colour_theme,
            'status' => $i->status,
            'version' => $i->version,
            'specifications' => $i->specifications->map(fn ($s): array => [
                'id' => $s->id,
                'supplier_name' => $s->supplier_name,
                'supplier_product_code' => $s->supplier_product_code,
                'verification_status' => $s->verification_status,
                'spec_version' => $s->spec_version,
            ])->values()->all(),
        ])->values();

        $active = $mapped->where('status', '!=', RestaurantIngredient::STATUS_ARCHIVED);

        return Inertia::render('Business::Ingredients/Index', [
            'ingredients' => $mapped,
            'categories' => $categories,
            'metrics' => [
                'total_ingredients' => $active->count(),
                'categories_count' => $categories->count(),
                'verified_specs' => $active->filter(fn ($i) => collect($i['specifications'])->contains('verification_status', 'verified'))->count(),
                'archived_ingredients' => $mapped->where('status', RestaurantIngredient::STATUS_ARCHIVED)->count(),
            ],
        ]);
    }

    public function store(Request $request, IngredientService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'code' => ['nullable', 'string', 'max:64'],
            'category_id' => ['nullable', 'string'],
            'description' => ['nullable', 'string', 'max:1000'],
            'dimension' => ['required', 'in:mass,volume,count'],
            'purchase_unit_name' => ['nullable', 'string', 'max:64'],
            'purchase_unit_quantity' => ['nullable', 'numeric', 'min:0.0001'],
            'purchase_unit_code' => ['nullable', 'string', 'max:24'],
            'supplier_name' => ['nullable', 'string', 'max:140'],
            'supplier_product_code' => ['nullable', 'string', 'max:64'],
            'colour_theme' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', 'in:draft,active,inactive'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $service->create($business, $request->user(), $data, $request->file('image'));

        return back()->with('success', 'Ingredient created.');
    }

    public function update(Request $request, string $ingredient, IngredientService $service): RedirectResponse
    {
        $model = RestaurantIngredient::query()->findOrFail($ingredient);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'category_id' => ['nullable', 'string'],
            'description' => ['nullable', 'string', 'max:1000'],
            'purchase_unit_name' => ['nullable', 'string', 'max:64'],
            'purchase_unit_quantity' => ['nullable', 'numeric', 'min:0.0001'],
            'purchase_unit_code' => ['nullable', 'string', 'max:24'],
            'colour_theme' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', 'in:draft,active,inactive'],
            'version' => ['nullable', 'integer'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $service->update($model, $request->user(), $data, $request->file('image'));

        return back()->with('success', 'Ingredient updated.');
    }

    public function archive(Request $request, string $ingredient, IngredientService $service): RedirectResponse
    {
        $model = RestaurantIngredient::query()->findOrFail($ingredient);
        $service->archive($model, $request->user());

        return back()->with('success', 'Ingredient archived.');
    }

    public function restore(Request $request, string $ingredient, IngredientService $service): RedirectResponse
    {
        $model = RestaurantIngredient::query()->findOrFail($ingredient);
        $service->restore($model, $request->user());

        return back()->with('success', 'Ingredient restored.');
    }
}
