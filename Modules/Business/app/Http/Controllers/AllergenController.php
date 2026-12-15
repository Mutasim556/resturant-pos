<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantAllergenGroup;
use Modules\Business\Models\RestaurantIngredient;
use Modules\Business\Models\RestaurantIngredientAllergenAssessment;
use Modules\Business\Services\AllergenCatalogueService;

class AllergenController extends Controller
{
    public function index(Request $request, AllergenCatalogueService $service): Response
    {
        $service->ensureSeeded();
        $business = Business::query()->first();

        $groups = RestaurantAllergenGroup::query()->orderBy('sort_order')->get();

        $ingredients = $business
            ? RestaurantIngredient::query()
                ->with(['specifications'])
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantIngredient::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
            : collect();

        $assessments = $business
            ? RestaurantIngredientAllergenAssessment::query()
                ->with(['ingredient', 'specification', 'declarations.allergenGroup'])
                ->where('business_id', $business->id)
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $mappedAssessments = $assessments->map(fn ($a): array => [
            'id' => $a->id,
            'ingredient_id' => $a->ingredient_id,
            'ingredient_name' => $a->ingredient?->name ?? '',
            'ingredient_code' => $a->ingredient?->code ?? '',
            'specification_id' => $a->specification_id,
            'supplier_name' => $a->specification?->supplier_name ?? null,
            'status' => $a->status,
            'version' => $a->version,
            'notes' => $a->notes,
            'declarations' => $a->declarations->map(fn ($d): array => [
                'id' => $d->id,
                'allergen_group_id' => $d->allergen_group_id,
                'group_code' => $d->allergenGroup?->code ?? '',
                'group_name' => $d->allergenGroup?->name ?? '',
                'presence' => $d->presence,
                'cross_contact' => $d->cross_contact,
                'evidence_status' => $d->evidence_status,
                'source_wording' => $d->source_wording,
                'page_reference' => $d->page_reference,
                'sulphite_mg_per_kg' => $d->sulphite_mg_per_kg,
            ])->values()->all(),
        ])->values();

        $allDeclarations = $mappedAssessments->flatMap(fn ($a) => $a['declarations']);

        return Inertia::render('Business::FoodSafety/Allergens/Index', [
            'groups' => $groups,
            'ingredients' => $ingredients,
            'assessments' => $mappedAssessments,
            'metrics' => [
                'regulated_groups' => $groups->count(),
                'assessed_ingredients' => $mappedAssessments->pluck('ingredient_id')->unique()->count(),
                'unknown_declarations' => $allDeclarations->where('presence', 'unknown')->count(),
                'cross_contact_risks' => $allDeclarations->where('cross_contact', 'identified_risk')->count(),
            ],
        ]);
    }

    public function storeAssessment(Request $request, AllergenCatalogueService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate([
            'ingredient_id' => ['required', 'string'],
            'specification_id' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,pending_review'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'declarations' => ['nullable', 'array'],
        ]);

        $service->createAssessment($business, $request->user(), $data);

        return back()->with('success', 'Ingredient allergen assessment saved.');
    }
}
