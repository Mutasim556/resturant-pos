<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantAllergenReviewRequest;
use Modules\Business\Models\RestaurantFoodSafetyAlert;
use Modules\Business\Models\RestaurantRecipe;

class AllergenApprovalService
{
    public function __construct(
        protected AllergenPropagationService $propagation
    ) {}

    public function submitForReview(Business $business, User $actor, RestaurantRecipe $recipe): RestaurantAllergenReviewRequest
    {
        $version = $recipe->currentVersion;
        if (! $version) {
            throw ValidationException::withMessages(['recipe_id' => 'Recipe has no version to submit for review.']);
        }

        $propagated = $this->propagation->propagateForRecipeVersion($business, $version);
        $blocking = $this->computeBlockingReasons($version->ingredients->count(), $propagated);

        return RestaurantAllergenReviewRequest::query()->create([
            'business_id' => $business->id,
            'recipe_id' => $recipe->id,
            'recipe_version_id' => $version->id,
            'status' => RestaurantAllergenReviewRequest::STATUS_PENDING_REVIEW,
            'submitted_by' => $actor->id,
            'blocking_reasons' => $blocking,
            'version' => 1,
        ]);
    }

    public function decide(
        RestaurantAllergenReviewRequest $review,
        User $reviewer,
        string $decision,
        ?string $notes = null
    ): RestaurantAllergenReviewRequest {
        return DB::transaction(function () use ($review, $reviewer, $decision, $notes): RestaurantAllergenReviewRequest {
            $locked = RestaurantAllergenReviewRequest::query()->where('id', $review->id)->lockForUpdate()->firstOrFail();

            if ($decision === RestaurantAllergenReviewRequest::STATUS_APPROVED) {
                $version = $locked->recipeVersion;
                $propagated = $version
                    ? $this->propagation->propagateForRecipeVersion($locked->recipe->business, $version)
                    : [];
                $blocking = $this->computeBlockingReasons($version ? $version->ingredients->count() : 0, $propagated);

                if (count($blocking) > 0) {
                    throw ValidationException::withMessages([
                        'approval' => 'Cannot approve allergen information while unknown or incomplete dependencies exist: ' . implode(' ', $blocking),
                    ]);
                }
            }

            $locked->update([
                'status' => $decision,
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now('UTC'),
                'decision_notes' => $notes,
                'version' => $locked->version + 1,
            ]);

            return $locked->fresh(['recipe', 'recipeVersion']);
        });
    }

    public function acknowledgeAlert(RestaurantFoodSafetyAlert $alert, User $actor): RestaurantFoodSafetyAlert
    {
        $alert->update([
            'is_acknowledged' => true,
            'acknowledged_by' => $actor->id,
            'acknowledged_at' => now('UTC'),
        ]);

        return $alert->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $propagated
     * @return array<int, string>
     */
    protected function computeBlockingReasons(int $ingredientCount, array $propagated): array
    {
        $reasons = [];
        if ($ingredientCount === 0) {
            $reasons[] = 'Recipe has no configured ingredients.';
        }

        $unknownGroups = collect($propagated)->where('presence', 'unknown')->pluck('name')->all();
        if (count($unknownGroups) > 0) {
            $reasons[] = 'Unresolved (Unknown) allergen declarations: ' . implode(', ', array_slice($unknownGroups, 0, 5)) . (count($unknownGroups) > 5 ? '...' : '') . '.';
        }

        return $reasons;
    }
}
