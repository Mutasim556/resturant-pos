<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use InvalidArgumentException;

/**
 * R057: Deterministic Buy X Get Y (BOGO, Free, Percentage, Fixed, Cheapest Eligible) Evaluator.
 * Guarantees no unit is double-counted across qualifying and reward roles.
 */
class BuyXGetYRewardEvaluator
{
    public function __construct(
        private readonly VATCalculationService $vatCalculationService
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $rule
     * @return array<string, mixed>
     */
    public function evaluate(array $lines, array $rule): array
    {
        $buyQty = (int) ($rule['buy_quantity'] ?? 0);
        $getQty = (int) ($rule['get_quantity'] ?? 0);
        if ($buyQty <= 0 || $getQty <= 0) {
            throw new InvalidArgumentException('buy_quantity and get_quantity must be positive integers.');
        }

        $maxApps = $rule['max_applications'] ?? null;
        if ($maxApps !== null && (!is_int($maxApps) || $maxApps < 0)) {
            throw new InvalidArgumentException('max_applications must be null or a non-negative integer.');
        }

        $qualifyingIds = array_map('strval', (array) ($rule['qualifying_product_ids'] ?? []));
        $rewardIds = array_map('strval', (array) ($rule['reward_product_ids'] ?? []));
        if ($qualifyingIds === [] || $rewardIds === []) {
            throw new InvalidArgumentException('qualifying_product_ids and reward_product_ids cannot be empty.');
        }

        $excludedIds = array_map('strval', (array) ($rule['excluded_product_ids'] ?? []));
        $includeExtras = (bool) ($rule['include_paid_extras'] ?? false);
        $rewardType = (string) ($rule['reward_type'] ?? 'free'); // free | percentage | fixed_per_unit
        $rewardValue = (int) ($rule['reward_value'] ?? 0);
        $maxDiscountPence = $rule['max_discount_pence'] ?? null;

        $units = [];
        $totalSubtotal = 0;

        foreach ($lines as $idx => $line) {
            $lineId = (string) ($line['line_id'] ?? "line_{$idx}");
            $productId = (string) ($line['product_id'] ?? $lineId);
            $qty = (int) ($line['quantity'] ?? 0);
            $basePrice = MoneyPence::assertSafePence((int) ($line['base_price_pence'] ?? $line['unit_price_pence'] ?? 0));
            $extrasPrice = MoneyPence::assertSafePence((int) ($line['extras_price_pence'] ?? 0));
            $unitTotal = $basePrice + $extrasPrice;
            $totalSubtotal += $unitTotal * $qty;

            if (!empty($line['is_combo_component']) || $qty <= 0 || in_array($productId, $excludedIds, true)) {
                continue;
            }

            $eligibleContribution = $includeExtras ? $unitTotal : $basePrice;
            $inQual = in_array($productId, $qualifyingIds, true);
            $inRew = in_array($productId, $rewardIds, true);

            if (!$inQual && !$inRew) {
                continue;
            }

            for ($u = 0; $u < $qty; $u++) {
                $units[] = [
                    'unit_id' => "{$lineId}#{$u}",
                    'line_id' => $lineId,
                    'product_id' => $productId,
                    'eligible_price_pence' => $eligibleContribution,
                    'in_qual' => $inQual,
                    'in_rew' => $inRew,
                ];
            }
        }

        if ($maxApps === 0) {
            return $this->noReward('MAX_APPLICATIONS_ZERO', $totalSubtotal);
        }

        // Deterministic sort: cheapest eligible_price_pence first, then unit_id
        usort($units, static function (array $a, array $b): int {
            if ($a['eligible_price_pence'] !== $b['eligible_price_pence']) {
                return $a['eligible_price_pence'] <=> $b['eligible_price_pence'];
            }

            return strcmp($a['unit_id'], $b['unit_id']);
        });

        $qualOnly = array_values(array_filter($units, static fn (array $u) => $u['in_qual'] && !$u['in_rew']));
        $rewOnly = array_values(array_filter($units, static fn (array $u) => !$u['in_qual'] && $u['in_rew']));
        $overlap = array_values(array_filter($units, static fn (array $u) => $u['in_qual'] && $u['in_rew']));

        $totalQualCapable = count($qualOnly) + count($overlap);
        $totalRewCapable = count($rewOnly) + count($overlap);

        // Find maximum feasible applications k where:
        // k * Y <= totalRewCapable, k * X <= totalQualCapable, and k * (X + Y) <= total unique units
        $maxPossibleByTotal = intdiv(count($units), $buyQty + $getQty);
        $maxPossibleByQual = intdiv($totalQualCapable, $buyQty);
        $maxPossibleByRew = intdiv($totalRewCapable, $getQty);

        $applications = min($maxPossibleByTotal, $maxPossibleByQual, $maxPossibleByRew);
        if ($maxApps !== null) {
            $applications = min($applications, $maxApps);
        }

        if ($applications <= 0) {
            if ($totalQualCapable >= $buyQty && $totalRewCapable < $getQty) {
                return $this->noReward('REWARD_SELECTION_REQUIRED', $totalSubtotal);
            }

            return $this->noReward('INCOMPLETE_QUALIFYING_GROUP', $totalSubtotal);
        }

        $neededQual = $applications * $buyQty;
        $neededRew = $applications * $getQty;

        // Assign reward units: prefer rewOnly first (cheapest), then overlap (cheapest)
        // while ensuring enough units remain for qualifying!
        $assignedReward = [];
        $assignedQual = [];
        $usedUnitIds = [];

        foreach ($rewOnly as $u) {
            if (count($assignedReward) >= $neededRew) {
                break;
            }
            $assignedReward[] = $u;
            $usedUnitIds[$u['unit_id']] = true;
        }

        foreach ($overlap as $u) {
            if (count($assignedReward) >= $neededRew) {
                break;
            }
            $assignedReward[] = $u;
            $usedUnitIds[$u['unit_id']] = true;
        }

        // Assign qualifying units from qualOnly first, then remaining overlap
        foreach ($qualOnly as $u) {
            if (count($assignedQual) >= $neededQual) {
                break;
            }
            $assignedQual[] = $u;
            $usedUnitIds[$u['unit_id']] = true;
        }

        foreach ($overlap as $u) {
            if (count($assignedQual) >= $neededQual) {
                break;
            }
            if (!isset($usedUnitIds[$u['unit_id']])) {
                $assignedQual[] = $u;
                $usedUnitIds[$u['unit_id']] = true;
            }
        }

        $rawDiscount = 0;
        foreach ($assignedReward as $u) {
            $price = $u['eligible_price_pence'];
            if ($rewardType === 'free') {
                $rawDiscount += $price;
            } elseif ($rewardType === 'percentage') {
                $rawDiscount += $this->vatCalculationService->roundHalfUpDiv($price * $rewardValue, 10000);
            } elseif ($rewardType === 'fixed_per_unit') {
                $rawDiscount += min($price, $rewardValue);
            } else {
                throw new InvalidArgumentException("Unsupported reward_type: {$rewardType}");
            }
        }

        $finalDiscount = $rawDiscount;
        $cappedBy = [];
        if ($maxDiscountPence !== null && $finalDiscount > $maxDiscountPence) {
            $finalDiscount = max(0, (int) $maxDiscountPence);
            $cappedBy[] = 'max_discount_pence';
        }

        $finalDiscount = max(0, min($finalDiscount, $totalSubtotal));

        return [
            'eligible' => true,
            'reason_code' => 'APPLIED',
            'applications' => $applications,
            'qualifying_units_count' => count($assignedQual),
            'rewarded_units_count' => count($assignedReward),
            'raw_discount_pence' => $rawDiscount,
            'final_discount_pence' => $finalDiscount,
            'capped_by' => $cappedBy,
            'original_subtotal_pence' => $totalSubtotal,
            'final_subtotal_pence' => $totalSubtotal - $finalDiscount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function noReward(string $reasonCode, int $totalSubtotal): array
    {
        return [
            'eligible' => false,
            'reason_code' => $reasonCode,
            'applications' => 0,
            'qualifying_units_count' => 0,
            'rewarded_units_count' => 0,
            'raw_discount_pence' => 0,
            'final_discount_pence' => 0,
            'capped_by' => [],
            'original_subtotal_pence' => $totalSubtotal,
            'final_subtotal_pence' => $totalSubtotal,
        ];
    }
}
