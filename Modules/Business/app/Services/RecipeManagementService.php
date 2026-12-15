<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantIngredient;
use Modules\Business\Models\RestaurantRecipe;
use Modules\Business\Models\RestaurantRecipeVersion;
use Modules\Business\Models\RestaurantRecipeVersionIngredient;

class RecipeManagementService
{
    public function __construct(
        protected IngredientService $ingredientService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRecipe(Business $business, User $actor, array $data): RestaurantRecipe
    {
        return DB::transaction(function () use ($business, $actor, $data): RestaurantRecipe {
            $recipe = RestaurantRecipe::query()->create([
                'business_id' => $business->id,
                'target_type' => $data['target_type'] ?? 'product',
                'target_id' => $data['target_id'],
                'name' => trim((string) $data['name']),
                'status' => $data['status'] ?? RestaurantRecipe::STATUS_DRAFT,
            ]);

            $version = $this->createVersionRows($business, $recipe, $actor, 1, $data['ingredients'] ?? [], $data['notes'] ?? null);

            $recipe->update(['current_version_id' => $version->id]);

            return $recipe->fresh(['currentVersion.ingredients.ingredient', 'versions']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRevision(RestaurantRecipe $recipe, User $actor, array $data): RestaurantRecipe
    {
        return DB::transaction(function () use ($recipe, $actor, $data): RestaurantRecipe {
            $latestNum = (int) RestaurantRecipeVersion::query()
                ->where('recipe_id', $recipe->id)
                ->max('version_number');

            $version = $this->createVersionRows(
                $recipe->business,
                $recipe,
                $actor,
                $latestNum + 1,
                $data['ingredients'] ?? [],
                $data['notes'] ?? null
            );

            $recipe->update([
                'current_version_id' => $version->id,
                'name' => isset($data['name']) ? trim((string) $data['name']) : $recipe->name,
            ]);

            return $recipe->fresh(['currentVersion.ingredients.ingredient', 'versions']);
        });
    }

    public function archive(RestaurantRecipe $recipe): RestaurantRecipe
    {
        $recipe->update(['status' => RestaurantRecipe::STATUS_ARCHIVED]);

        return $recipe->fresh();
    }

    public function restore(RestaurantRecipe $recipe): RestaurantRecipe
    {
        $recipe->update(['status' => RestaurantRecipe::STATUS_DRAFT]);

        return $recipe->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $ingredients
     */
    protected function createVersionRows(
        Business $business,
        RestaurantRecipe $recipe,
        User $actor,
        int $versionNumber,
        array $ingredients,
        ?string $notes
    ): RestaurantRecipeVersion {
        $version = RestaurantRecipeVersion::query()->create([
            'business_id' => $business->id,
            'recipe_id' => $recipe->id,
            'version_number' => $versionNumber,
            'status' => 'draft',
            'notes' => $notes,
            'created_by' => $actor->id,
        ]);

        foreach ($ingredients as $row) {
            $ingId = $row['ingredient_id'] ?? null;
            if (! $ingId) {
                continue;
            }

            $ingredient = RestaurantIngredient::query()
                ->where('id', $ingId)
                ->where('business_id', $business->id)
                ->first();

            if (! $ingredient) {
                throw ValidationException::withMessages(['ingredients' => 'Selected ingredient does not belong to this business.']);
            }

            $qty = (float) ($row['quantity'] ?? 0);
            $unitCode = (string) ($row['unit_code'] ?? $ingredient->canonical_unit);
            $converted = $this->ingredientService->convertToCanonical($qty, $unitCode, $ingredient->dimension);

            RestaurantRecipeVersionIngredient::query()->create([
                'business_id' => $business->id,
                'recipe_version_id' => $version->id,
                'ingredient_id' => $ingredient->id,
                'quantity' => $qty,
                'unit_code' => $unitCode,
                'canonical_quantity' => $converted['canonical_quantity'],
                'canonical_unit' => $converted['canonical_unit'],
            ]);
        }

        return $version;
    }
}
