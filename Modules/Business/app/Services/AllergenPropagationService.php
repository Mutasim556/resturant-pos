<?php

namespace Modules\Business\Services;

use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantAllergenGroup;
use Modules\Business\Models\RestaurantIngredientAllergenAssessment;
use Modules\Business\Models\RestaurantRecipeVersion;

class AllergenPropagationService
{
    public function __construct(
        protected AllergenCatalogueService $catalogueService
    ) {}

    /**
     * Propagate all 14 regulated UK allergen groups for a recipe version.
     * Conservative rules:
     * - Any 'contains' remains 'contains'
     * - Any 'identified_risk' cross-contact remains 'identified_risk'
     * - Missing/unassessed ingredients resolve to 'unknown' (never 'verified_absence')
     *
     * @return array<int, array<string, mixed>>
     */
    public function propagateForRecipeVersion(Business $business, RestaurantRecipeVersion $version): array
    {
        $this->catalogueService->ensureSeeded();
        $groups = RestaurantAllergenGroup::query()->orderBy('sort_order')->get();
        $version->loadMissing(['ingredients.ingredient']);

        $ingredientIds = $version->ingredients->pluck('ingredient_id')->unique()->all();

        $assessments = RestaurantIngredientAllergenAssessment::query()
            ->with(['declarations'])
            ->where('business_id', $business->id)
            ->whereIn('ingredient_id', $ingredientIds)
            ->where('status', '!=', RestaurantIngredientAllergenAssessment::STATUS_WITHDRAWN)
            ->orderByDesc('version')
            ->get()
            ->groupBy('ingredient_id');

        $results = [];

        foreach ($groups as $group) {
            $presence = 'verified_absence';
            $crossContact = 'no_risk_identified';
            $sources = [];

            if (count($ingredientIds) === 0) {
                $presence = 'unknown';
                $crossContact = 'unknown';
            }

            foreach ($version->ingredients as $ri) {
                $ingAssessments = $assessments->get($ri->ingredient_id);
                if (! $ingAssessments || $ingAssessments->isEmpty()) {
                    if ($presence !== 'contains') {
                        $presence = 'unknown';
                    }
                    if ($crossContact !== 'identified_risk') {
                        $crossContact = 'unknown';
                    }
                    continue;
                }

                $latest = $ingAssessments->first();
                $decl = $latest->declarations->firstWhere('allergen_group_id', $group->id);

                $ingPresence = $decl?->presence ?? 'unknown';
                $ingCross = $decl?->cross_contact ?? 'unknown';

                if ($ingPresence === 'contains') {
                    $presence = 'contains';
                    $sources[] = $ri->ingredient?->name ?? $ri->ingredient_id;
                } elseif ($ingPresence === 'unknown' && $presence !== 'contains') {
                    $presence = 'unknown';
                } elseif ($ingPresence === 'absence_claimed' && $presence === 'verified_absence') {
                    $presence = 'absence_claimed';
                }

                if ($ingCross === 'identified_risk') {
                    $crossContact = 'identified_risk';
                } elseif ($ingCross === 'unknown' && $crossContact !== 'identified_risk') {
                    $crossContact = 'unknown';
                }
            }

            $results[] = [
                'allergen_group_id' => $group->id,
                'code' => $group->code,
                'name' => $group->name,
                'presence' => $presence,
                'cross_contact' => $crossContact,
                'sources' => array_values(array_unique($sources)),
            ];
        }

        return $results;
    }
}
