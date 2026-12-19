<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use InvalidArgumentException;

/**
 * R053: Maximum Discount Percentage, Monetary Caps, Quantity Caps & Deterministic Reward Limitation.
 *
 * Enforces:
 * - max_discount_pence: null (unlimited), 0 (zero reward), or >= 0 integer ceiling
 * - max_effective_percentage_bps: null (unlimited), 0..10000 integer ceiling (conservative floor)
 * - max_discounted_quantity: null (unlimited), 0 (zero reward), or >= 0 integer unit cap
 * - Deterministic unit selection: cheapest_first (default) or highest_price_first
 * - Non-negative financial safety invariant
 * - Explicit UNSUPPORTED_CAPABILITY rejection for R054+ features
 */
class PromotionCapEvaluator
{
    public const UNSUPPORTED_CAPABILITIES = [
        'schedule',
        'recurrence',
        'coupon',
        'stacking',
        'buy_x_get_y',
        'customer_condition',
        'channel_condition',
    ];

    public function __construct(
        private readonly VATCalculationService $vatCalculationService
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function evaluate(array $lines, array $rule, array $context = []): array
    {
        foreach (self::UNSUPPORTED_CAPABILITIES as $cap) {
            if (!empty($rule[$cap]) || !empty($context[$cap])) {
                return [
                    'eligible' => false,
                    'reason_code' => 'UNSUPPORTED_CAPABILITY',
                    'unsupported_capability' => $cap,
                    'raw_discount_pence' => 0,
                    'final_discount_pence' => 0,
                    'capped_by' => [],
                    'effective_percentage_bps' => 0,
                    'discounted_quantity' => 0,
                    'eligible_subtotal_pence' => 0,
                    'final_subtotal_pence' => 0,
                    'line_results' => [],
                ];
            }
        }

        $maxDiscountPence = $this->validateOptionalNonNegativeInt($rule['max_discount_pence'] ?? null, 'max_discount_pence');
        $maxEffectivePctBps = $this->validateOptionalBps($rule['max_effective_percentage_bps'] ?? null, 'max_effective_percentage_bps');
        $maxDiscountedQty = $this->validateOptionalNonNegativeInt($rule['max_discounted_quantity'] ?? null, 'max_discounted_quantity');
        $minSpendPence = $this->validateOptionalNonNegativeInt($rule['min_spend_pence'] ?? null, 'min_spend_pence');
        $maxSpendPence = $this->validateOptionalNonNegativeInt($rule['max_spend_pence'] ?? null, 'max_spend_pence');

        $qtyCapPolicy = (string) ($rule['quantity_cap_policy'] ?? 'cheapest_first');
        if (!in_array($qtyCapPolicy, ['cheapest_first', 'highest_price_first'], true)) {
            throw new InvalidArgumentException("Invalid quantity_cap_policy: {$qtyCapPolicy}");
        }

        $rewardType = (string) ($rule['reward_type'] ?? 'percentage');
        $rewardValue = (int) ($rule['reward_value'] ?? 0);
        if ($rewardValue < 0) {
            throw new InvalidArgumentException('reward_value must be non-negative.');
        }

        $eligibleSubtotalPence = 0;
        $totalSubtotalPence = 0;
        $expandedUnits = [];

        foreach ($lines as $idx => $line) {
            $lineId = (string) ($line['line_id'] ?? "line_{$idx}");
            $unitPrice = MoneyPence::assertSafePence((int) ($line['unit_price_pence'] ?? 0));
            $quantity = (int) ($line['quantity'] ?? 0);
            if ($quantity < 0) {
                throw new InvalidArgumentException("Line {$lineId} quantity must be non-negative.");
            }

            $lineTotal = $unitPrice * $quantity;
            $totalSubtotalPence += $lineTotal;

            $isEligible = (bool) ($line['eligible'] ?? true);
            if ($isEligible && $quantity > 0) {
                $eligibleSubtotalPence += $lineTotal;
                for ($u = 0; $u < $quantity; $u++) {
                    $unitRawDiscount = $this->computeUnitRawDiscount($unitPrice, $rewardType, $rewardValue);
                    $expandedUnits[] = [
                        'line_id' => $lineId,
                        'unit_price_pence' => $unitPrice,
                        'raw_discount_pence' => $unitRawDiscount,
                    ];
                }
            }
        }

        // Check spend thresholds if provided
        if ($minSpendPence !== null && $eligibleSubtotalPence < $minSpendPence) {
            return $this->ineligibleResult('BELOW_MIN_SPEND', $eligibleSubtotalPence, $totalSubtotalPence);
        }
        if ($maxSpendPence !== null && $eligibleSubtotalPence > $maxSpendPence) {
            return $this->ineligibleResult('ABOVE_MAX_SPEND', $eligibleSubtotalPence, $totalSubtotalPence);
        }

        // Sort units deterministically for quantity cap
        usort($expandedUnits, static function (array $a, array $b) use ($qtyCapPolicy): int {
            if ($a['unit_price_pence'] !== $b['unit_price_pence']) {
                return $qtyCapPolicy === 'cheapest_first'
                    ? $a['unit_price_pence'] <=> $b['unit_price_pence']
                    : $b['unit_price_pence'] <=> $a['unit_price_pence'];
            }

            return strcmp($a['line_id'], $b['line_id']);
        });

        $rawDiscountPence = 0;
        foreach ($expandedUnits as $unit) {
            $rawDiscountPence += $unit['raw_discount_pence'];
        }

        $cappedBy = [];
        $afterQtyCapDiscount = 0;
        $discountedQty = 0;

        if ($maxDiscountedQty === 0) {
            $cappedBy[] = 'max_discounted_quantity';
        } elseif ($maxDiscountedQty !== null && count($expandedUnits) > $maxDiscountedQty) {
            $cappedBy[] = 'max_discounted_quantity';
            $selected = array_slice($expandedUnits, 0, $maxDiscountedQty);
            foreach ($selected as $unit) {
                $afterQtyCapDiscount += $unit['raw_discount_pence'];
            }
            $discountedQty = count($selected);
        } else {
            $afterQtyCapDiscount = $rawDiscountPence;
            $discountedQty = count($expandedUnits);
        }

        $finalDiscount = $afterQtyCapDiscount;

        // Percentage ceiling (conservative floor so ceiling is never exceeded)
        if ($maxEffectivePctBps !== null) {
            $maxPctDiscount = intdiv($eligibleSubtotalPence * $maxEffectivePctBps, 10000);
            if ($finalDiscount > $maxPctDiscount || ($maxEffectivePctBps === 0 && $afterQtyCapDiscount > 0)) {
                $finalDiscount = $maxPctDiscount;
                $cappedBy[] = 'max_effective_percentage_bps';
            } elseif ($maxEffectivePctBps === 0 && $rawDiscountPence > 0 && !in_array('max_effective_percentage_bps', $cappedBy, true)) {
                $cappedBy[] = 'max_effective_percentage_bps';
            }
        }

        // Monetary cap
        if ($maxDiscountPence !== null) {
            if ($finalDiscount > $maxDiscountPence || ($maxDiscountPence === 0 && $afterQtyCapDiscount > 0)) {
                $finalDiscount = $maxDiscountPence;
                $cappedBy[] = 'max_discount_pence';
            } elseif ($maxDiscountPence === 0 && $rawDiscountPence > 0 && !in_array('max_discount_pence', $cappedBy, true)) {
                $cappedBy[] = 'max_discount_pence';
            }
        }

        // Non-negative financial safety invariant
        $finalDiscount = max(0, min($finalDiscount, $eligibleSubtotalPence));
        $effectivePctBps = $eligibleSubtotalPence > 0
            ? intdiv($finalDiscount * 10000, $eligibleSubtotalPence)
            : 0;

        return [
            'eligible' => true,
            'reason_code' => 'APPLIED',
            'raw_discount_pence' => $rawDiscountPence,
            'final_discount_pence' => $finalDiscount,
            'capped_by' => array_values(array_unique($cappedBy)),
            'effective_percentage_bps' => $effectivePctBps,
            'discounted_quantity' => $finalDiscount === 0 ? 0 : $discountedQty,
            'eligible_subtotal_pence' => $eligibleSubtotalPence,
            'final_subtotal_pence' => $totalSubtotalPence - $finalDiscount,
        ];
    }

    private function computeUnitRawDiscount(int $unitPrice, string $rewardType, int $rewardValue): int
    {
        if ($rewardType === 'percentage') {
            return $this->vatCalculationService->roundHalfUpDiv($unitPrice * $rewardValue, 10000);
        }
        if ($rewardType === 'fixed_amount') {
            return min($unitPrice, $rewardValue);
        }

        throw new InvalidArgumentException("Unsupported reward_type: {$rewardType}");
    }

    private function validateOptionalNonNegativeInt(mixed $value, string $field): ?int
    {
        if ($value === null) {
            return null;
        }
        if (!is_int($value) || $value < 0) {
            throw new InvalidArgumentException("{$field} must be null or a non-negative integer.");
        }

        return $value;
    }

    private function validateOptionalBps(mixed $value, string $field): ?int
    {
        if ($value === null) {
            return null;
        }
        if (!is_int($value) || $value < 0 || $value > 10000) {
            throw new InvalidArgumentException("{$field} must be null or an integer between 0 and 10000.");
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function ineligibleResult(string $reasonCode, int $eligibleSubtotalPence, int $totalSubtotalPence): array
    {
        return [
            'eligible' => false,
            'reason_code' => $reasonCode,
            'raw_discount_pence' => 0,
            'final_discount_pence' => 0,
            'capped_by' => [],
            'effective_percentage_bps' => 0,
            'discounted_quantity' => 0,
            'eligible_subtotal_pence' => $eligibleSubtotalPence,
            'final_subtotal_pence' => $totalSubtotalPence,
        ];
    }
}
