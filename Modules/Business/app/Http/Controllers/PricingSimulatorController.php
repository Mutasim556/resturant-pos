<?php

namespace Modules\Business\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCategory;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Services\PricingContractEngine;

class PricingSimulatorController extends Controller
{
    public function __construct(
        private readonly PricingContractEngine $engine,
    ) {}

    public function index(): Response
    {
        $business = Business::query()->firstOrFail();

        $branches = Branch::query()
            ->where('business_id', $business->id)
            ->select(['id', 'name', 'code'])
            ->get();

        $categories = RestaurantCategory::query()
            ->where('business_id', $business->id)
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();

        $products = RestaurantProduct::query()
            ->where('business_id', $business->id)
            ->with([
                'category:id,name',
                'variants' => fn ($q) => $q->orderBy('id'),
                'modifierGroups' => fn ($q) => $q->with(['options' => fn ($oq) => $oq->orderBy('id')]),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (RestaurantProduct $p): array {
                $variants = $p->variants->map(fn ($v) => [
                    'id' => $v->id,
                    'name' => $v->name,
                    'sku' => $v->sku,
                    'price_pence' => $v->price_pence !== null ? (int) $v->price_pence : null,
                    'is_default' => (bool) $v->is_default,
                    'is_available' => (bool) ($v->is_available ?? true),
                ])->values()->all();

                $variantPrices = array_values(array_filter(
                    array_column($variants, 'price_pence'),
                    static fn ($v) => $v !== null
                ));

                $isVariable = $p->product_type === 'variable' || count($variants) > 0;
                $basePricePence = ! $isVariable && $p->base_price_pence !== null && (int) $p->base_price_pence > 0
                    ? (int) $p->base_price_pence
                    : null;

                $modifierGroups = $p->modifierGroups->map(fn ($g) => [
                    'id' => $g->id,
                    'name' => $g->name,
                    'selection_type' => $g->selection_type ?? 'single',
                    'is_required' => (bool) ($g->is_required ?? false),
                    'min_select' => (int) ($g->min_select ?? 0),
                    'max_select' => (int) ($g->max_select ?? 1),
                    'options' => $g->options->map(fn ($o) => [
                        'id' => $o->id,
                        'name' => $o->name,
                        'price_pence' => (int) ($o->price_pence ?? 0),
                        'is_default' => (bool) ($o->is_default ?? false),
                    ])->values()->all(),
                ])->values()->all();

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'sku' => $p->sku,
                    'category_id' => $p->category_id,
                    'category_name' => $p->category?->name ?? 'Uncategorised',
                    'product_type' => $isVariable ? 'variable' : ($p->product_type ?? 'simple'),
                    'base_price_pence' => $basePricePence,
                    'variants' => $variants,
                    'variant_min_pence' => count($variantPrices) > 0 ? min($variantPrices) : null,
                    'variant_max_pence' => count($variantPrices) > 0 ? max($variantPrices) : null,
                    'modifier_groups' => $modifierGroups,
                ];
            })->values()->all();

        return Inertia::render('Business::Pricing/Simulator', [
            'branches' => $branches,
            'categories' => $categories,
            'products' => $products,
            'contractVersion' => PricingContractEngine::CONTRACT_VERSION,
        ]);
    }

    public function calculate(Request $request): JsonResponse
    {
        $result = $this->engine->calculate($request->all());

        return response()->json($result);
    }
}
