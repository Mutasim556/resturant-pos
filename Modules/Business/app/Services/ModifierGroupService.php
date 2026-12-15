<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantModifierGroup;

class ModifierGroupService
{
    public function generateNextCode(Business $business): string
    {
        $count = RestaurantModifierGroup::query()->where('business_id', $business->id)->count();

        return sprintf('MOD-%03d', $count + 1);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, User $actor, array $data): RestaurantModifierGroup
    {
        return DB::transaction(function () use ($business, $actor, $data): RestaurantModifierGroup {
            $this->assertValidRules($data);

            $code = strtoupper(trim((string) ($data['code'] ?? '')));
            if ($code === '') {
                $code = $this->generateNextCode($business);
            }

            if (RestaurantModifierGroup::query()->where('business_id', $business->id)->where('code', $code)->exists()) {
                throw ValidationException::withMessages(['code' => 'Modifier group code is already in use.']);
            }

            $group = RestaurantModifierGroup::query()->create([
                'business_id' => $business->id,
                'code' => $code,
                'name' => trim((string) $data['name']),
                'display_name' => $data['display_name'] ?? null,
                'description' => $data['description'] ?? null,
                'selection_type' => $data['selection_type'] ?? 'single',
                'minimum_selections' => (int) ($data['minimum_selections'] ?? 0),
                'maximum_selections' => (int) ($data['maximum_selections'] ?? 1),
                'allow_repeat' => (bool) ($data['allow_repeat'] ?? false),
                'default_selection_policy' => $data['default_selection_policy'] ?? 'no_default',
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'colour_theme' => $data['colour_theme'] ?? 'sage',
                'icon_key' => $data['icon_key'] ?? 'ListChecks',
                'status' => RestaurantModifierGroup::STATUS_ACTIVE,
                'version' => 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            if (! empty($data['product_ids']) && is_array($data['product_ids'])) {
                $this->syncProducts($business, $group, $data['product_ids']);
            }

            return $group->fresh('products');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(RestaurantModifierGroup $group, User $actor, array $data): RestaurantModifierGroup
    {
        return DB::transaction(function () use ($group, $actor, $data): RestaurantModifierGroup {
            $locked = RestaurantModifierGroup::query()->where('id', $group->id)->lockForUpdate()->firstOrFail();

            $expectedVersion = (int) ($data['version'] ?? $locked->version);
            if ($expectedVersion !== (int) $locked->version) {
                throw ValidationException::withMessages(['version' => 'Modifier group was modified by another user.']);
            }

            $merged = [
                'selection_type' => $data['selection_type'] ?? $locked->selection_type,
                'minimum_selections' => $data['minimum_selections'] ?? $locked->minimum_selections,
                'maximum_selections' => $data['maximum_selections'] ?? $locked->maximum_selections,
                'allow_repeat' => $data['allow_repeat'] ?? $locked->allow_repeat,
            ];
            $this->assertValidRules($merged);

            $locked->update([
                'name' => trim((string) ($data['name'] ?? $locked->name)),
                'display_name' => $data['display_name'] ?? $locked->display_name,
                'description' => $data['description'] ?? $locked->description,
                'selection_type' => $merged['selection_type'],
                'minimum_selections' => (int) $merged['minimum_selections'],
                'maximum_selections' => (int) $merged['maximum_selections'],
                'allow_repeat' => (bool) $merged['allow_repeat'],
                'default_selection_policy' => $data['default_selection_policy'] ?? $locked->default_selection_policy,
                'colour_theme' => $data['colour_theme'] ?? $locked->colour_theme,
                'updated_by' => $actor->id,
                'version' => $locked->version + 1,
            ]);

            if (array_key_exists('product_ids', $data) && is_array($data['product_ids'])) {
                $this->syncProducts(Business::query()->findOrFail($locked->business_id), $locked, $data['product_ids']);
            }

            return $locked->fresh('products');
        });
    }

    public function archive(RestaurantModifierGroup $group, User $actor): RestaurantModifierGroup
    {
        if ($group->minimum_selections > 0 && $group->products()->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Cannot archive a required modifier group that is still assigned to products.',
            ]);
        }

        $group->update([
            'status' => RestaurantModifierGroup::STATUS_ARCHIVED,
            'archived_at' => now('UTC'),
            'updated_by' => $actor->id,
            'version' => $group->version + 1,
        ]);

        return $group->fresh();
    }

    public function restore(RestaurantModifierGroup $group, User $actor): RestaurantModifierGroup
    {
        $group->update([
            'status' => RestaurantModifierGroup::STATUS_ACTIVE,
            'archived_at' => null,
            'updated_by' => $actor->id,
            'version' => $group->version + 1,
        ]);

        return $group->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertValidRules(array $data): void
    {
        $min = (int) ($data['minimum_selections'] ?? 0);
        $max = (int) ($data['maximum_selections'] ?? 1);
        $type = (string) ($data['selection_type'] ?? 'single');
        $allowRepeat = (bool) ($data['allow_repeat'] ?? false);

        if ($min < 0 || $max < 1) {
            throw ValidationException::withMessages(['minimum_selections' => 'Minimum must be >= 0 and maximum must be >= 1.']);
        }

        if ($min > $max) {
            throw ValidationException::withMessages(['minimum_selections' => 'Minimum selections cannot exceed maximum selections.']);
        }

        if ($type === 'single' && $max > 1) {
            throw ValidationException::withMessages(['maximum_selections' => 'Single-selection groups cannot have maximum > 1.']);
        }

        if ($type === 'single' && $allowRepeat) {
            throw ValidationException::withMessages(['allow_repeat' => 'Single-selection groups cannot allow repeated quantities.']);
        }
    }

    /**
     * @param  array<int, string>  $productIds
     */
    private function syncProducts(Business $business, RestaurantModifierGroup $group, array $productIds): void
    {
        $syncData = [];
        foreach (array_values(array_unique($productIds)) as $index => $pid) {
            $syncData[$pid] = [
                'business_id' => $business->id,
                'sort_order' => $index + 1,
            ];
        }
        $group->products()->sync($syncData);
    }
}
