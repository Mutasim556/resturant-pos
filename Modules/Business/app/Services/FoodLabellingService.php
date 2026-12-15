<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\RestaurantFoodLabelVersion;

class FoodLabellingService
{
    /**
     * Emphasise every occurrence of regulated allergenic ingredients in the declaration.
     *
     * @param  array<int, string>  $allergens
     */
    public function emphasiseAllergens(string $ingredientsText, array $allergens): string
    {
        $escaped = e($ingredientsText);

        foreach ($allergens as $allergen) {
            $term = trim($allergen);
            if ($term === '') {
                continue;
            }
            $pattern = '/\b(' . preg_quote(e($term), '/') . ')\b/i';
            $escaped = preg_replace($pattern, '<strong>$1</strong>', $escaped) ?? $escaped;
        }

        return $escaped;
    }

    public function approveLabel(RestaurantFoodLabelVersion $label, ?User $actor = null): RestaurantFoodLabelVersion
    {
        $blockers = $label->blocking_reasons ?? [];

        if (trim((string) $label->ingredients_declaration_html) === '') {
            $blockers[] = 'Complete ingredients declaration is required before label approval.';
        }

        if ($label->overflow_detected) {
            $blockers[] = 'Label text overflows the selected template dimensions.';
        }

        if (count($blockers) > 0) {
            $label->update([
                'status' => 'blocked',
                'blocking_reasons' => array_values(array_unique($blockers)),
            ]);

            throw ValidationException::withMessages([
                'label' => implode(' ', array_values(array_unique($blockers))),
            ]);
        }

        $label->update([
            'status' => 'approved',
            'is_draft_not_for_sale' => false,
            'approved_by' => $actor?->id,
            'approved_at' => now('UTC'),
        ]);

        return $label->fresh();
    }
}
