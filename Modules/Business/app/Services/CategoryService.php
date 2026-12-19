<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCategory;

class CategoryService
{
    public const MAX_DEPTH = 3;

    public function generateNextCode(Business $business): string
    {
        $count = RestaurantCategory::query()->where('business_id', $business->id)->count();

        return sprintf('CAT-%03d', $count + 1);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, User $actor, array $data): RestaurantCategory
    {
        return DB::transaction(function () use ($business, $actor, $data): RestaurantCategory {
            $parentId = $data['parent_id'] ?? null;
            if ($parentId) {
                $this->assertValidParent($business, null, (string) $parentId);
            }

            $name = trim((string) $data['name']);
            $code = strtoupper(trim((string) ($data['code'] ?? '')));
            if ($code === '') {
                $code = $this->generateNextCode($business);
            }

            if (RestaurantCategory::query()->where('business_id', $business->id)->where('code', $code)->exists()) {
                throw ValidationException::withMessages(['code' => 'Category code is already in use.']);
            }

            $maxOrder = (int) RestaurantCategory::query()
                ->where('business_id', $business->id)
                ->where('parent_id', $parentId)
                ->max('sort_order');

            return RestaurantCategory::query()->create([
                'business_id' => $business->id,
                'parent_id' => $parentId,
                'code' => $code,
                'name' => $name,
                'slug' => Str::slug($name) ?: Str::lower($code),
                'description' => $data['description'] ?? null,
                'icon_key' => $data['icon_key'] ?? 'Utensils',
                'colour_theme' => $data['colour_theme'] ?? 'sage',
                'sort_order' => $maxOrder + 1,
                'is_visible' => (bool) ($data['is_visible'] ?? true),
                'status' => RestaurantCategory::STATUS_ACTIVE,
                'version' => 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(RestaurantCategory $category, User $actor, array $data): RestaurantCategory
    {
        return DB::transaction(function () use ($category, $actor, $data): RestaurantCategory {
            $locked = RestaurantCategory::query()->where('id', $category->id)->lockForUpdate()->firstOrFail();

            $expectedVersion = (int) ($data['version'] ?? $locked->version);
            if ($expectedVersion !== (int) $locked->version) {
                throw ValidationException::withMessages(['version' => 'Category was modified by another user. Please refresh.']);
            }

            $parentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : $locked->parent_id;
            if ($parentId) {
                $this->assertValidParent($locked->business, $locked->id, (string) $parentId);
            }

            $name = trim((string) ($data['name'] ?? $locked->name));

            $locked->update([
                'parent_id' => $parentId,
                'name' => $name,
                'slug' => Str::slug($name) ?: $locked->slug,
                'description' => $data['description'] ?? $locked->description,
                'icon_key' => $data['icon_key'] ?? $locked->icon_key,
                'colour_theme' => $data['colour_theme'] ?? $locked->colour_theme,
                'is_visible' => array_key_exists('is_visible', $data) ? (bool) $data['is_visible'] : $locked->is_visible,
                'updated_by' => $actor->id,
                'version' => $locked->version + 1,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * @param  array<int, string>  $orderedIds
     */
    public function reorder(Business $business, ?string $parentId, array $orderedIds): void
    {
        DB::transaction(function () use ($business, $parentId, $orderedIds): void {
            foreach (array_values($orderedIds) as $index => $id) {
                RestaurantCategory::query()
                    ->where('id', $id)
                    ->where('business_id', $business->id)
                    ->where('parent_id', $parentId)
                    ->update(['sort_order' => $index + 1]);
            }
        });
    }

    public function archive(RestaurantCategory $category, User $actor): RestaurantCategory
    {
        return DB::transaction(function () use ($category, $actor): RestaurantCategory {
            if (RestaurantCategory::query()->where('parent_id', $category->id)->where('status', RestaurantCategory::STATUS_ACTIVE)->exists()) {
                throw ValidationException::withMessages(['status' => 'Cannot archive a category that still has active subcategories.']);
            }

            if (\Modules\Business\Models\RestaurantProduct::query()->where('category_id', $category->id)->where('status', '!=', \Modules\Business\Models\RestaurantProduct::STATUS_ARCHIVED)->exists()) {
                throw ValidationException::withMessages(['status' => 'Cannot archive a category that still has active products.']);
            }

            $category->update([
                'status' => RestaurantCategory::STATUS_ARCHIVED,
                'archived_at' => now('UTC'),
                'updated_by' => $actor->id,
                'version' => $category->version + 1,
            ]);

            return $category->fresh();
        });
    }

    public function restore(RestaurantCategory $category, User $actor): RestaurantCategory
    {
        $category->update([
            'status' => RestaurantCategory::STATUS_ACTIVE,
            'archived_at' => null,
            'updated_by' => $actor->id,
            'version' => $category->version + 1,
        ]);

        return $category->fresh();
    }

    /**
     * Prevent self-parenting, direct/indirect cycles, cross-business parents, and depth > MAX_DEPTH.
     */
    private function assertValidParent(Business $business, ?string $categoryId, string $parentId): void
    {
        if ($categoryId !== null && $categoryId === $parentId) {
            throw ValidationException::withMessages(['parent_id' => 'A category cannot be its own parent.']);
        }

        $depth = 1;
        $cursorId = $parentId;
        $visited = [];

        while ($cursorId !== null) {
            if ($categoryId !== null && $cursorId === $categoryId) {
                throw ValidationException::withMessages(['parent_id' => 'Circular category hierarchy detected.']);
            }

            if (in_array($cursorId, $visited, true)) {
                throw ValidationException::withMessages(['parent_id' => 'Circular category hierarchy detected.']);
            }
            $visited[] = $cursorId;

            $parent = RestaurantCategory::query()
                ->where('id', $cursorId)
                ->where('business_id', $business->id)
                ->lockForUpdate()
                ->first();

            if (! $parent) {
                throw ValidationException::withMessages(['parent_id' => 'Selected parent category is invalid or belongs to another business.']);
            }

            $depth++;
            if ($depth > self::MAX_DEPTH) {
                throw ValidationException::withMessages(['parent_id' => 'Maximum category hierarchy depth (' . self::MAX_DEPTH . ') exceeded.']);
            }

            $cursorId = $parent->parent_id;
        }
    }
}
