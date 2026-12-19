<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * R056: Non-mutating coupon eligibility evaluator.
 * Never reserves or mutates redemption counters.
 */
class CouponEligibilityEvaluator
{
    public function __construct(
        private readonly CouponCodeNormalizer $normalizer,
        private readonly PromotionScheduleEvaluator $scheduleEvaluator,
        private readonly RecurringPromotionEvaluator $recurringEvaluator,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function evaluatePreview(int $businessId, string $rawCode, array $lines, array $rule, array $context = []): array
    {
        try {
            $normalizedCode = $this->normalizer->normalize($rawCode);
        } catch (InvalidArgumentException $e) {
            return $this->blocked('INVALID_CODE_FORMAT', $e->getMessage());
        }

        $coupon = DB::table('restaurant_coupons')
            ->where('business_id', $businessId)
            ->where('normalized_code', $normalizedCode)
            ->whereNull('deleted_at')
            ->first();

        if ($coupon === null) {
            return $this->blocked('COUPON_NOT_FOUND', 'Coupon code was not found.', ['normalized_code' => $normalizedCode]);
        }

        $allowDraftPreview = (bool) ($context['allow_draft_preview'] ?? true);
        if ($coupon->lifecycle_status !== 'published' && !($coupon->lifecycle_status === 'draft' && $allowDraftPreview)) {
            return $this->blocked('COUPON_LIFECYCLE_BLOCKED', 'Coupon is not active.', ['normalized_code' => $normalizedCode]);
        }

        if ($coupon->total_limit !== null) {
            $used = (int) $coupon->committed_count + (int) $coupon->reserved_count;
            if ((int) $coupon->total_limit === 0 || $used >= (int) $coupon->total_limit) {
                return $this->blocked('COUPON_QUOTA_EXHAUSTED', 'Coupon usage limit reached.', ['normalized_code' => $normalizedCode]);
            }
        }

        $customerId = isset($context['verified_customer_id']) ? (string) $context['verified_customer_id'] : null;
        if ((bool) $coupon->requires_verified_identity && ($customerId === null || $customerId === '')) {
            return $this->blocked('IDENTITY_UNVERIFIED', 'Verified customer identity is required.', ['normalized_code' => $normalizedCode]);
        }

        if ($coupon->per_customer_limit !== null && $customerId !== null && $customerId !== '') {
            $custQuota = DB::table('restaurant_coupon_customer_quotas')
                ->where('coupon_id', $coupon->id)
                ->where('customer_id', $customerId)
                ->first();
            $custUsed = $custQuota ? ((int) $custQuota->committed_count + (int) $custQuota->reserved_count) : 0;
            if ((int) $coupon->per_customer_limit === 0 || $custUsed >= (int) $coupon->per_customer_limit) {
                return $this->blocked('CUSTOMER_QUOTA_EXHAUSTED', 'Per-customer coupon limit reached.', ['normalized_code' => $normalizedCode]);
            }
        }

        if ((bool) $coupon->requires_first_order) {
            if ($customerId === null || $customerId === '') {
                return $this->blocked('IDENTITY_UNVERIFIED', 'Verified customer identity is required for first-order coupons.');
            }
            $orderHistoryAvailable = (bool) ($context['order_history_available'] ?? false);
            if (!$orderHistoryAvailable) {
                return $this->blocked('ORDER_HISTORY_UNAVAILABLE', 'Authoritative order history is unavailable.');
            }
            $priorCompletedOrders = (int) ($context['prior_completed_orders'] ?? 0);
            if ($priorCompletedOrders > 0) {
                return $this->blocked('NOT_FIRST_ORDER', 'Customer has prior completed orders.');
            }
            $existingClaim = DB::table('restaurant_first_order_claims')
                ->where('business_id', $businessId)
                ->where('customer_id', $customerId)
                ->whereIn('status', ['reserved', 'committed'])
                ->exists();
            if ($existingClaim) {
                return $this->blocked('FIRST_ORDER_ALREADY_CLAIMED', 'First-order entitlement is already claimed.');
            }
        }

        $scheduleMode = (string) ($rule['schedule']['schedule_mode'] ?? 'no_time_restriction');
        $promoResult = in_array($scheduleMode, ['daily', 'selected_weekdays', 'holiday_only'], true)
            ? $this->recurringEvaluator->evaluate($lines, $rule, $context)
            : $this->scheduleEvaluator->evaluate($lines, $rule, $context);

        return array_merge($promoResult, [
            'normalized_code' => $normalizedCode,
            'coupon_id' => $coupon->id,
            'preview_only' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function blocked(string $reasonCode, string $message, array $extra = []): array
    {
        return array_merge([
            'eligible' => false,
            'operational_eligible' => false,
            'reason_code' => $reasonCode,
            'message' => $message,
            'final_discount_pence' => 0,
            'preview_only' => true,
        ], $extra);
    }
}
