<?php

namespace Modules\Business\Services;

use InvalidArgumentException;

class ProductDiscountEvaluator
{
    public const EVALUATOR_VERSION = '1.0.0';

    public function __construct(
        private readonly VATCalculationService $vatService,
    ) {}

    /**
     * Evaluate a single R050 product/variant discount campaign against a basket of lines.
     *
     * @param  array{
     *   campaign_code?: string,
     *   version_number?: int,
     *   targets: array{
     *     product_ids?: array<int, int|string>,
     *     variant_ids?: array<int, int|string>,
     *     excluded_variant_ids?: array<int, int|string>,
     *     mode?: string
     *   },
     *   modifier_policy?: string,
     *   included_modifier_names?: array<int, string>,
     *   excluded_modifier_names?: array<int, string>,
     *   rewards: array{type: string, percentage_bps?: int, amount_pence?: int},
     *   conditions?: array<string, mixed>,
     *   caps?: array<string, mixed>
     * }  $campaign
     * @param  array<int, array{
     *   line_id?: string,
     *   product_id: int|string,
     *   variant_id?: int|string|null,
     *   base_price_pence: int|null,
     *   quantity: int,
     *   modifiers?: array<int, array{name: string, unit_price_pence: int, quantity: int, charge_scope?: string}>
     * }>  $lines
     */
    public function evaluate(array $campaign, array $lines): array
    {
        // Reject unsupported future capabilities (R051-R057)
        $conditions = $campaign['conditions'] ?? [];
        $caps = $campaign['caps'] ?? [];
        if (! empty($conditions['min_spend_pence']) || ! empty($conditions['max_spend_pence']) || ! empty($caps['max_discount_pence'])) {
            throw new InvalidArgumentException('UNSUPPORTED_CAPABILITY: Spend thresholds and configurable caps belong to R052/R053.');
        }

        $reward = $campaign['rewards'] ?? [];
        $rewardType = $reward['type'] ?? '';
        if (! in_array($rewardType, ['percentage', 'fixed_amount'], true)) {
            throw new InvalidArgumentException("UNSUPPORTED_REWARD_TYPE: '{$rewardType}' is not supported in R050.");
        }

        if ($rewardType === 'percentage') {
            $bps = $reward['percentage_bps'] ?? null;
            if (! is_int($bps) || $bps < 0 || $bps > 10000) {
                throw new InvalidArgumentException('INVALID_PERCENTAGE_BOUNDS: Percentage must be 0..10000 basis points.');
            }
        } else {
            $amt = $reward['amount_pence'] ?? null;
            if (! is_int($amt) || $amt < 0 || $amt > MoneyPence::MAX_SAFE_PENCE) {
                throw new InvalidArgumentException('INVALID_FIXED_REWARD: Fixed amount must be non-negative integer pence.');
            }
        }

        $targets = $campaign['targets'] ?? [];
        $productIds = array_map('strval', $targets['product_ids'] ?? []);
        $variantIds = array_map('strval', $targets['variant_ids'] ?? []);
        $excludedVariantIds = array_map('strval', $targets['excluded_variant_ids'] ?? []);
        $modifierPolicy = $campaign['modifier_policy'] ?? 'base_only';
        $includedMods = $campaign['included_modifier_names'] ?? [];
        $excludedMods = $campaign['excluded_modifier_names'] ?? [];

        $evaluatedLines = [];
        $totalOriginalPence = 0;
        $totalDiscountPence = 0;

        foreach ($lines as $idx => $line) {
            $basePence = $line['base_price_pence'] ?? null;
            if ($basePence === null || ! is_int($basePence)) {
                throw new InvalidArgumentException('MISSING_PRICE: Base price in integer pence is required.');
            }
            MoneyPence::assertSafePence($basePence);

            $qty = (int) ($line['quantity'] ?? 1);
            if ($qty < 1 || $qty > MoneyPence::MAX_QUANTITY) {
                throw new InvalidArgumentException('INVALID_QUANTITY: Quantity must be positive integer.');
            }

            $pid = (string) ($line['product_id'] ?? '');
            $vid = isset($line['variant_id']) && $line['variant_id'] !== null ? (string) $line['variant_id'] : null;

            $isExcluded = $vid !== null && in_array($vid, $excludedVariantIds, true);
            $matchesProduct = $pid !== '' && in_array($pid, $productIds, true);
            $matchesVariant = $vid !== null && in_array($vid, $variantIds, true);
            $isEligible = ! $isExcluded && ($matchesProduct || $matchesVariant);

            $baseLinePence = $basePence * $qty;
            $eligibleModPence = 0;
            $ineligibleModPence = 0;

            foreach ($line['modifiers'] ?? [] as $mod) {
                $modUnit = (int) ($mod['unit_price_pence'] ?? 0);
                $modQty = (int) ($mod['quantity'] ?? 1);
                $scope = $mod['charge_scope'] ?? 'per_item';
                $modLinePence = $scope === 'once_per_line' ? ($modUnit * $modQty) : ($modUnit * $modQty * $qty);
                $modName = (string) ($mod['name'] ?? '');

                $modEligible = match ($modifierPolicy) {
                    'include_all_paid' => true,
                    'include_selected' => in_array($modName, $includedMods, true),
                    'exclude_selected' => ! in_array($modName, $excludedMods, true),
                    default => false, // base_only
                };

                if ($isEligible && $modEligible) {
                    $eligibleModPence += $modLinePence;
                } else {
                    $ineligibleModPence += $modLinePence;
                }
            }

            $originalLinePence = $baseLinePence + $eligibleModPence + $ineligibleModPence;
            $eligibleLinePence = $isEligible ? ($baseLinePence + $eligibleModPence) : 0;

            $rawDiscountPence = 0;
            if ($isEligible && $eligibleLinePence > 0) {
                if ($rewardType === 'percentage') {
                    $rawDiscountPence = $this->vatService->roundHalfUpDiv($eligibleLinePence * $reward['percentage_bps'], 10000);
                } else {
                    $rawDiscountPence = $reward['amount_pence'] * $qty;
                }
            }

            // Non-negative line total invariant
            $appliedDiscountPence = min($eligibleLinePence, $rawDiscountPence);
            $discountedLinePence = $originalLinePence - $appliedDiscountPence;

            $totalOriginalPence += $originalLinePence;
            $totalDiscountPence += $appliedDiscountPence;

            $evaluatedLines[] = [
                'line_id' => $line['line_id'] ?? ('line-' . ($idx + 1)),
                'is_eligible' => $isEligible,
                'original_line_pence' => $originalLinePence,
                'eligible_line_pence' => $eligibleLinePence,
                'applied_discount_pence' => $appliedDiscountPence,
                'discounted_line_pence' => $discountedLinePence,
            ];
        }

        return [
            'evaluator_version' => self::EVALUATOR_VERSION,
            'original_subtotal_pence' => $totalOriginalPence,
            'total_discount_pence' => $totalDiscountPence,
            'discounted_subtotal_pence' => $totalOriginalPence - $totalDiscountPence,
            'lines' => $evaluatedLines,
        ];
    }
}
