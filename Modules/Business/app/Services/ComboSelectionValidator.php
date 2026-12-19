<?php

namespace Modules\Business\Services;

use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCombo;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;

class ComboSelectionValidator
{
    public function __construct(
        protected ModifierSelectionValidator $modifierValidator
    ) {}

    /**
     * Authoritative server-side combo & meal-upgrade validator.
     *
     * @param  array<int, array{option_id: string, quantity: int, modifiers?: array<int, array{option_id: string, quantity: int}>}>  $selections
     * @return array{
     *     valid: bool,
     *     errors: array<int, string>,
     *     base_price_pence: int,
     *     combo_price_pence: int,
     *     substitution_pence: int,
     *     modifier_pence: int,
     *     total_pence: int,
     *     resolved_components: array<int, array<string, mixed>>
     * }
     */
    public function validate(
        Business $business,
        RestaurantCombo $combo,
        ?RestaurantProduct $parentProduct = null,
        ?RestaurantProductVariant $parentVariant = null,
        array $selections = []
    ): array {
        $errors = [];

        if ($combo->business_id !== $business->id || $combo->status !== RestaurantCombo::STATUS_ACTIVE) {
            return [
                'valid' => false,
                'errors' => ['Combo is not active or does not belong to this business.'],
                'base_price_pence' => 0,
                'combo_price_pence' => 0,
                'substitution_pence' => 0,
                'modifier_pence' => 0,
                'total_pence' => 0,
                'resolved_components' => [],
            ];
        }

        $basePricePence = 0;
        $comboPricePence = (int) $combo->price_pence;

        if ($combo->combo_type === RestaurantCombo::TYPE_MEAL_UPGRADE) {
            if (! $parentProduct || $parentProduct->business_id !== $business->id) {
                $errors[] = 'Meal upgrade requires a valid parent product.';
            } else {
                $isAssigned = $combo->assignments()
                    ->where('product_id', $parentProduct->id)
                    ->where(function ($q) use ($parentVariant): void {
                        $q->whereNull('variant_id');
                        if ($parentVariant) {
                            $q->orWhere('variant_id', $parentVariant->id);
                        }
                    })
                    ->exists();

                if (! $isAssigned) {
                    $errors[] = 'This meal upgrade is not assigned to the selected product.';
                }

                $basePricePence = $parentVariant
                    ? (int) $parentVariant->price_pence
                    : (int) ($parentProduct->base_price_pence ?? 0);
            }
        }

        $combo->loadMissing(['componentGroups.options.product', 'componentGroups.options.variant']);

        $optionsById = [];
        $groupTotals = [];

        foreach ($combo->componentGroups as $group) {
            $groupTotals[$group->id] = 0;
            foreach ($group->options as $opt) {
                $optionsById[$opt->id] = [
                    'option' => $opt,
                    'group' => $group,
                ];
            }
        }

        $substitutionPence = 0;
        $modifierPence = 0;
        $resolvedComponents = [];

        foreach ($selections as $item) {
            $optId = (string) ($item['option_id'] ?? '');
            $qty = (int) ($item['quantity'] ?? 0);
            if ($optId === '' || $qty <= 0) {
                continue;
            }

            if (! isset($optionsById[$optId])) {
                $errors[] = "Component option {$optId} does not belong to this combo.";
                continue;
            }

            $opt = $optionsById[$optId]['option'];
            $group = $optionsById[$optId]['group'];

            if (! $opt->is_available) {
                $errors[] = ($opt->product?->name ?? 'Component') . ' is currently unavailable.';
                continue;
            }

            if (! $group->is_repeatable && $qty > 1) {
                $errors[] = ($opt->product?->name ?? 'Component') . " cannot be repeated in {$group->name}.";
            }

            if ($qty > (int) $opt->max_quantity) {
                $errors[] = ($opt->product?->name ?? 'Component') . " exceeds its maximum quantity of {$opt->max_quantity}.";
            }

            $groupTotals[$group->id] += $group->is_repeatable ? $qty : 1;
            $subCharge = (int) $opt->substitution_price_pence * $qty;
            $substitutionPence += $subCharge;

            $compModifierPence = 0;
            $compModifiers = $item['modifiers'] ?? [];
            if (is_array($compModifiers) && count($compModifiers) > 0 && $opt->product) {
                $modResult = $this->modifierValidator->validate($business, $opt->product, $opt->variant, $compModifiers);
                if (! $modResult['valid']) {
                    $errors = array_merge($errors, $modResult['errors']);
                }
                $compModifierPence = $modResult['additional_pence'];
                $modifierPence += $compModifierPence;
            }

            $resolvedComponents[] = [
                'option_id' => $opt->id,
                'group_id' => $group->id,
                'product_id' => $opt->product_id,
                'product_name' => $opt->product?->name ?? '',
                'variant_id' => $opt->variant_id,
                'variant_name' => $opt->variant?->name ?? null,
                'quantity' => $qty,
                'substitution_pence' => $subCharge,
                'modifier_pence' => $compModifierPence,
            ];
        }

        foreach ($combo->componentGroups as $group) {
            $count = $groupTotals[$group->id] ?? 0;
            $min = (int) $group->min_quantity;
            $max = (int) $group->max_quantity;

            if ($min > 0 && $count < $min) {
                $errors[] = "{$group->name} requires at least {$min} selection(s).";
            }

            if ($max > 0 && $count > $max) {
                $errors[] = "{$group->name} allows at most {$max} selection(s).";
            }
        }

        $totalPence = $basePricePence + $comboPricePence + $substitutionPence + $modifierPence;

        return [
            'valid' => count($errors) === 0,
            'errors' => array_values(array_unique($errors)),
            'base_price_pence' => $basePricePence,
            'combo_price_pence' => $comboPricePence,
            'substitution_pence' => $substitutionPence,
            'modifier_pence' => $modifierPence,
            'total_pence' => $totalPence,
            'resolved_components' => $resolvedComponents,
        ];
    }
}
