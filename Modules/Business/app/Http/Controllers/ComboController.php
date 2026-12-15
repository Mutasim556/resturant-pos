<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCombo;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;
use Modules\Business\Services\ComboSelectionValidator;
use Modules\Business\Services\ComboService;

class ComboController extends Controller
{
    public function index(Request $request): Response
    {
        $business = Business::query()->first();

        $combos = $business
            ? RestaurantCombo::query()
                ->with(['componentGroups.options.product', 'componentGroups.options.variant', 'assignments.product', 'assignments.variant', 'servingSizes'])
                ->where('business_id', $business->id)
                ->orderBy('sort_order')
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $products = $business
            ? RestaurantProduct::query()
                ->with(['variants:id,product_id,name,sku,price_pence'])
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantProduct::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'pricing_mode', 'base_price_pence'])
            : collect();

        $mapped = $combos->map(fn (RestaurantCombo $c): array => [
            'id' => $c->id,
            'name' => $c->name,
            'code' => $c->code,
            'description' => $c->description,
            'combo_type' => $c->combo_type,
            'serving_mode' => $c->serving_mode ?? 'fixed_sharing',
            'min_people' => $c->min_people ?? 1,
            'max_people' => $c->max_people,
            'price_pence' => $c->price_pence,
            'per_person_price_pence' => $c->per_person_price_pence,
            'serving_sizes' => $c->servingSizes->map(fn ($s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'code' => $s->code,
                'min_people' => $s->min_people,
                'max_people' => $s->max_people,
                'price_pence' => $s->price_pence,
                'is_default' => $s->is_default,
                'is_available' => $s->is_available,
            ])->values()->all(),
            'currency_code' => $c->currency_code,
            'image_url' => $c->image_path ? asset('storage/' . $c->image_path) : null,
            'colour_theme' => $c->colour_theme,
            'sort_order' => $c->sort_order,
            'status' => $c->status,
            'version' => $c->version,
            'component_groups' => $c->componentGroups->map(fn ($g): array => [
                'id' => $g->id,
                'name' => $g->name,
                'heading' => $g->heading,
                'is_required' => $g->is_required,
                'min_quantity' => $g->min_quantity,
                'max_quantity' => $g->max_quantity,
                'is_repeatable' => $g->is_repeatable,
                'options' => $g->options->map(fn ($o): array => [
                    'id' => $o->id,
                    'product_id' => $o->product_id,
                    'product_name' => $o->product?->name ?? '',
                    'variant_id' => $o->variant_id,
                    'variant_name' => $o->variant?->name ?? null,
                    'included_quantity' => $o->included_quantity,
                    'max_quantity' => $o->max_quantity,
                    'substitution_price_pence' => $o->substitution_price_pence,
                    'is_default' => $o->is_default,
                    'is_available' => $o->is_available,
                ])->values()->all(),
            ])->values()->all(),
            'assignments' => $c->assignments->map(fn ($a): array => [
                'id' => $a->id,
                'product_id' => $a->product_id,
                'product_name' => $a->product?->name ?? '',
                'variant_id' => $a->variant_id,
                'variant_name' => $a->variant?->name ?? null,
            ])->values()->all(),
        ])->values();

        $activeRecords = $mapped->where('status', '!=', RestaurantCombo::STATUS_ARCHIVED);

        return Inertia::render('Business::ComboMeals/Index', [
            'combos' => $mapped,
            'products' => $products,
            'metrics' => [
                'total_combos' => $activeRecords->count(),
                'fixed_combos' => $activeRecords->where('combo_type', RestaurantCombo::TYPE_FIXED_COMBO)->count(),
                'meal_upgrades' => $activeRecords->where('combo_type', RestaurantCombo::TYPE_MEAL_UPGRADE)->count(),
                'component_groups' => $activeRecords->sum(fn ($c) => count($c['component_groups'])),
            ],
        ]);
    }

    public function store(Request $request, ComboService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'code' => ['nullable', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:1000'],
            'combo_type' => ['required', 'in:fixed_combo,meal_upgrade'],
            'serving_mode' => ['nullable', 'in:fixed_sharing,variable_sharing,per_person'],
            'min_people' => ['nullable', 'integer', 'min:1'],
            'max_people' => ['nullable', 'integer', 'min:1'],
            'price_pence' => ['required', 'integer', 'min:0'],
            'per_person_price_pence' => ['nullable', 'integer', 'min:0'],
            'serving_sizes' => ['nullable', 'array'],
            'colour_theme' => ['nullable', 'string', 'max:32'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'in:draft,active,inactive'],
            'component_groups' => ['nullable', 'array'],
            'assignments' => ['nullable', 'array'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $service->create($business, $request->user(), $data, $request->file('image'));

        return back()->with('success', 'Combo meal created.');
    }

    public function update(Request $request, string $combo, ComboService $service): RedirectResponse
    {
        $model = RestaurantCombo::query()->findOrFail($combo);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'code' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:1000'],
            'combo_type' => ['required', 'in:fixed_combo,meal_upgrade'],
            'serving_mode' => ['nullable', 'in:fixed_sharing,variable_sharing,per_person'],
            'min_people' => ['nullable', 'integer', 'min:1'],
            'max_people' => ['nullable', 'integer', 'min:1'],
            'price_pence' => ['required', 'integer', 'min:0'],
            'per_person_price_pence' => ['nullable', 'integer', 'min:0'],
            'serving_sizes' => ['nullable', 'array'],
            'colour_theme' => ['nullable', 'string', 'max:32'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'in:draft,active,inactive'],
            'version' => ['nullable', 'integer'],
            'component_groups' => ['nullable', 'array'],
            'assignments' => ['nullable', 'array'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $service->update($model, $request->user(), $data, $request->file('image'));

        return back()->with('success', 'Combo meal updated.');
    }

    public function archive(Request $request, string $combo, ComboService $service): RedirectResponse
    {
        $model = RestaurantCombo::query()->findOrFail($combo);
        $service->archive($model, $request->user());

        return back()->with('success', 'Combo meal archived.');
    }

    public function restore(Request $request, string $combo, ComboService $service): RedirectResponse
    {
        $model = RestaurantCombo::query()->findOrFail($combo);
        $service->restore($model, $request->user());

        return back()->with('success', 'Combo meal restored.');
    }

    public function validateSelection(Request $request, ComboSelectionValidator $validator): JsonResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'combo_id' => ['required', 'string'],
            'parent_product_id' => ['nullable', 'string'],
            'parent_variant_id' => ['nullable', 'string'],
            'selections' => ['nullable', 'array'],
        ]);

        $combo = RestaurantCombo::query()->findOrFail($data['combo_id']);
        $parentProduct = ! empty($data['parent_product_id'])
            ? RestaurantProduct::query()->find($data['parent_product_id'])
            : null;
        $parentVariant = ! empty($data['parent_variant_id'])
            ? RestaurantProductVariant::query()->find($data['parent_variant_id'])
            : null;

        $result = $validator->validate($business, $combo, $parentProduct, $parentVariant, $data['selections'] ?? []);

        return response()->json($result, $result['valid'] ? 200 : 422);
    }
}
