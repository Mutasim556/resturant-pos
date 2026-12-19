<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCombo;
use Modules\Business\Models\RestaurantComboAssignment;
use Modules\Business\Models\RestaurantComboComponentGroup;
use Modules\Business\Models\RestaurantComboComponentOption;
use Modules\Business\Models\RestaurantComboServingSize;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;

class ComboService
{
    public function generateNextCode(Business $business): string
    {
        $count = RestaurantCombo::query()->where('business_id', $business->id)->count();

        return sprintf('CMB-%03d', $count + 1);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, User $actor, array $data, ?UploadedFile $image = null): RestaurantCombo
    {
        return DB::transaction(function () use ($business, $actor, $data, $image): RestaurantCombo {
            $code = strtoupper(trim((string) ($data['code'] ?? '')));
            if ($code === '') {
                $code = $this->generateNextCode($business);
            }

            if (RestaurantCombo::query()->where('business_id', $business->id)->where('code', $code)->exists()) {
                throw ValidationException::withMessages(['code' => 'This combo code is already in use for this business.']);
            }

            $imagePath = $image ? $image->store('combos', 'public') : null;

            $combo = RestaurantCombo::query()->create([
                'business_id' => $business->id,
                'name' => trim((string) $data['name']),
                'code' => $code,
                'description' => $data['description'] ?? null,
                'combo_type' => $data['combo_type'] ?? RestaurantCombo::TYPE_FIXED_COMBO,
                'serving_mode' => $data['serving_mode'] ?? 'fixed_sharing',
                'min_people' => max(1, (int) ($data['min_people'] ?? 1)),
                'max_people' => isset($data['max_people']) && $data['max_people'] !== '' ? max(1, (int) $data['max_people']) : null,
                'price_pence' => max(0, (int) ($data['price_pence'] ?? 0)),
                'per_person_price_pence' => isset($data['per_person_price_pence']) && $data['per_person_price_pence'] !== ''
                    ? max(0, (int) $data['per_person_price_pence'])
                    : null,
                'currency_code' => 'GBP',
                'image_path' => $imagePath,
                'colour_theme' => $data['colour_theme'] ?? 'sage',
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'status' => $data['status'] ?? RestaurantCombo::STATUS_ACTIVE,
                'version' => 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            if (isset($data['component_groups']) && is_array($data['component_groups'])) {
                $this->syncComponentGroups($business, $combo, $data['component_groups']);
            }

            if (isset($data['assignments']) && is_array($data['assignments'])) {
                $this->syncAssignments($business, $combo, $data['assignments']);
            }

            if (isset($data['serving_sizes']) && is_array($data['serving_sizes'])) {
                $this->syncServingSizes($business, $combo, $data['serving_sizes']);
            }

            return $combo->fresh(['componentGroups.options.product', 'componentGroups.options.variant', 'assignments.product', 'assignments.variant', 'servingSizes']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(RestaurantCombo $combo, User $actor, array $data, ?UploadedFile $image = null): RestaurantCombo
    {
        return DB::transaction(function () use ($combo, $actor, $data, $image): RestaurantCombo {
            $locked = RestaurantCombo::query()->where('id', $combo->id)->lockForUpdate()->firstOrFail();

            $expectedVersion = (int) ($data['version'] ?? $locked->version);
            if ($expectedVersion !== (int) $locked->version) {
                throw ValidationException::withMessages(['version' => 'Combo was modified by another user. Please refresh.']);
            }

            $code = strtoupper(trim((string) ($data['code'] ?? $locked->code)));
            if (
                $code !== $locked->code
                && RestaurantCombo::query()
                    ->where('business_id', $locked->business_id)
                    ->where('code', $code)
                    ->where('id', '!=', $locked->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages(['code' => 'This combo code is already in use for this business.']);
            }

            $imagePath = $image ? $image->store('combos', 'public') : $locked->image_path;

            $locked->update([
                'name' => trim((string) ($data['name'] ?? $locked->name)),
                'code' => $code,
                'description' => array_key_exists('description', $data) ? $data['description'] : $locked->description,
                'combo_type' => $data['combo_type'] ?? $locked->combo_type,
                'serving_mode' => $data['serving_mode'] ?? $locked->serving_mode,
                'min_people' => array_key_exists('min_people', $data) ? max(1, (int) $data['min_people']) : $locked->min_people,
                'max_people' => array_key_exists('max_people', $data)
                    ? ($data['max_people'] !== null && $data['max_people'] !== '' ? max(1, (int) $data['max_people']) : null)
                    : $locked->max_people,
                'price_pence' => array_key_exists('price_pence', $data) ? max(0, (int) $data['price_pence']) : $locked->price_pence,
                'per_person_price_pence' => array_key_exists('per_person_price_pence', $data)
                    ? ($data['per_person_price_pence'] !== null && $data['per_person_price_pence'] !== '' ? max(0, (int) $data['per_person_price_pence']) : null)
                    : $locked->per_person_price_pence,
                'image_path' => $imagePath,
                'colour_theme' => $data['colour_theme'] ?? $locked->colour_theme,
                'sort_order' => array_key_exists('sort_order', $data) ? (int) $data['sort_order'] : $locked->sort_order,
                'status' => $data['status'] ?? $locked->status,
                'updated_by' => $actor->id,
                'version' => $locked->version + 1,
            ]);

            if (array_key_exists('component_groups', $data) && is_array($data['component_groups'])) {
                $this->syncComponentGroups($locked->business, $locked, $data['component_groups']);
            }

            if (array_key_exists('assignments', $data) && is_array($data['assignments'])) {
                $this->syncAssignments($locked->business, $locked, $data['assignments']);
            }

            if (array_key_exists('serving_sizes', $data) && is_array($data['serving_sizes'])) {
                $this->syncServingSizes($locked->business, $locked, $data['serving_sizes']);
            }

            return $locked->fresh(['componentGroups.options.product', 'componentGroups.options.variant', 'assignments.product', 'assignments.variant', 'servingSizes']);
        });
    }

    public function archive(RestaurantCombo $combo, User $actor): RestaurantCombo
    {
        $combo->update([
            'status' => RestaurantCombo::STATUS_ARCHIVED,
            'archived_at' => now('UTC'),
            'updated_by' => $actor->id,
            'version' => $combo->version + 1,
        ]);

        return $combo->fresh();
    }

    public function restore(RestaurantCombo $combo, User $actor): RestaurantCombo
    {
        $combo->update([
            'status' => RestaurantCombo::STATUS_ACTIVE,
            'archived_at' => null,
            'updated_by' => $actor->id,
            'version' => $combo->version + 1,
        ]);

        return $combo->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $groups
     */
    protected function syncComponentGroups(Business $business, RestaurantCombo $combo, array $groups): void
    {
        $existingGroupIds = RestaurantComboComponentGroup::query()
            ->where('combo_id', $combo->id)
            ->pluck('id')
            ->all();

        if (! empty($existingGroupIds)) {
            RestaurantComboComponentOption::query()->whereIn('component_group_id', $existingGroupIds)->delete();
            RestaurantComboComponentGroup::query()->whereIn('id', $existingGroupIds)->delete();
        }

        foreach (array_values($groups) as $gIndex => $g) {
            $minQty = max(0, (int) ($g['min_quantity'] ?? 1));
            $maxQty = max($minQty, (int) ($g['max_quantity'] ?? 1));

            $group = RestaurantComboComponentGroup::query()->create([
                'business_id' => $business->id,
                'combo_id' => $combo->id,
                'name' => trim((string) ($g['name'] ?? 'Component Group')),
                'heading' => isset($g['heading']) && trim((string) $g['heading']) !== '' ? trim((string) $g['heading']) : null,
                'is_required' => $minQty > 0 || (bool) ($g['is_required'] ?? false),
                'min_quantity' => $minQty,
                'max_quantity' => $maxQty,
                'is_repeatable' => (bool) ($g['is_repeatable'] ?? false),
                'sort_order' => $gIndex,
            ]);

            $options = $g['options'] ?? [];
            if (! is_array($options)) {
                continue;
            }

            foreach (array_values($options) as $oIndex => $opt) {
                $productId = $opt['product_id'] ?? null;
                if (! $productId) {
                    continue;
                }

                $productExists = RestaurantProduct::query()
                    ->where('id', $productId)
                    ->where('business_id', $business->id)
                    ->exists();

                if (! $productExists) {
                    throw ValidationException::withMessages(['component_groups' => 'Component product does not belong to this business.']);
                }

                $variantId = ! empty($opt['variant_id']) ? (string) $opt['variant_id'] : null;
                if ($variantId !== null) {
                    $variantExists = RestaurantProductVariant::query()
                        ->where('id', $variantId)
                        ->where('product_id', $productId)
                        ->exists();
                    if (! $variantExists) {
                        throw ValidationException::withMessages(['component_groups' => 'Component variant does not belong to the selected product.']);
                    }
                }

                RestaurantComboComponentOption::query()->create([
                    'business_id' => $business->id,
                    'component_group_id' => $group->id,
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'included_quantity' => max(1, (int) ($opt['included_quantity'] ?? 1)),
                    'max_quantity' => max(1, (int) ($opt['max_quantity'] ?? 1)),
                    'substitution_price_pence' => max(0, (int) ($opt['substitution_price_pence'] ?? 0)),
                    'is_default' => (bool) ($opt['is_default'] ?? false),
                    'is_available' => (bool) ($opt['is_available'] ?? true),
                    'sort_order' => $oIndex,
                ]);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $assignments
     */
    protected function syncAssignments(Business $business, RestaurantCombo $combo, array $assignments): void
    {
        RestaurantComboAssignment::query()->where('combo_id', $combo->id)->delete();

        foreach (array_values($assignments) as $index => $row) {
            $productId = $row['product_id'] ?? null;
            if (! $productId) {
                continue;
            }

            $productExists = RestaurantProduct::query()
                ->where('id', $productId)
                ->where('business_id', $business->id)
                ->exists();

            if (! $productExists) {
                throw ValidationException::withMessages(['assignments' => 'Assigned product does not belong to this business.']);
            }

            $variantId = ! empty($row['variant_id']) ? (string) $row['variant_id'] : null;

            RestaurantComboAssignment::query()->firstOrCreate(
                [
                    'combo_id' => $combo->id,
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                ],
                [
                    'business_id' => $business->id,
                    'sort_order' => $index,
                ]
            );
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $servingSizes
     */
    protected function syncServingSizes(Business $business, RestaurantCombo $combo, array $servingSizes): void
    {
        RestaurantComboServingSize::query()->where('combo_id', $combo->id)->delete();

        foreach (array_values($servingSizes) as $index => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $minPeople = max(1, (int) ($row['min_people'] ?? 1));
            $maxPeople = isset($row['max_people']) && $row['max_people'] !== '' ? max($minPeople, (int) $row['max_people']) : $minPeople;

            RestaurantComboServingSize::query()->create([
                'business_id' => $business->id,
                'combo_id' => $combo->id,
                'name' => $name,
                'code' => isset($row['code']) && trim((string) $row['code']) !== '' ? strtoupper(trim((string) $row['code'])) : null,
                'min_people' => $minPeople,
                'max_people' => $maxPeople,
                'price_pence' => max(0, (int) ($row['price_pence'] ?? 0)),
                'is_default' => (bool) ($row['is_default'] ?? ($index === 0)),
                'is_available' => (bool) ($row['is_available'] ?? true),
                'sort_order' => $index,
            ]);
        }
    }
}
