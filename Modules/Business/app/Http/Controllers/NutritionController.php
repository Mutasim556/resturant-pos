<?php

namespace Modules\Business\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantBusinessNutritionApplicability;
use Modules\Business\Models\RestaurantFoodClassificationAssessment;
use Modules\Business\Models\RestaurantFoodLabelTemplate;
use Modules\Business\Models\RestaurantFoodLabelVersion;
use Modules\Business\Models\RestaurantNutritionEvidence;
use Modules\Business\Models\RestaurantNutritionProfile;
use Modules\Business\Services\FoodLabellingService;
use Modules\Business\Services\NutritionCalculationService;

class NutritionController extends Controller
{
    public function __construct(
        private readonly NutritionCalculationService $calcService,
        private readonly FoodLabellingService $labelService,
    ) {}

    public function index(): Response
    {
        $business = Business::query()->firstOrFail();

        $applicability = RestaurantBusinessNutritionApplicability::query()
            ->firstOrCreate(
                ['business_id' => (string) $business->id],
                ['operating_jurisdiction' => 'England', 'mandatory_calorie_labelling' => 'unknown']
            );

        $profiles = RestaurantNutritionProfile::query()
            ->where('business_id', $business->id)
            ->whereNull('archived_at')
            ->with('evidence')
            ->orderByDesc('id')
            ->get();

        $classifications = RestaurantFoodClassificationAssessment::query()
            ->where('business_id', $business->id)
            ->orderByDesc('id')
            ->get();

        $templates = RestaurantFoodLabelTemplate::query()
            ->where('business_id', $business->id)
            ->orderBy('id')
            ->get();

        $labels = RestaurantFoodLabelVersion::query()
            ->where('business_id', $business->id)
            ->with(['classification', 'nutritionProfile', 'template'])
            ->orderByDesc('id')
            ->get();

        $metrics = [
            'total_profiles' => $profiles->count(),
            'reviewed_profiles' => $profiles->whereIn('status', ['reviewed', 'approved_for_presentation'])->count(),
            'incomplete_profiles' => $profiles->where('is_complete', false)->count(),
            'reassessment_required' => $profiles->where('status', 'reassessment_required')->count(),
            'ppds_classifications' => $classifications->where('classification', 'ppds')->count(),
            'approved_labels' => $labels->where('status', 'approved')->count(),
        ];

        return Inertia::render('Business::FoodSafety/Nutrition/Index', [
            'applicability' => $applicability,
            'profiles' => $profiles,
            'classifications' => $classifications,
            'templates' => $templates,
            'labels' => $labels,
            'metrics' => $metrics,
        ]);
    }

