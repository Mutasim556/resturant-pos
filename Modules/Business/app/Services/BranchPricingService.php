<?php

namespace Modules\Business\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantCombo;
use Modules\Business\Models\RestaurantComboServingSize;
use Modules\Business\Models\RestaurantModifierOption;
use Modules\Business\Models\RestaurantPriceEntry;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantProductVariant;

class BranchPricingService
{
    /**
     * Authoritative deterministic price resolution:
     * 1. Branch + Channel override
     * 2. Channel-wide override (all branches)
     * 3. Branch-wide override (all channels)
     * 4. Catalogue base price
     *
     * @return array{
     *     amount_pence: int,
     *     currency_code: string,
     *     source: string,
     *     scope: string,
     *     price_entry_id: ?string,
     *     version: int,
     *     fallback_path: array<int, string>
     * }
     */
    public function resolvePrice(
        Business $business,
        string $targetType,
        string $targetId,
        ?string $branchId = null,
        ?string $orderOrigin = null,
        ?string $fulfilmentMethod = null,
        ?CarbonInterface $at = null
    ): array {
        $evalAt = ($at ? CarbonImmutable::instance($at) : CarbonImmutable::now('UTC'))->setTimezone('UTC');
        $fallbackPath = [];

        $candidates = RestaurantPriceEntry::query()
            ->where('business_id', $business->id)
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('status', RestaurantPriceEntry::STATUS_PUBLISHED)
            ->where(function ($q) use ($evalAt): void {
                $q->whereNull('effective_from')->orWhere('effective_from', '<=', $evalAt);
            })
            ->where(function ($q) use ($evalAt): void {
                $q->whereNull('effective_until')->orWhere('effective_until', '>', $evalAt);
            })
            ->orderByDesc('version')
            ->get();

        // 1. Branch + Channel
        if ($branchId !== null && ($orderOrigin !== null || $fulfilmentMethod !== null)) {
            $fallbackPath[] = 'branch_and_channel';
            $match = $candidates->first(fn ($e) => $e->branch_id === $branchId
                && ($orderOrigin === null || $e->order_origin === $orderOrigin)
                && ($fulfilmentMethod === null || $e->fulfilment_method === $fulfilmentMethod)
                && ($e->order_origin !== null || $e->fulfilment_method !== null));
            if ($match) {
                return [
                    'amount_pence' => (int) $match->price_pence,
                    'currency_code' => $match->currency_code,
                    'source' => 'branch_and_channel',
                    'scope' => "Branch + Channel",
                    'price_entry_id' => $match->id,
                    'version' => (int) $match->version,
                    'fallback_path' => $fallbackPath,
                ];
            }
        }

        // 2. Channel-wide
        if ($orderOrigin !== null || $fulfilmentMethod !== null) {
            $fallbackPath[] = 'channel_wide';
            $match = $candidates->first(fn ($e) => $e->branch_id === null
                && ($orderOrigin === null || $e->order_origin === $orderOrigin)
                && ($fulfilmentMethod === null || $e->fulfilment_method === $fulfilmentMethod)
                && ($e->order_origin !== null || $e->fulfilment_method !== null));
            if ($match) {
                return [
                    'amount_pence' => (int) $match->price_pence,
                    'currency_code' => $match->currency_code,
                    'source' => 'channel_wide',
                    'scope' => 'Channel-wide',
                    'price_entry_id' => $match->id,
                    'version' => (int) $match->version,
                    'fallback_path' => $fallbackPath,
                ];
            }
        }

        // 3. Branch-wide
        if ($branchId !== null) {
            $fallbackPath[] = 'branch_wide';
            $match = $candidates->first(fn ($e) => $e->branch_id === $branchId
                && $e->order_origin === null
                && $e->fulfilment_method === null);
            if ($match) {
                return [
                    'amount_pence' => (int) $match->price_pence,
                    'currency_code' => $match->currency_code,
                    'source' => 'branch_wide',
                    'scope' => 'Branch-wide',
                    'price_entry_id' => $match->id,
                    'version' => (int) $match->version,
                    'fallback_path' => $fallbackPath,
                ];
            }
        }

        // 4. Catalogue base price
        $fallbackPath[] = 'catalogue_base';
        $basePence = $this->resolveCatalogueBasePence($business, $targetType, $targetId);

        return [
            'amount_pence' => $basePence,
            'currency_code' => 'GBP',
            'source' => 'catalogue_base',
            'scope' => 'Catalogue Base',
            'price_entry_id' => null,
            'version' => 1,
            'fallback_path' => $fallbackPath,
        ];
    }

