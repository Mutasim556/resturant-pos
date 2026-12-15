<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantAllergenReviewRequest;
use Modules\Business\Models\RestaurantFoodSafetyAlert;
use Modules\Business\Models\RestaurantRecipe;
use Modules\Business\Services\AllergenApprovalService;
use Modules\Business\Services\AllergenPropagationService;

class AllergenApprovalController extends Controller
{
    public function index(Request $request, AllergenPropagationService $propagation): Response
    {
        $business = Business::query()->first();

        $reviews = $business
            ? RestaurantAllergenReviewRequest::query()
                ->with(['recipe', 'recipeVersion'])
                ->where('business_id', $business->id)
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $recipes = $business
            ? RestaurantRecipe::query()
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantRecipe::STATUS_ARCHIVED)
                ->orderBy('name')
                ->get(['id', 'name', 'target_type'])
            : collect();

        $alerts = $business
            ? RestaurantFoodSafetyAlert::query()
                ->with(['recipe'])
                ->where('business_id', $business->id)
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $mappedReviews = $reviews->map(function (RestaurantAllergenReviewRequest $r) use ($business, $propagation): array {
            $propagated = ($business && $r->recipeVersion)
                ? $propagation->propagateForRecipeVersion($business, $r->recipeVersion)
                : [];

            return [
                'id' => $r->id,
                'recipe_id' => $r->recipe_id,
                'recipe_name' => $r->recipe?->name ?? '',
                'version_number' => $r->recipeVersion?->version_number ?? 1,
                'status' => $r->status,
                'blocking_reasons' => $r->blocking_reasons ?? [],
                'decision_notes' => $r->decision_notes,
                'reviewed_at' => $r->reviewed_at?->toIso8601String(),
                'version' => $r->version,
                'propagated_allergens' => $propagated,
            ];
        })->values();

        return Inertia::render('Business::FoodSafety/Approvals/Index', [
            'reviews' => $mappedReviews,
            'recipes' => $recipes,
            'alerts' => $alerts->map(fn ($a): array => [
                'id' => $a->id,
                'recipe_name' => $a->recipe?->name ?? 'General',
                'trigger_reason' => $a->trigger_reason,
                'severity' => $a->severity,
                'is_acknowledged' => $a->is_acknowledged,
                'created_at' => $a->created_at?->toIso8601String(),
            ])->values(),
            'metrics' => [
                'pending_review' => $mappedReviews->where('status', 'pending_review')->count(),
                'approved' => $mappedReviews->where('status', 'approved')->count(),
                'blocked' => $mappedReviews->filter(fn ($r) => count($r['blocking_reasons']) > 0)->count(),
                'alerts_count' => $alerts->where('is_acknowledged', false)->count(),
            ],
        ]);
    }

    public function submit(Request $request, AllergenApprovalService $service): RedirectResponse
    {
        $business = Business::query()->firstOrFail();
        $data = $request->validate(['recipe_id' => ['required', 'string']]);
        $recipe = RestaurantRecipe::query()->findOrFail($data['recipe_id']);

        $service->submitForReview($business, $request->user(), $recipe);

        return back()->with('success', 'Submitted for manager allergen review.');
    }

    public function decide(Request $request, string $review, AllergenApprovalService $service): RedirectResponse
    {
        $model = RestaurantAllergenReviewRequest::query()->findOrFail($review);
        $data = $request->validate([
            'decision' => ['required', 'in:approved,changes_requested,rejected,withdrawn'],
            'decision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->decide($model, $request->user(), $data['decision'], $data['decision_notes'] ?? null);

        return back()->with('success', 'Review decision recorded.');
    }

    public function acknowledgeAlert(Request $request, string $alert, AllergenApprovalService $service): RedirectResponse
    {
        $model = RestaurantFoodSafetyAlert::query()->findOrFail($alert);
        $service->acknowledgeAlert($model, $request->user());

        return back()->with('success', 'Alert acknowledged.');
    }
}
