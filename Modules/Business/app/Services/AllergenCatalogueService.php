<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantAllergenDeclaration;
use Modules\Business\Models\RestaurantAllergenGroup;
use Modules\Business\Models\RestaurantIngredientAllergenAssessment;

class AllergenCatalogueService
{
    public const REGULATED_GROUPS = [
        ['code' => 'celery', 'name' => 'Celery', 'subtypes' => null, 'sort_order' => 1],
        ['code' => 'gluten', 'name' => 'Cereals containing gluten', 'subtypes' => ['Wheat', 'Rye', 'Barley', 'Oats'], 'sort_order' => 2],
        ['code' => 'crustaceans', 'name' => 'Crustaceans', 'subtypes' => null, 'sort_order' => 3],
        ['code' => 'eggs', 'name' => 'Eggs', 'subtypes' => null, 'sort_order' => 4],
        ['code' => 'fish', 'name' => 'Fish', 'subtypes' => null, 'sort_order' => 5],
        ['code' => 'lupin', 'name' => 'Lupin', 'subtypes' => null, 'sort_order' => 6],
        ['code' => 'milk', 'name' => 'Milk', 'subtypes' => null, 'sort_order' => 7],
        ['code' => 'molluscs', 'name' => 'Molluscs', 'subtypes' => null, 'sort_order' => 8],
        ['code' => 'mustard', 'name' => 'Mustard', 'subtypes' => null, 'sort_order' => 9],
        ['code' => 'peanuts', 'name' => 'Peanuts', 'subtypes' => null, 'sort_order' => 10],
        ['code' => 'sesame', 'name' => 'Sesame', 'subtypes' => null, 'sort_order' => 11],
        ['code' => 'soybeans', 'name' => 'Soybeans', 'subtypes' => null, 'sort_order' => 12],
        ['code' => 'sulphites', 'name' => 'Sulphur dioxide and sulphites', 'subtypes' => ['> 10 mg/kg or 10 mg/L total SO2'], 'sort_order' => 13],
        ['code' => 'tree_nuts', 'name' => 'Tree nuts', 'subtypes' => ['Almonds', 'Hazelnuts', 'Walnuts', 'Cashews', 'Pecans', 'Brazil nuts', 'Pistachios', 'Macadamia / Queensland nuts'], 'sort_order' => 14],
    ];

    public function ensureSeeded(): void
    {
        foreach (self::REGULATED_GROUPS as $group) {
            RestaurantAllergenGroup::query()->firstOrCreate(
                ['code' => $group['code']],
                [
                    'name' => $group['name'],
                    'subtypes' => $group['subtypes'],
                    'sort_order' => $group['sort_order'],
                    'is_protected' => true,
                ]
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createAssessment(Business $business, User $actor, array $data): RestaurantIngredientAllergenAssessment
    {
        $this->ensureSeeded();

        return DB::transaction(function () use ($business, $actor, $data): RestaurantIngredientAllergenAssessment {
            $assessment = RestaurantIngredientAllergenAssessment::query()->create([
                'business_id' => $business->id,
                'ingredient_id' => $data['ingredient_id'],
                'specification_id' => ! empty($data['specification_id']) ? $data['specification_id'] : null,
                'status' => $data['status'] ?? RestaurantIngredientAllergenAssessment::STATUS_DRAFT,
                'version' => 1,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $groups = RestaurantAllergenGroup::query()->orderBy('sort_order')->get();
            $incoming = collect($data['declarations'] ?? [])->keyBy('allergen_group_id');

            foreach ($groups as $group) {
                $row = $incoming->get($group->id, []);
                RestaurantAllergenDeclaration::query()->create([
                    'business_id' => $business->id,
                    'assessment_id' => $assessment->id,
                    'allergen_group_id' => $group->id,
                    'presence' => $row['presence'] ?? 'unknown',
                    'cross_contact' => $row['cross_contact'] ?? 'unknown',
                    'evidence_status' => $row['evidence_status'] ?? 'not_assessed',
                    'subtypes_declared' => $row['subtypes_declared'] ?? null,
                    'source_wording' => $row['source_wording'] ?? null,
                    'page_reference' => $row['page_reference'] ?? null,
                    'sulphite_mg_per_kg' => isset($row['sulphite_mg_per_kg']) && $row['sulphite_mg_per_kg'] !== '' ? (float) $row['sulphite_mg_per_kg'] : null,
                ]);
            }

            return $assessment->fresh(['ingredient', 'specification', 'declarations.allergenGroup']);
        });
    }
}