    public function resolveCatalogueBasePence(Business $business, string $targetType, string $targetId): int
    {
        return match ($targetType) {
            'product' => (int) (RestaurantProduct::query()->where('business_id', $business->id)->where('id', $targetId)->value('base_price_pence') ?? 0),
            'variant' => (int) (RestaurantProductVariant::query()->where('business_id', $business->id)->where('id', $targetId)->value('price_pence') ?? 0),
            'modifier_option' => (int) (RestaurantModifierOption::query()->where('business_id', $business->id)->where('id', $targetId)->value('price_pence') ?? 0),
            'combo' => (int) (RestaurantCombo::query()->where('business_id', $business->id)->where('id', $targetId)->value('price_pence') ?? 0),
            'serving_size' => (int) (RestaurantComboServingSize::query()->where('business_id', $business->id)->where('id', $targetId)->value('price_pence') ?? 0),
            default => 0,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEntry(Business $business, User $actor, array $data): RestaurantPriceEntry
    {
        return DB::transaction(function () use ($business, $actor, $data): RestaurantPriceEntry {
            if (! empty($data['branch_id'])) {
                $branchExists = Branch::query()
                    ->where('id', $data['branch_id'])
                    ->where('business_id', $business->id)
                    ->exists();
                if (! $branchExists) {
                    throw ValidationException::withMessages(['branch_id' => 'Selected branch does not belong to this business.']);
                }
            }

            $effectiveFrom = ! empty($data['effective_from']) ? CarbonImmutable::parse((string) $data['effective_from'])->setTimezone('UTC') : null;
            $effectiveUntil = ! empty($data['effective_until']) ? CarbonImmutable::parse((string) $data['effective_until'])->setTimezone('UTC') : null;

            if ($effectiveFrom && $effectiveUntil && $effectiveUntil->lte($effectiveFrom)) {
                throw ValidationException::withMessages(['effective_until' => 'Effective until must be after effective from.']);
            }

            $status = $data['status'] ?? RestaurantPriceEntry::STATUS_PUBLISHED;

            return RestaurantPriceEntry::query()->create([
                'business_id' => $business->id,
                'target_type' => $data['target_type'],
                'target_id' => $data['target_id'],
                'branch_id' => ! empty($data['branch_id']) ? $data['branch_id'] : null,
                'order_origin' => ! empty($data['order_origin']) ? $data['order_origin'] : null,
                'fulfilment_method' => ! empty($data['fulfilment_method']) ? $data['fulfilment_method'] : null,
                'price_pence' => max(0, (int) $data['price_pence']),
                'currency_code' => 'GBP',
                'effective_from' => $effectiveFrom,
                'effective_until' => $effectiveUntil,
                'reason' => $data['reason'] ?? null,
                'status' => $status,
                'version' => 1,
                'published_at' => $status === RestaurantPriceEntry::STATUS_PUBLISHED ? now('UTC') : null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEntry(RestaurantPriceEntry $entry, User $actor, array $data): RestaurantPriceEntry
    {
        return DB::transaction(function () use ($entry, $actor, $data): RestaurantPriceEntry {
            $locked = RestaurantPriceEntry::query()->where('id', $entry->id)->lockForUpdate()->firstOrFail();

            $expectedVersion = (int) ($data['version'] ?? $locked->version);
            if ($expectedVersion !== (int) $locked->version) {
                throw ValidationException::withMessages(['version' => 'Price entry was modified by another user. Please refresh.']);
            }

            // Immutable published price: create a successor version and mark old as superseded/withdrawn
            if ($locked->status === RestaurantPriceEntry::STATUS_PUBLISHED) {
                $locked->update([
                    'status' => RestaurantPriceEntry::STATUS_WITHDRAWN,
                    'updated_by' => $actor->id,
                ]);

                return $this->createEntry($locked->business, $actor, [
                    'target_type' => $locked->target_type,
                    'target_id' => $locked->target_id,
                    'branch_id' => array_key_exists('branch_id', $data) ? $data['branch_id'] : $locked->branch_id,
                    'order_origin' => array_key_exists('order_origin', $data) ? $data['order_origin'] : $locked->order_origin,
                    'fulfilment_method' => array_key_exists('fulfilment_method', $data) ? $data['fulfilment_method'] : $locked->fulfilment_method,
                    'price_pence' => $data['price_pence'] ?? $locked->price_pence,
                    'effective_from' => array_key_exists('effective_from', $data) ? $data['effective_from'] : $locked->effective_from,
                    'effective_until' => array_key_exists('effective_until', $data) ? $data['effective_until'] : $locked->effective_until,
                    'reason' => $data['reason'] ?? $locked->reason,
                    'status' => $data['status'] ?? RestaurantPriceEntry::STATUS_PUBLISHED,
                ]);
            }

            $locked->update([
                'price_pence' => array_key_exists('price_pence', $data) ? max(0, (int) $data['price_pence']) : $locked->price_pence,
                'reason' => $data['reason'] ?? $locked->reason,
                'status' => $data['status'] ?? $locked->status,
                'published_at' => ($data['status'] ?? $locked->status) === RestaurantPriceEntry::STATUS_PUBLISHED ? now('UTC') : $locked->published_at,
                'updated_by' => $actor->id,
                'version' => $locked->version + 1,
            ]);

            return $locked->fresh();
        });
    }

    public function withdrawEntry(RestaurantPriceEntry $entry, User $actor): RestaurantPriceEntry
    {
        $entry->update([
            'status' => RestaurantPriceEntry::STATUS_WITHDRAWN,
            'updated_by' => $actor->id,
            'version' => $entry->version + 1,
        ]);

        return $entry->fresh();
    }
}