    public function saveApplicability(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'operating_jurisdiction' => ['required', 'string', 'max:80'],
            'headcount_basis' => ['nullable', 'integer', 'min:0'],
            'franchise_arrangements' => ['nullable', 'string'],
            'mandatory_calorie_labelling' => ['required', 'in:unknown,applicable,not_applicable,voluntary'],
            'voluntary_display_preference' => ['boolean'],
            'exemption_reasons' => ['nullable', 'string'],
            'evidence_references' => ['nullable', 'string'],
        ]);

        $business = Business::query()->firstOrFail();

        RestaurantBusinessNutritionApplicability::query()->updateOrCreate(
            ['business_id' => (string) $business->id],
            array_merge($validated, [
                'review_status' => 'reviewed',
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now('UTC'),
            ])
        );

        return redirect()->route('restaurant.food-safety.nutrition.index')
            ->with('success', 'UK regulatory applicability assessment saved.');
    }

    public function storeProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', 'in:ingredient,product,variant,modifier_option,preparation,combo'],
            'target_name' => ['required', 'string', 'max:180'],
            'measurement_basis' => ['required', 'string', 'max:40'],
            'portion_quantity' => ['nullable', 'numeric', 'min:0'],
            'portion_unit' => ['nullable', 'string', 'max:30'],
            'serving_range_label' => ['nullable', 'string', 'max:80'],
            'energy_kcal' => ['nullable', 'numeric', 'min:0'],
            'energy_kj' => ['nullable', 'numeric', 'min:0'],
            'fat_g' => ['nullable', 'numeric', 'min:0'],
            'saturates_g' => ['nullable', 'numeric', 'min:0'],
            'carbohydrates_g' => ['nullable', 'numeric', 'min:0'],
            'sugars_g' => ['nullable', 'numeric', 'min:0'],
            'protein_g' => ['nullable', 'numeric', 'min:0'],
            'salt_g' => ['nullable', 'numeric', 'min:0'],
            'source_type' => ['nullable', 'string', 'max:50'],
            'source_reference' => ['nullable', 'string', 'max:255'],
        ]);

        $business = Business::query()->firstOrFail();
        $isComplete = $validated['energy_kcal'] !== null;

        $profile = RestaurantNutritionProfile::query()->create([
            'profile_uid' => (string) Str::ulid(),
            'business_id' => (string) $business->id,
            'target_type' => $validated['target_type'],
            'target_name' => $validated['target_name'],
            'measurement_basis' => $validated['measurement_basis'],
            'portion_quantity' => $validated['portion_quantity'] ?? null,
            'portion_unit' => $validated['portion_unit'] ?? null,
            'serving_range_label' => $validated['serving_range_label'] ?? null,
            'energy_kcal' => $validated['energy_kcal'] ?? null,
            'energy_kj' => $validated['energy_kj'] ?? null,
            'fat_g' => $validated['fat_g'] ?? null,
            'saturates_g' => $validated['saturates_g'] ?? null,
            'carbohydrates_g' => $validated['carbohydrates_g'] ?? null,
            'sugars_g' => $validated['sugars_g'] ?? null,
            'protein_g' => $validated['protein_g'] ?? null,
            'salt_g' => $validated['salt_g'] ?? null,
            'is_complete' => $isComplete,
            'missing_inputs' => $isComplete ? [] : ['Energy (kcal) is not yet evidenced.'],
            'status' => $isComplete ? 'draft' : 'calculation_incomplete',
            'version_number' => 1,
        ]);

        if (! empty($validated['source_reference'])) {
            RestaurantNutritionEvidence::query()->create([
                'profile_id' => $profile->id,
                'business_id' => (string) $business->id,
                'source_type' => $validated['source_type'] ?? 'supplier_specification',
                'source_reference' => $validated['source_reference'],
                'measurement_basis' => $validated['measurement_basis'],
                'verification_status' => 'unverified',
            ]);
        }

        return redirect()->route('restaurant.food-safety.nutrition.index')
            ->with('success', 'Nutrition profile draft saved.');
    }

    public function storeClassification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_name' => ['required', 'string', 'max:180'],
            'is_packaged' => ['boolean'],
            'packaged_before_selection' => ['boolean'],
            'packaging_location' => ['nullable', 'string', 'max:180'],
            'selling_location' => ['nullable', 'string', 'max:180'],
            'supporting_explanation' => ['nullable', 'string'],
        ]);

        $business = Business::query()->firstOrFail();
        $classification = $this->calcService->determineClassification($validated);

        RestaurantFoodClassificationAssessment::query()->create([
            'assessment_uid' => (string) Str::ulid(),
            'business_id' => (string) $business->id,
            'target_name' => $validated['target_name'],
            'classification' => $classification,
            'is_packaged' => (bool) ($validated['is_packaged'] ?? false),
            'packaged_before_selection' => (bool) ($validated['packaged_before_selection'] ?? false),
            'packaging_location' => $validated['packaging_location'] ?? null,
            'selling_location' => $validated['selling_location'] ?? null,
            'supporting_explanation' => $validated['supporting_explanation'] ?? null,
            'status' => 'reviewed',
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now('UTC'),
        ]);

        return redirect()->route('restaurant.food-safety.nutrition.index')
            ->with('success', "Food classification recorded as '{$classification}'.");
    }

    public function storeLabel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'food_name' => ['required', 'string', 'max:180'],
            'ingredients_text' => ['nullable', 'string'],
            'allergens' => ['nullable', 'array'],
        ]);

        $business = Business::query()->firstOrFail();
        $html = $this->labelService->emphasiseAllergens(
            (string) ($validated['ingredients_text'] ?? ''),
            $validated['allergens'] ?? []
        );

        $blockers = [];
        if (trim((string) ($validated['ingredients_text'] ?? '')) === '') {
            $blockers[] = 'Complete ingredients declaration is required.';
        }

        RestaurantFoodLabelVersion::query()->create([
            'label_uid' => (string) Str::ulid(),
            'business_id' => (string) $business->id,
            'food_name' => $validated['food_name'],
            'ingredients_declaration_html' => $html,
            'is_draft_not_for_sale' => true,
            'blocking_reasons' => $blockers,
            'status' => count($blockers) > 0 ? 'blocked' : 'draft',
            'version_number' => 1,
        ]);

        return redirect()->route('restaurant.food-safety.nutrition.index')
            ->with('success', 'Draft PPDS label created (marked NOT FOR SALE until approved).');
    }

    public function approveLabel(Request $request, RestaurantFoodLabelVersion $label): RedirectResponse
    {
        $this->labelService->approveLabel($label, $request->user());

        return redirect()->route('restaurant.food-safety.nutrition.index')
            ->with('success', 'Food label approved.');
    }
}
