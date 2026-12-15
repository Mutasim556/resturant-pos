<?php

namespace Modules\Business\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantAvailabilityRule;
use Modules\Business\Models\RestaurantSoldOutEvent;

class AvailabilityService
{
    /**
     * Resolve operational availability for a target.
     *
     * @return array{
     *     available: bool,
     *     reason_code: string,
     *     reason_label: string,
     *     sold_out_event_id: ?string
     * }
     */
    public function resolveAvailability(
        Business $business,
        string $targetType,
        string $targetId,
        ?string $branchId = null,
        ?string $orderOrigin = null,
        ?string $fulfilmentMethod = null,
        ?CarbonInterface $at = null
    ): array {
        $evalAt = ($at ? CarbonImmutable::instance($at) : CarbonImmutable::now('UTC'))->setTimezone('UTC');

        // 1. Check active operational sold-out restriction
        $soldOut = RestaurantSoldOutEvent::query()
            ->where('business_id', $business->id)
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('is_sold_out', true)
            ->whereNull('restored_at')
            ->where(function ($q) use ($branchId): void {
                $q->whereNull('branch_id');
                if ($branchId !== null) {
                    $q->orWhere('branch_id', $branchId);
                }
            })
            ->latest('created_at')
            ->first();

        if ($soldOut) {
            return [
                'available' => false,
                'reason_code' => 'temporarily_sold_out',
                'reason_label' => $soldOut->reason ? "Sold Out ({$soldOut->reason})" : 'Temporarily Sold Out',
                'sold_out_event_id' => $soldOut->id,
            ];
        }

        // 2. Check published availability schedules/rules
        $rules = RestaurantAvailabilityRule::query()
            ->where('business_id', $business->id)
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('status', RestaurantAvailabilityRule::STATUS_PUBLISHED)
            ->where(function ($q) use ($branchId): void {
                $q->whereNull('branch_id');
                if ($branchId !== null) {
                    $q->orWhere('branch_id', $branchId);
                }
            })
            ->where(function ($q) use ($evalAt): void {
                $q->whereNull('effective_from')->orWhere('effective_from', '<=', $evalAt);
            })
            ->where(function ($q) use ($evalAt): void {
                $q->whereNull('effective_until')->orWhere('effective_until', '>', $evalAt);
            })
            ->get();

        foreach ($rules as $rule) {
            if (! $rule->is_available) {
                return [
                    'available' => false,
                    'reason_code' => 'manually_disabled',
                    'reason_label' => 'Disabled by Availability Rule',
                    'sold_out_event_id' => null,
                ];
            }

            if ($rule->start_time && $rule->end_time) {
                $localAt = $evalAt->setTimezone($rule->timezone ?: 'Europe/London');
                $currentHm = $localAt->format('H:i');
                $weekday = (int) $localAt->isoWeekday();

                if (is_array($rule->weekdays) && count($rule->weekdays) > 0 && ! in_array($weekday, $rule->weekdays, true)) {
                    return [
                        'available' => false,
                        'reason_code' => 'outside_selling_hours',
                        'reason_label' => 'Outside Scheduled Weekdays',
                        'sold_out_event_id' => null,
                    ];
                }

                $inWindow = $rule->start_time <= $rule->end_time
                    ? ($currentHm >= $rule->start_time && $currentHm < $rule->end_time)
                    : ($currentHm >= $rule->start_time || $currentHm < $rule->end_time);

                if (! $inWindow) {
                    return [
                        'available' => false,
                        'reason_code' => 'outside_selling_hours',
                        'reason_label' => "Outside Selling Hours ({$rule->start_time}–{$rule->end_time})",
                        'sold_out_event_id' => null,
                    ];
                }
            }
        }

        return [
            'available' => true,
            'reason_code' => 'available',
            'reason_label' => 'Available',
            'sold_out_event_id' => null,
        ];
    }

    public function markSoldOut(
        Business $business,
        User $actor,
        string $targetType,
        string $targetId,
        ?string $branchId = null,
        ?string $reason = null
    ): RestaurantSoldOutEvent {
        return DB::transaction(function () use ($business, $actor, $targetType, $targetId, $branchId, $reason): RestaurantSoldOutEvent {
            return RestaurantSoldOutEvent::query()->create([
                'business_id' => $business->id,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'branch_id' => $branchId ?: null,
                'is_sold_out' => true,
                'reason' => $reason ?: 'Sold out',
                'actor_id' => $actor->id,
            ]);
        });
    }

    public function restoreAvailability(
        Business $business,
        string $targetType,
        string $targetId,
        ?string $branchId = null
    ): void {
        RestaurantSoldOutEvent::query()
            ->where('business_id', $business->id)
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->whereNull('restored_at')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->update([
                'is_sold_out' => false,
                'restored_at' => now('UTC'),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRule(Business $business, User $actor, array $data): RestaurantAvailabilityRule
    {
        return RestaurantAvailabilityRule::query()->create([
            'business_id' => $business->id,
            'target_type' => $data['target_type'],
            'target_id' => $data['target_id'],
            'branch_id' => ! empty($data['branch_id']) ? $data['branch_id'] : null,
            'order_origin' => ! empty($data['order_origin']) ? $data['order_origin'] : null,
            'fulfilment_method' => ! empty($data['fulfilment_method']) ? $data['fulfilment_method'] : null,
            'is_available' => (bool) ($data['is_available'] ?? true),
            'weekdays' => $data['weekdays'] ?? null,
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'timezone' => 'Europe/London',
            'status' => $data['status'] ?? RestaurantAvailabilityRule::STATUS_PUBLISHED,
            'version' => 1,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
    }
}
