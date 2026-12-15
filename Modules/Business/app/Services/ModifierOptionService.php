<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantModifierGroup;
use Modules\Business\Models\RestaurantModifierOption;
use Modules\Business\Models\RestaurantModifierOptionExclusion;
use Modules\Business\Models\RestaurantModifierOptionOverride;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;

class ModifierOptionService
{
    public function generateNextCode(Business $business): string
    {
        $count = RestaurantModifierOption::query()->where('business_id', $business->id)->count();

        return sprintf('OPT-%03d', $count + 1);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, User $actor, array $data, ?UploadedFile $image = null): RestaurantModifierOption
    {
        return DB::transaction(function () use ($business, $actor, $data, $image): RestaurantModifierOption {
            $group = RestaurantModifierGroup::query()
                ->where('id', $data['modifier_group_id'] ?? '')
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantModifierGroup::STATUS_ARCHIVED)
                ->first();

            if (! $group) {
                throw ValidationException::withMessages([
                    'modifier_group_id' => 'Selected modifier group is invalid, archived, or belongs to another business.',
                ]);
            }

            $code = strtoupper(trim((string) ($data['code'] ?? '')));
            if ($code === '') {
                $code = $this->generateNextCode($business);
            }

            if (RestaurantModifierOption::query()->where('business_id', $business->id)->where('code', $code)->exists()) {
                throw ValidationException::withMessages(['code' => 'This option code is already in use for this business.']);
            }

            $maxQty = max(1, (int) ($data['max_quantity'] ?? 1));
            $isDefault = (bool) ($data['is_default'] ?? false);
            $defaultQty = $isDefault ? max(1, (int) ($data['default_quantity'] ?? 1)) : 0;
            if ($defaultQty > $maxQty) {
                throw ValidationException::withMessages(['default_quantity' => 'Default quantity cannot exceed maximum quantity.']);
            }

            $imagePath = $image ? $image->store('modifier-options', 'public') : null;

            $option = RestaurantModifierOption::query()->create([
                'business_id' => $business->id,
                'modifier_group_id' => $group->id,
                'name' => trim((string) $data['name']),
                'customer_name' => isset($data['customer_name']) && trim((string) $data['customer_name']) !== ''
                    ? trim((string) $data['customer_name'])
                    : null,
                'kitchen_label' => isset($data['kitchen_label']) && trim((string) $data['kitchen_label']) !== ''
                    ? trim((string) $data['kitchen_label'])
                    : null,
                'code' => $code,
                'description' => $data['description'] ?? null,
                'classification' => $data['classification'] ?? 'other',
                'price_pence' => max(0, (int) ($data['price_pence'] ?? 0)),
                'max_quantity' => $maxQty,
                'is_default' => $isDefault,
                'default_quantity' => $defaultQty,
                'is_available' => (bool) ($data['is_available'] ?? true),
                'show_on_receipt' => (bool) ($data['show_on_receipt'] ?? true),
                'show_on_kitchen' => (bool) ($data['show_on_kitchen'] ?? true),
                'image_path' => $imagePath,
                'icon_key' => $data['icon_key'] ?? 'SlidersHorizontal',
                'colour_theme' => $data['colour_theme'] ?? 'sage',
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'status' => $data['status'] ?? RestaurantModifierOption::STATUS_ACTIVE,
                'version' => 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            if (isset($data['overrides']) && is_array($data['overrides'])) {
                $this->syncOverrides($business, $option, $data['overrides']);
            }

            if (isset($data['excluded_option_ids']) && is_array($data['excluded_option_ids'])) {
                $this->syncExclusions($business, $option, $data['excluded_option_ids']);
            }

            return $option->fresh(['modifierGroup', 'overrides']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(RestaurantModifierOption $option, User $actor, array $data, ?UploadedFile $image = null): RestaurantModifierOption
    {
        return DB::transaction(function () use ($option, $actor, $data, $image): RestaurantModifierOption {
            $locked = RestaurantModifierOption::query()->where('id', $option->id)->lockForUpdate()->firstOrFail();

            $expectedVersion = (int) ($data['version'] ?? $locked->version);
            if ($expectedVersion !== (int) $locked->version) {
                throw ValidationException::withMessages(['version' => 'Modifier option was modified by another user. Please refresh.']);
            }

            $groupId = $data['modifier_group_id'] ?? $locked->modifier_group_id;
            $group = RestaurantModifierGroup::query()
                ->where('id', $groupId)
                ->where('business_id', $locked->business_id)
                ->where('status', '!=', RestaurantModifierGroup::STATUS_ARCHIVED)
                ->first();

            if (! $group) {
                throw ValidationException::withMessages(['modifier_group_id' => 'Selected modifier group is invalid or archived.']);
            }

            $code = strtoupper(trim((string) ($data['code'] ?? $locked->code)));
            if (
                $code !== $locked->code
                && RestaurantModifierOption::query()
                    ->where('business_id', $locked->business_id)
                    ->where('code', $code)
                    ->where('id', '!=', $locked->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages(['code' => 'This option code is already in use for this business.']);
            }

            $maxQty = max(1, (int) ($data['max_quantity'] ?? $locked->max_quantity));
            $isDefault = array_key_exists('is_default', $data) ? (bool) $data['is_default'] : $locked->is_default;
            $defaultQty = $isDefault ? max(1, (int) ($data['default_quantity'] ?? ($locked->default_quantity ?: 1))) : 0;
            if ($defaultQty > $maxQty) {
                throw ValidationException::withMessages(['default_quantity' => 'Default quantity cannot exceed maximum quantity.']);
            }

            $imagePath = $image ? $image->store('modifier-options', 'public') : $locked->image_path;

            $locked->update([
                'modifier_group_id' => $group->id,
                'name' => trim((string) ($data['name'] ?? $locked->name)),
                'customer_name' => array_key_exists('customer_name', $data)
                    ? (trim((string) $data['customer_name']) !== '' ? trim((string) $data['customer_name']) : null)
                    : $locked->customer_name,
                'kitchen_label' => array_key_exists('kitchen_label', $data)
                    ? (trim((string) $data['kitchen_label']) !== '' ? trim((string) $data['kitchen_label']) : null)
                    : $locked->kitchen_label,
                'code' => $code,
                'description' => array_key_exists('description', $data) ? $data['description'] : $locked->description,
                'classification' => $data['classification'] ?? $locked->classification,
                'price_pence' => array_key_exists('price_pence', $data) ? max(0, (int) $data['price_pence']) : $locked->price_pence,
                'max_quantity' => $maxQty,
                'is_default' => $isDefault,
                'default_quantity' => $defaultQty,
                'is_available' => array_key_exists('is_available', $data) ? (bool) $data['is_available'] : $locked->is_available,
                'show_on_receipt' => array_key_exists('show_on_receipt', $data) ? (bool) $data['show_on_receipt'] : $locked->show_on_receipt,
                'show_on_kitchen' => array_key_exists('show_on_kitchen', $data) ? (bool) $data['show_on_kitchen'] : $locked->show_on_kitchen,
                'image_path' => $imagePath,
                'icon_key' => $data['icon_key'] ?? $locked->icon_key,
                'colour_theme' => $data['colour_theme'] ?? $locked->colour_theme,
                'sort_order' => array_key_exists('sort_order', $data) ? (int) $data['sort_order'] : $locked->sort_order,
                'status' => $data['status'] ?? $locked->status,
                'updated_by' => $actor->id,
                'version' => $locked->version + 1,
            ]);

            if (array_key_exists('overrides', $data) && is_array($data['overrides'])) {
                $this->syncOverrides($locked->business, $locked, $data['overrides']);
            }

            if (array_key_exists('excluded_option_ids', $data) && is_array($data['excluded_option_ids'])) {
                $this->syncExclusions($locked->business, $locked, $data['excluded_option_ids']);
            }

            return $locked->fresh(['modifierGroup', 'overrides']);
        });
    }

    public function archive(RestaurantModifierOption $option, User $actor): RestaurantModifierOption
    {
        return DB::transaction(function () use ($option, $actor): RestaurantModifierOption {
            $locked = RestaurantModifierOption::query()->where('id', $option->id)->lockForUpdate()->firstOrFail();
            $group = $locked->modifierGroup;

            if ($group && (int) $group->min_selections > 0) {
                $remainingCount = RestaurantModifierOption::query()
                    ->where('modifier_group_id', $group->id)
                    ->where('id', '!=', $locked->id)
                    ->where('status', RestaurantModifierOption::STATUS_ACTIVE)
                    ->where('is_available', true)
                    ->count();

                if ($remainingCount < (int) $group->min_selections) {
                    throw ValidationException::withMessages([
                        'option' => 'Cannot archive this option because the required modifier group would have fewer available options than its minimum selection requirement.',
                    ]);
                }

                if ($locked->is_default) {
                    throw ValidationException::withMessages([
                        'option' => 'Cannot archive a default option on a required modifier group. Reassign or clear the default first.',
                    ]);
                }
            }

            $locked->update([
                'status' => RestaurantModifierOption::STATUS_ARCHIVED,
                'archived_at' => now('UTC'),
                'updated_by' => $actor->id,
                'version' => $locked->version + 1,
            ]);

            return $locked->fresh();
        });
    }

    public function restore(RestaurantModifierOption $option, User $actor): RestaurantModifierOption
    {
        $option->update([
            'status' => RestaurantModifierOption::STATUS_ACTIVE,
            'is_available' => false,
            'archived_at' => null,
            'updated_by' => $actor->id,
            'version' => $option->version + 1,
        ]);

        return $option->fresh();
    }

    public function toggleAvailability(RestaurantModifierOption $option, User $actor): RestaurantModifierOption
    {
        $option->update([
            'is_available' => ! $option->is_available,
            'updated_by' => $actor->id,
            'version' => $option->version + 1,
        ]);

        return $option->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $overrides
     */
    protected function syncOverrides(Business $business, RestaurantModifierOption $option, array $overrides): void
    {
        RestaurantModifierOptionOverride::query()
            ->where('modifier_option_id', $option->id)
            ->delete();

        foreach ($overrides as $row) {
            $productId = $row['product_id'] ?? null;
            if (! $productId) {
                continue;
            }

            $productExists = RestaurantProduct::query()
                ->where('id', $productId)
                ->where('business_id', $business->id)
                ->exists();

            if (! $productExists) {
                throw ValidationException::withMessages(['overrides' => 'Override product does not belong to this business.']);
            }

            $variantId = ! empty($row['variant_id']) ? (string) $row['variant_id'] : null;
            if ($variantId !== null) {
                $variantExists = RestaurantProductVariant::query()
                    ->where('id', $variantId)
                    ->where('product_id', $productId)
                    ->exists();
                if (! $variantExists) {
                    throw ValidationException::withMessages(['overrides' => 'Override variant does not belong to the selected product.']);
                }
            }

            RestaurantModifierOptionOverride::query()->create([
                'business_id' => $business->id,
                'modifier_option_id' => $option->id,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'price_pence_override' => array_key_exists('price_pence_override', $row) && $row['price_pence_override'] !== null && $row['price_pence_override'] !== ''
                    ? max(0, (int) $row['price_pence_override'])
                    : null,
                'is_available_override' => array_key_exists('is_available_override', $row) && $row['is_available_override'] !== null
                    ? (bool) $row['is_available_override']
                    : null,
                'is_default_override' => array_key_exists('is_default_override', $row) && $row['is_default_override'] !== null
                    ? (bool) $row['is_default_override']
                    : null,
            ]);
        }
    }

    /**
     * @param  array<int, string>  $excludedIds
     */
    protected function syncExclusions(Business $business, RestaurantModifierOption $option, array $excludedIds): void
    {
        RestaurantModifierOptionExclusion::query()
            ->where('business_id', $business->id)
            ->where(function ($q) use ($option): void {
                $q->where('option_a_id', $option->id)
                    ->orWhere('option_b_id', $option->id);
            })
            ->delete();

        $validTargets = RestaurantModifierOption::query()
            ->where('business_id', $business->id)
            ->where('id', '!=', $option->id)
            ->whereIn('id', $excludedIds)
            ->pluck('id')
            ->all();

        foreach ($validTargets as $targetId) {
            [$a, $b] = strcmp($option->id, $targetId) < 0
                ? [$option->id, $targetId]
                : [$targetId, $option->id];

            RestaurantModifierOptionExclusion::query()->firstOrCreate([
                'business_id' => $business->id,
                'option_a_id' => $a,
                'option_b_id' => $b,
            ]);
        }
    }
}
