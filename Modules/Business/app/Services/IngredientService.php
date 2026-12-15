<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantIngredient;
use Modules\Business\Models\RestaurantIngredientCategory;
use Modules\Business\Models\RestaurantIngredientSpecification;

class IngredientService
{
    public function generateNextCode(Business $business): string
    {
        $count = RestaurantIngredient::query()->where('business_id', $business->id)->count();

        return sprintf('ING-%03d', $count + 1);
    }

    /**
     * Convert a quantity into the canonical unit for its dimension.
     * Rejects cross-dimensional conversions.
     */
    public function convertToCanonical(float $quantity, string $unitCode, string $expectedDimension): array
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be greater than zero.']);
        }

        $unitMap = [
            'g' => ['dimension' => 'mass', 'canonical' => 'g', 'factor' => 1.0],
            'kg' => ['dimension' => 'mass', 'canonical' => 'g', 'factor' => 1000.0],
            'ml' => ['dimension' => 'volume', 'canonical' => 'ml', 'factor' => 1.0],
            'l' => ['dimension' => 'volume', 'canonical' => 'ml', 'factor' => 1000.0],
            'piece' => ['dimension' => 'count', 'canonical' => 'piece', 'factor' => 1.0],
        ];

        $unit = $unitMap[strtolower($unitCode)] ?? null;
        if (! $unit) {
            throw ValidationException::withMessages(['unit_code' => "Unsupported measurement unit: {$unitCode}."]);
        }

        if ($unit['dimension'] !== $expectedDimension) {
            throw ValidationException::withMessages([
                'unit_code' => "Cannot convert {$unitCode} ({$unit['dimension']}) into {$expectedDimension} dimension.",
            ]);
        }

        return [
            'canonical_quantity' => round($quantity * $unit['factor'], 4),
            'canonical_unit' => $unit['canonical'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, User $actor, array $data, ?UploadedFile $image = null): RestaurantIngredient
    {
        return DB::transaction(function () use ($business, $actor, $data, $image): RestaurantIngredient {
            $code = strtoupper(trim((string) ($data['code'] ?? '')));
            if ($code === '') {
                $code = $this->generateNextCode($business);
            }

            if (RestaurantIngredient::query()->where('business_id', $business->id)->where('code', $code)->exists()) {
                throw ValidationException::withMessages(['code' => 'This ingredient code is already in use for this business.']);
            }

            $dimension = $data['dimension'] ?? 'mass';
            $canonicalUnit = match ($dimension) {
                'volume' => 'ml',
                'count' => 'piece',
                default => 'g',
            };

            $imagePath = $image ? $image->store('ingredients', 'public') : null;

            $ingredient = RestaurantIngredient::query()->create([
                'business_id' => $business->id,
                'category_id' => ! empty($data['category_id']) ? $data['category_id'] : null,
                'name' => trim((string) $data['name']),
                'code' => $code,
                'description' => $data['description'] ?? null,
                'dimension' => $dimension,
                'canonical_unit' => $canonicalUnit,
                'purchase_unit_name' => $data['purchase_unit_name'] ?? null,
                'purchase_unit_quantity' => isset($data['purchase_unit_quantity']) && $data['purchase_unit_quantity'] !== ''
                    ? (float) $data['purchase_unit_quantity']
                    : null,
                'purchase_unit_code' => $data['purchase_unit_code'] ?? null,
                'image_path' => $imagePath,
                'colour_theme' => $data['colour_theme'] ?? 'sage',
                'status' => $data['status'] ?? RestaurantIngredient::STATUS_ACTIVE,
                'version' => 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            if (! empty($data['supplier_name'])) {
                RestaurantIngredientSpecification::query()->create([
                    'business_id' => $business->id,
                    'ingredient_id' => $ingredient->id,
                    'supplier_name' => trim((string) $data['supplier_name']),
                    'supplier_product_code' => $data['supplier_product_code'] ?? null,
                    'verification_status' => 'unreviewed',
                    'spec_version' => 1,
                ]);
            }

            return $ingredient->fresh(['category', 'specifications']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(RestaurantIngredient $ingredient, User $actor, array $data, ?UploadedFile $image = null): RestaurantIngredient
    {
        return DB::transaction(function () use ($ingredient, $actor, $data, $image): RestaurantIngredient {
            $locked = RestaurantIngredient::query()->where('id', $ingredient->id)->lockForUpdate()->firstOrFail();

            $expectedVersion = (int) ($data['version'] ?? $locked->version);
            if ($expectedVersion !== (int) $locked->version) {
                throw ValidationException::withMessages(['version' => 'Ingredient was modified by another user. Please refresh.']);
            }

            $imagePath = $image ? $image->store('ingredients', 'public') : $locked->image_path;

            $locked->update([
                'category_id' => array_key_exists('category_id', $data) ? ($data['category_id'] ?: null) : $locked->category_id,
                'name' => trim((string) ($data['name'] ?? $locked->name)),
                'description' => array_key_exists('description', $data) ? $data['description'] : $locked->description,
                'purchase_unit_name' => $data['purchase_unit_name'] ?? $locked->purchase_unit_name,
                'purchase_unit_quantity' => array_key_exists('purchase_unit_quantity', $data)
                    ? ($data['purchase_unit_quantity'] !== '' && $data['purchase_unit_quantity'] !== null ? (float) $data['purchase_unit_quantity'] : null)
                    : $locked->purchase_unit_quantity,
                'purchase_unit_code' => $data['purchase_unit_code'] ?? $locked->purchase_unit_code,
                'image_path' => $imagePath,
                'colour_theme' => $data['colour_theme'] ?? $locked->colour_theme,
                'status' => $data['status'] ?? $locked->status,
                'updated_by' => $actor->id,
                'version' => $locked->version + 1,
            ]);

            return $locked->fresh(['category', 'specifications']);
        });
    }

    public function archive(RestaurantIngredient $ingredient, User $actor): RestaurantIngredient
    {
        $ingredient->update([
            'status' => RestaurantIngredient::STATUS_ARCHIVED,
            'archived_at' => now('UTC'),
            'updated_by' => $actor->id,
            'version' => $ingredient->version + 1,
        ]);

        return $ingredient->fresh();
    }

    public function restore(RestaurantIngredient $ingredient, User $actor): RestaurantIngredient
    {
        $ingredient->update([
            'status' => RestaurantIngredient::STATUS_ACTIVE,
            'archived_at' => null,
            'updated_by' => $actor->id,
            'version' => $ingredient->version + 1,
        ]);

        return $ingredient->fresh();
    }
}
