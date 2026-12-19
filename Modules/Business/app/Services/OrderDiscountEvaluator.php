<?php

namespace Modules\Business\Services;

use InvalidArgumentException;

class OrderDiscountEvaluator
{
    public const EVALUATOR_VERSION = '1.0.0';

    public function __construct(
        private readonly VATCalculationService $vatService,
    ) {}

    public function evaluate(array $campaign, array $lines): array
    {
        $caps = $campaign['caps'] ?? [];
        if (! empty($caps['max_discount_pence']) || ! empty($caps['max_discounted_quantity'])) {
            throw new InvalidArgumentException('UNSUPPORTED_CAPABILITY: Configurable discount caps belong to R053.');
        }

        $conditions = $campaign['conditions'] ?? [];
        $minSpend = $conditions['min_spend_pence'] ?? null;
        $maxSpend = $conditions['max_spend_pence'] ?? null;
        $minQty = $conditions['min_qty'] ?? null;
        $maxQty = $conditions['max_qty'] ?? null;

        if (($minSpend !== null && $minSpend < 0) || ($maxSpend !== null && $maxSpend < 0)) {
            throw new InvalidArgumentException('INVALID_SPEND_THRESHOLD: Spend thresholds cannot be negative.');
        }
        if ($minSpend !== null && $maxSpend !== null && $minSpend > $maxSpend) {
            throw new InvalidArgumentException('INVALID_SPEND_THRESHOLD: Minimum spend cannot exceed maximum spend.');
        }
        if (($minQty !== null && $minQty < 0) || ($maxQty !== null && $maxQty < 0)) {
            throw new InvalidArgumentException('INVALID_QUANTITY_THRESHOLD: Quantity thresholds cannot be negative.');
        }
        if ($minQty !== null && $maxQty !== null && $minQty > $maxQty) {
            throw new InvalidArgumentException('INVALID_QUANTITY_THRESHOLD: Minimum quantity cannot exceed maximum quantity.');
        }

        $reward = $campaign['rewards'] ?? [];
        $rewardType = $reward['type'] ?? '';
        if (! in_array($rewardType, ['percentage', 'fixed_order'], true)) {
            throw new InvalidArgumentException("UNSUPPORTED_REWARD_TYPE: '{$rewardType}' is not supported in R052.");
        }

        $excludedProductIds = array_map('strval', $campaign['targets']['excluded_product_ids'] ?? []);
        $qualifyingBasis = $conditions['qualifying_basis'] ?? 'entire_basket';

        $originalBasketPence = 0;
        $discountableAmountPence = 0;
        $totalUnits = 0;
        $eligibleUnits = 0;

        foreach ($lines as $line) {
            $basePence = $line['base_price_pence'] ?? null;
            if ($basePence === null || ! is_int($basePence)) {
                throw new InvalidArgumentException('MISSING_PRICE: Base price in integer pence is required.');
            }
            MoneyPence::assertSafePence($basePence);
            $qty = (int) ($line['quantity'] ?? 1);
            if ($qty < 1 || $qty > MoneyPence::MAX_QUANTITY) {
                throw new InvalidArgumentException('INVALID_QUANTITY');
            }

            $lineTotal = $basePence * $qty;
            foreach ($line['modifiers'] ?? [] as $mod) {
                $modUnit = (int) ($mod['unit_price_pence'] ?? 0);
                $modQty = (int) ($mod['quantity'] ?? 1);
                $scope = $mod['charge_scope'] ?? 'per_item';
                $lineTotal += ($scope === 'once_per_line') ? ($modUnit * $modQty) : ($modUnit * $modQty * $qty);
            }

            $originalBasketPence += $lineTotal;
            $totalUnits += $qty;

            $pid = (string) ($line['product_id'] ?? '');
            $isExcluded = ! empty($line['is_excluded']) || ($pid !== '' && in_array($pid, $excludedProductIds, true));
            if (! $isExcluded) {
                $discountableAmountPence += $lineTotal;
                $eligibleUnits += $qty;
            }
        }

        $qualifyingAmountPence = $qualifyingBasis === 'eligible_subtotal' ? $discountableAmountPence : $originalBasketPence;
        $qualifyingQty = $qualifyingBasis === 'eligible_subtotal' ? $eligibleUnits : $totalUnits;

        $failureReasons = [];
        if ($minSpend !== null && $qualifyingAmountPence < $minSpend) {
            $failureReasons[] = 'MIN_SPEND_NOT_MET';
        }
        if ($maxSpend !== null && $qualifyingAmountPence > $maxSpend) {
            $failureReasons[] = 'MAX_SPEND_EXCEEDED';
        }
        if ($minQty !== null && $qualifyingQty < $minQty) {
            $failureReasons[] = 'MIN_QTY_NOT_MET';
        }
        if ($maxQty !== null && $qualifyingQty > $maxQty) {
            $failureReasons[] = 'MAX_QTY_EXCEEDED';
        }

        $isEligible = count($failureReasons) === 0;
        $appliedDiscountPence = 0;

        if ($isEligible && $discountableAmountPence > 0) {
            if ($rewardType === 'percentage') {
                $bps = (int) ($reward['percentage_bps'] ?? 0);
                if ($bps < 0 || $bps > 10000) {
                    throw new InvalidArgumentException('INVALID_PERCENTAGE_BOUNDS');
                }
                $raw = $this->vatService->roundHalfUpDiv($discountableAmountPence * $bps, 10000);
                $appliedDiscountPence = min($discountableAmountPence, $raw);
            } else {
                $amt = (int) ($reward['amount_pence'] ?? 0);
                if ($amt < 0) {
                    throw new InvalidArgumentException('INVALID_FIXED_REWARD');
                }
                $appliedDiscountPence = min($discountableAmountPence, $amt);
            }
        }

        return [
            'evaluator_version' => self::EVALUATOR_VERSION,
            'is_eligible' => $isEligible,
            'failure_reasons' => $failureReasons,
            'original_basket_subtotal_pence' => $originalBasketPence,
            'qualifying_amount_pence' => $qualifyingAmountPence,
            'discountable_amount_pence' => $discountableAmountPence,
            'qualifying_quantity' => $qualifyingQty,
            'applied_discount_pence' => $appliedDiscountPence,
            'discounted_subtotal_pence' => $originalBasketPence - $appliedDiscountPence,
        ];
    }
}
