<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantModifierGroup;
use Modules\Business\Models\RestaurantModifierOption;
use Modules\Business\Models\RestaurantModifierOptionExclusion;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;
use Modules\Business\Services\ModifierOptionService;
use Modules\Business\Services\ModifierSelectionValidator;

class ModifierOptionController extends Controller
{
    public function index(Request $request): Response
    {
        $business = Business::query()->first();

        $options = $business
            ? RestaurantModifierOption::query()
                ->with(['modifierGroup', 'overrides.product', 'overrides.variant'])
                ->where('business_id', $business->id)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
            : collect();

        $exclusions = $business
            ? RestaurantModifierOptionExclusion::query()
                ->where('business_id', $business->id)
                ->get()
            : collect();

        $groups = $business
            ? RestaurantModifierGroup::query()
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantModifierGroup::STATUS_ARCHIVED)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
            : collect();

        $products = $business
            ? RestaurantProduct::query()
                ->with(['variants:id,product_id,name,sku,price_pence'])
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantProduct::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'pricing_mode'])
            : collect();

        $mapped = $options->map(function (RestaurantModifierOption $o) use ($exclusions): array {
            $excludedIds = $exclusions
                ->filter(fn ($ex) => $ex->option_a_id === $o->id || $ex->option_b_id === $o->id)
                ->map(fn ($ex) => $ex->option_a_id === $o->id ? $ex->option_b_id : $ex->option_a_id)
                ->values()
                ->all();

            return [
                'id' => $o->id,
                'modifier_group_id' => $o->modifier_group_id,
                'modifier_group_name' => $o->modifierGroup?->name ?? 'Unassigned',
                'modifier_group_repeatable' => (bool) ($o->modifierGroup?->is_repeatable ?? false),
                'name' => $o->name,
                'customer_name' => $o->customer_name,
                'kitchen_label' => $o->kitchen_label,
                'code' => $o->code,
                'description' => $o->description,
                'classification' => $o->classification,
                'price_pence' => $o->price_pence,
                'max_quantity' => $o->max_quantity,
                'is_default' => $o->is_default,
                'default_quantity' => $o->default_quantity,
                'is_available' => $o->is_available,
                'show_on_receipt' => $o->show_on_receipt,
                'show_on_kitchen' => $o->show_on_kitchen,
                'image_url' => $o->image_path ? asset('storage/' . $o->image_path) : null,
                'icon_key' => $o->icon_key,
                'colour_theme' => $o->colour_theme,
                'sort_order' => $o->sort_order,
                'status' => $o->status,
                'version' => $o->version,
                'excluded_option_ids' => $excludedIds,
                'overrides' => $o->overrides->map(fn ($ov): array => [
                    'id' => $ov->id,
                    'product_id' => $ov->product_id,
                    'product_name' => $ov->product?->name ?? '',
                    'variant_id' => $ov->variant_id,
                    'variant_name' => $ov->variant?->name ?? null,
                    'price_pence_override' => $ov->price_pence_override,
                    'is_available_override' => $ov->is_available_override,
                ])->values()->all(),
            ];
        })->values();

        $activeRecords = $mapped->where('status', '!=', RestaurantModifierOption::STATUS_ARCHIVED);

        return Inertia::render('Business::ModifierOptions/Index', [
            'options' => $mapped,
            'groups' => $groups,
            'products' => $products,
            'metrics' => [
                'total_options' => $activeRecords->count(),
                'free_options' => $activeRecords->where('price_pence', 0)->count(),
                'paid_options' => $activeRecords->where('price_pence', '>', 0)->count(),
                'repeatable_options' => $activeRecords->where('max_quantity', '>', 1)->count(),
            ],
        ]);
    }

    public function store(Request $request, ModifierOptionService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'modifier_group_id' => ['required', 'string'],
            'name' => ['required', 'string', 'max:140'],
            'customer_name' => ['nullable', 'string', 'max:140'],
            'kitchen_label' => ['nullable', 'string', 'max:140'],
            'code' => ['nullable', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:1000'],
            'classification' => ['nullable', 'in:flavour,heat_level,sauce,side,extra,removal,other'],
            'price_pence' => ['required', 'integer', 'min:0'],
            'max_quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'is_default' => ['nullable', 'boolean'],
            'default_quantity' => ['nullable', 'integer', 'min:0', 'max:99'],
            'is_available' => ['nullable', 'boolean'],
            'show_on_receipt' => ['nullable', 'boolean'],
            'show_on_kitchen' => ['nullable', 'boolean'],
            'icon_key' => ['nullable', 'string', 'max:64'],
            'colour_theme' => ['nullable', 'string', 'max:32'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'in:draft,active,inactive'],
            'overrides' => ['nullable', 'array'],
            'excluded_option_ids' => ['nullable', 'array'],
            'excluded_option_ids.*' => ['string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $service->create($business, $request->user(), $data, $request->file('image'));

        return back()->with('success', 'Modifier option created.');
    }

    public function update(Request $request, string $option, ModifierOptionService $service): RedirectResponse
    {
        $model = RestaurantModifierOption::query()->findOrFail($option);
        $data = $request->validate([
            'modifier_group_id' => ['required', 'string'],
            'name' => ['required', 'string', 'max:140'],
            'customer_name' => ['nullable', 'string', 'max:140'],
            'kitchen_label' => ['nullable', 'string', 'max:140'],
            'code' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:1000'],
            'classification' => ['nullable', 'in:flavour,heat_level,sauce,side,extra,removal,other'],
            'price_pence' => ['required', 'integer', 'min:0'],
            'max_quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'is_default' => ['nullable', 'boolean'],
            'default_quantity' => ['nullable', 'integer', 'min:0', 'max:99'],
            'is_available' => ['nullable', 'boolean'],
            'show_on_receipt' => ['nullable', 'boolean'],
            'show_on_kitchen' => ['nullable', 'boolean'],
            'icon_key' => ['nullable', 'string', 'max:64'],
            'colour_theme' => ['nullable', 'string', 'max:32'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'in:draft,active,inactive'],
            'version' => ['nullable', 'integer'],
            'overrides' => ['nullable', 'array'],
            'excluded_option_ids' => ['nullable', 'array'],
            'excluded_option_ids.*' => ['string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $service->update($model, $request->user(), $data, $request->file('image'));

        return back()->with('success', 'Modifier option updated.');
    }

    public function toggleAvailability(Request $request, string $option, ModifierOptionService $service): RedirectResponse
    {
        $model = RestaurantModifierOption::query()->findOrFail($option);
        $service->toggleAvailability($model, $request->user());

        return back()->with('success', 'Option availability updated.');
    }

    public function archive(Request $request, string $option, ModifierOptionService $service): RedirectResponse
    {
        $model = RestaurantModifierOption::query()->findOrFail($option);
        $service->archive($model, $request->user());

        return back()->with('success', 'Modifier option archived.');
    }

    public function restore(Request $request, string $option, ModifierOptionService $service): RedirectResponse
    {
        $model = RestaurantModifierOption::query()->findOrFail($option);
        $service->restore($model, $request->user());

        return back()->with('success', 'Modifier option restored.');
    }

    public function validateSelection(Request $request, ModifierSelectionValidator $validator): JsonResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'product_id' => ['required', 'string'],
            'variant_id' => ['nullable', 'string'],
            'selections' => ['nullable', 'array'],
            'selections.*.option_id' => ['required_with:selections', 'string'],
            'selections.*.quantity' => ['required_with:selections', 'integer', 'min:1'],
        ]);

        $product = RestaurantProduct::query()->findOrFail($data['product_id']);
        $variant = ! empty($data['variant_id'])
            ? RestaurantProductVariant::query()->find($data['variant_id'])
            : null;

        $result = $validator->validate($business, $product, $variant, $data['selections'] ?? []);

        return response()->json($result, $result['valid'] ? 200 : 422);
    }
}
