<?php

namespace Modules\Business\Services;

use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantModifierGroup;
use Modules\Business\Models\RestaurantModifierOption;
use Modules\Business\Models\RestaurantModifierOptionExclusion;
use Modules\Business\Models\RestaurantModifierOptionOverride;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;

class ModifierSelectionValidator
{
    /**
     * Authoritative server-side modifier selection validator & price preview calculator.
     *
     * @param  array<int, array{option_id: string, quantity: int}>  $selections
     * @return array{
     *     valid: bool,
     *     errors: array<int, string>,
     *     resolved_selections: array<int, array<string, mixed>>,
     *     base_price_pence: int,
     *     additional_pence: int,
     *     total_pence: int
     * }
     */
    public function validate(
        Business $business,
        RestaurantProduct $product,
        ?RestaurantProductVariant $variant,
        array $selections
    ): array {
        $errors = [];

        if ($product->business_id !== $business->id) {
            return [
                'valid' => false,
                'errors' => ['Product does not belong to this business.'],
                'resolved_selections' => [],
                'base_price_pence' => 0,
                'additional_pence' => 0,
                'total_pence' => 0,
            ];
        }

        if ($variant && $variant->product_id !== $product->id) {
            return [
                'valid' => false,
                'errors' => ['Selected variant does not belong to this product.'],
                'resolved_selections' => [],
                'base_price_pence' => 0,
                'additional_pence' => 0,
                'total_pence' => 0,
            ];
        }

        $basePricePence = $variant
            ? (int) $variant->price_pence
            : (int) ($product->base_price_pence ?? 0);

        $assignedGroups = $product->modifierGroups()
            ->where('restaurant_modifier_groups.business_id', $business->id)
            ->where('restaurant_modifier_groups.status', RestaurantModifierGroup::STATUS_ACTIVE)
            ->with(['options' => function ($q): void {
                $q->where('status', RestaurantModifierOption::STATUS_ACTIVE);
            }])
            ->get();

        $overrides = RestaurantModifierOptionOverride::query()
            ->where('business_id', $business->id)
            ->where('product_id', $product->id)
            ->where(function ($q) use ($variant): void {
                $q->whereNull('variant_id');
                if ($variant) {
                    $q->orWhere('variant_id', $variant->id);
                }
            })
            ->get();

        // Canonicalise incoming selections by option_id (reject negative/zero/duplicate)
        $requestedQuantities = [];
        foreach ($selections as $item) {
            $optId = (string) ($item['option_id'] ?? '');
            $qty = (int) ($item['quantity'] ?? 0);
            if ($optId === '' || $qty <= 0) {
                continue;
            }
            if (isset($requestedQuantities[$optId])) {
                $errors[] = 'Duplicate modifier option selection detected.';
                continue;
            }
            $requestedQuantities[$optId] = $qty;
        }

        // Build lookup of effective options per group
        $effectiveOptionsById = [];
        $groupTotals = [];

        foreach ($assignedGroups as $group) {
            $groupTotals[$group->id] = 0;

            foreach ($group->options as $option) {
                $variantOverride = $variant
                    ? $overrides->first(fn ($o) => $o->modifier_option_id === $option->id && $o->variant_id === $variant->id)
                    : null;
                $productOverride = $overrides->first(fn ($o) => $o->modifier_option_id === $option->id && $o->variant_id === null);

                $effectivePrice = $variantOverride?->price_pence_override
                    ?? $productOverride?->price_pence_override
                    ?? (int) $option->price_pence;

                $effectiveAvailable = $variantOverride?->is_available_override
                    ?? $productOverride?->is_available_override
                    ?? (bool) $option->is_available;

                $effectiveOptionsById[$option->id] = [
                    'option' => $option,
                    'group' => $group,
                    'price_pence' => (int) $effectivePrice,
                    'is_available' => (bool) $effectiveAvailable,
                    'override_source' => $variantOverride
                        ? 'variant'
                        : ($productOverride ? 'product' : 'base'),
                ];
            }
        }

        $resolvedSelections = [];
        $additionalPence = 0;
        $selectedOptionIds = [];

        foreach ($requestedQuantities as $optId => $qty) {
            if (! isset($effectiveOptionsById[$optId])) {
                $errors[] = "Modifier option {$optId} is not available for this product.";
                continue;
            }

            $eff = $effectiveOptionsById[$optId];
            /** @var RestaurantModifierOption $option */
            $option = $eff['option'];
            /** @var RestaurantModifierGroup $group */
            $group = $eff['group'];

            if (! $eff['is_available']) {
                $errors[] = "{$option->name} is currently unavailable.";
                continue;
            }

            if (! $group->is_repeatable && $qty > 1) {
                $errors[] = "{$option->name} cannot be repeated in {$group->name}.";
            }

            if ($qty > (int) $option->max_quantity) {
                $errors[] = "{$option->name} exceeds its maximum quantity of {$option->max_quantity}.";
            }

            $groupTotals[$group->id] += $group->is_repeatable ? $qty : 1;
            $lineAmount = $eff['price_pence'] * $qty;
            $additionalPence += $lineAmount;
            $selectedOptionIds[] = $option->id;

            $resolvedSelections[] = [
                'option_id' => $option->id,
                'group_id' => $group->id,
                'name' => $option->customer_name ?? $option->name,
                'kitchen_label' => $option->kitchen_label ?? $option->name,
                'quantity' => $qty,
                'unit_price_pence' => $eff['price_pence'],
                'line_total_pence' => $lineAmount,
                'override_source' => $eff['override_source'],
            ];
        }

        // Validate group min/max constraints
        foreach ($assignedGroups as $group) {
            $count = $groupTotals[$group->id] ?? 0;
            $min = (int) $group->min_selections;
            $max = (int) $group->max_selections;

            if ($min > 0 && $count < $min) {
                $errors[] = "{$group->name} requires at least {$min} selection(s).";
            }

            if ($max > 0 && $count > $max) {
                $errors[] = "{$group->name} allows at most {$max} selection(s).";
            }
        }

        // Validate mutual exclusions
        if (count($selectedOptionIds) > 1) {
            $exclusions = RestaurantModifierOptionExclusion::query()
                ->where('business_id', $business->id)
                ->whereIn('option_a_id', $selectedOptionIds)
                ->whereIn('option_b_id', $selectedOptionIds)
                ->get();

            foreach ($exclusions as $ex) {
                $nameA = $effectiveOptionsById[$ex->option_a_id]['option']->name ?? $ex->option_a_id;
                $nameB = $effectiveOptionsById[$ex->option_b_id]['option']->name ?? $ex->option_b_id;
                $errors[] = "{$nameA} cannot be selected together with {$nameB}.";
            }
        }

        return [
            'valid' => count($errors) === 0,
            'errors' => array_values(array_unique($errors)),
            'resolved_selections' => $resolvedSelections,
            'base_price_pence' => $basePricePence,
            'additional_pence' => $additionalPence,
            'total_pence' => $basePricePence + $additionalPence,
        ];
    }
}
