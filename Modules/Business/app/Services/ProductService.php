<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCategory;
use Modules\Business\Models\RestaurantModifierGroup;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;

class ProductService
{
    public function generateNextSku(Business $business): string
    {
        $count = RestaurantProduct::query()->where('business_id', $business->id)->count();

        return sprintf('PRD-%03d', $count + 1);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Business $business, User $actor, array $data, ?UploadedFile $image = null): RestaurantProduct
    {
        return DB::transaction(function () use ($business, $actor, $data, $image): RestaurantProduct {
            $category = RestaurantCategory::query()
                ->where('id', $data['category_id'] ?? '')
                ->where('business_id', $business->id)
                ->where('status', '!=', RestaurantCategory::STATUS_ARCHIVED)
                ->first();

            if (! $category) {
                throw ValidationException::withMessages(['category_id' => 'Selected category is invalid, archived, or belongs to another business.']);
            }

            $sku = strtoupper(trim((string) ($data['sku'] ?? '')));
            if ($sku === '') {
                $sku = $this->generateNextSku($business);
            }

            if (RestaurantProduct::query()->where('business_id', $business->id)->where('sku', $sku)->exists()) {
                throw ValidationException::withMessages(['sku' => 'This SKU is already in use for this business.']);
            }

            $barcode = isset($data['barcode']) && trim((string) $data['barcode']) !== ''
                ? trim((string) $data['barcode'])
                : null;

            if ($barcode !== null && RestaurantProduct::query()->where('business_id', $business->id)->where('barcode', $barcode)->exists()) {
                throw ValidationException::withMessages(['barcode' => 'This barcode is already assigned to another product.']);
            }

            $imagePath = $image ? $image->store('products', 'public') : null;
            $name = trim((string) $data['name']);

            $product = RestaurantProduct::query()->create([
                'business_id' => $business->id,
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name) ?: Str::lower($sku),
                'sku' => $sku,
                'barcode' => $barcode,
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'product_type' => $data['product_type'] ?? 'food',
                'pricing_mode' => $data['pricing_mode'] ?? 'simple',
                'base_price_pence' => isset($data['base_price_pence']) ? (int) $data['base_price_pence'] : null,
                'image_path' => $imagePath,
                'dietary_claims' => $data['dietary_claims'] ?? null,
                'status' => $data['status'] ?? RestaurantProduct::STATUS_ACTIVE,
                'version' => 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            if (($data['pricing_mode'] ?? 'simple') === 'variable' && ! empty($data['variants']) && is_array($data['variants'])) {
                $this->syncVariants($business, $product, $data['variants']);
            }

            if (array_key_exists('modifier_group_ids', $data) && is_array($data['modifier_group_ids'])) {
                $this->syncModifierGroups($business, $product, $data['modifier_group_ids']);
            }

            return $product->fresh(['category', 'variants', 'modifierGroups']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(RestaurantProduct $product, User $actor, array $data, ?UploadedFile $image = null): RestaurantProduct
    {
        return DB::transaction(function () use ($product, $actor, $data, $image): RestaurantProduct {
            $locked = RestaurantProduct::query()->where('id', $product->id)->lockForUpdate()->firstOrFail();

            $expectedVersion = (int) ($data['version'] ?? $locked->version);
            if ($expectedVersion !== (int) $locked->version) {
                throw ValidationException::withMessages(['version' => 'Product was modified by another user. Please refresh.']);
            }

            $categoryId = (string) ($data['category_id'] ?? $locked->category_id);
            $category = RestaurantCategory::query()
                ->where('id', $categoryId)
                ->where('business_id', $locked->business_id)
                ->where('status', '!=', RestaurantCategory::STATUS_ARCHIVED)
                ->first();

            if (! $category) {
                throw ValidationException::withMessages(['category_id' => 'Selected category is invalid or archived.']);
            }

            $sku = strtoupper(trim((string) ($data['sku'] ?? $locked->sku)));
            if (
                RestaurantProduct::query()
                    ->where('business_id', $locked->business_id)
                    ->where('sku', $sku)
                    ->where('id', '!=', $locked->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages(['sku' => 'This SKU is already in use.']);
            }

            $barcode = array_key_exists('barcode', $data)
                ? (trim((string) $data['barcode']) !== '' ? trim((string) $data['barcode']) : null)
                : $locked->barcode;

            if (
                $barcode !== null &&
                RestaurantProduct::query()
                    ->where('business_id', $locked->business_id)
                    ->where('barcode', $barcode)
                    ->where('id', '!=', $locked->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages(['barcode' => 'This barcode is already assigned to another product.']);
            }

            $imagePath = $image ? $image->store('products', 'public') : $locked->image_path;
            $name = trim((string) ($data['name'] ?? $locked->name));

            $locked->update([
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name) ?: $locked->slug,
                'sku' => $sku,
                'barcode' => $barcode,
                'short_description' => $data['short_description'] ?? $locked->short_description,
                'description' => $data['description'] ?? $locked->description,
                'product_type' => $data['product_type'] ?? $locked->product_type,
                'pricing_mode' => $data['pricing_mode'] ?? $locked->pricing_mode,
                'base_price_pence' => array_key_exists('base_price_pence', $data)
                    ? ($data['base_price_pence'] !== null ? (int) $data['base_price_pence'] : null)
                    : $locked->base_price_pence,
                'image_path' => $imagePath,
                'dietary_claims' => array_key_exists('dietary_claims', $data) ? $data['dietary_claims'] : $locked->dietary_claims,
                'status' => $data['status'] ?? $locked->status,
                'updated_by' => $actor->id,
                'version' => $locked->version + 1,
            ]);

            if (array_key_exists('variants', $data) && is_array($data['variants'])) {
                $this->syncVariants($locked->business, $locked, $data['variants']);
            }

            if (array_key_exists('modifier_group_ids', $data) && is_array($data['modifier_group_ids'])) {
                $this->syncModifierGroups($locked->business, $locked, $data['modifier_group_ids']);
            }

            return $locked->fresh(['category', 'variants', 'modifierGroups']);
        });
    }

    public function archive(RestaurantProduct $product, User $actor): RestaurantProduct
    {
        $product->update([
            'status' => RestaurantProduct::STATUS_ARCHIVED,
            'archived_at' => now('UTC'),
            'updated_by' => $actor->id,
            'version' => $product->version + 1,
        ]);

        return $product->fresh();
    }

    public function restore(RestaurantProduct $product, User $actor): RestaurantProduct
    {
        $product->update([
            'status' => RestaurantProduct::STATUS_ACTIVE,
            'archived_at' => null,
            'updated_by' => $actor->id,
            'version' => $product->version + 1,
        ]);

        return $product->fresh();
    }

    /**
     * @param  array<int, string>  $modifierGroupIds
     */
    protected function syncModifierGroups(Business $business, RestaurantProduct $product, array $modifierGroupIds): void
    {
        $validIds = RestaurantModifierGroup::query()
            ->where('business_id', $business->id)
            ->where('status', '!=', RestaurantModifierGroup::STATUS_ARCHIVED)
            ->whereIn('id', $modifierGroupIds)
            ->pluck('id')
            ->all();

        $syncPayload = [];
        foreach (array_values($validIds) as $index => $groupId) {
            $syncPayload[$groupId] = [
                'business_id' => $business->id,
                'sort_order' => $index,
            ];
        }

        $product->modifierGroups()->sync($syncPayload);
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     */
    private function syncVariants(Business $business, RestaurantProduct $product, array $variants): void
    {
        $seenSkus = [];

        foreach (array_values($variants) as $index => $row) {
            $sku = strtoupper(trim((string) ($row['sku'] ?? '')));
            if ($sku === '') {
                throw ValidationException::withMessages(["variants.{$index}.sku" => 'Variant SKU is required.']);
            }

            if (in_array($sku, $seenSkus, true)) {
                throw ValidationException::withMessages(["variants.{$index}.sku" => "Duplicate variant SKU [{$sku}] in request."]);
            }
            $seenSkus[] = $sku;

            $existingId = ! empty($row['id']) ? (string) $row['id'] : null;
            $skuExists = RestaurantProductVariant::query()
                ->where('business_id', $business->id)
                ->where('product_id', '!=', $product->id)
                ->where('sku', $sku)
                ->exists();

            if ($skuExists || RestaurantProduct::query()->where('business_id', $business->id)->where('sku', $sku)->exists()) {
                throw ValidationException::withMessages(["variants.{$index}.sku" => "Variant SKU [{$sku}] is already in use."]);
            }

            $payload = [
                'business_id' => $business->id,
                'product_id' => $product->id,
                'name' => trim((string) ($row['name'] ?? 'Variant')),
                'sku' => $sku,
                'barcode' => isset($row['barcode']) && trim((string) $row['barcode']) !== '' ? trim((string) $row['barcode']) : null,
                'price_pence' => max(0, (int) ($row['price_pence'] ?? 0)),
                'is_available' => (bool) ($row['is_available'] ?? true),
                'is_default' => (bool) ($row['is_default'] ?? ($index === 0)),
                'sort_order' => $index + 1,
                'status' => $row['status'] ?? RestaurantProductVariant::STATUS_ACTIVE,
            ];

            $variant = RestaurantProductVariant::query()
                ->where('product_id', $product->id)
                ->where(function ($q) use ($existingId, $sku): void {
                    if ($existingId) {
                        $q->where('id', $existingId)->orWhere('sku', $sku);
                    } else {
                        $q->where('sku', $sku);
                    }
                })
                ->first();

            if ($variant) {
                $variant->update(array_merge($payload, ['version' => $variant->version + 1]));
                continue;
            }

            RestaurantProductVariant::query()->create(array_merge($payload, ['version' => 1]));
        }
    }
}
