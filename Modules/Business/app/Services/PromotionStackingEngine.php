<?php

namespace Modules\Business\Services;

use InvalidArgumentException;

class PromotionStackingEngine
{
    public const POLICY_NON_STACKABLE = 'NON_STACKABLE';
    public const POLICY_STACKABLE = 'STACKABLE';
    public const POLICY_EXCLUSIVE = 'EXCLUSIVE';

    public const BASIS_ORIGINAL_ELIGIBLE = 'ORIGINAL_ELIGIBLE';
    public const BASIS_REMAINING_ELIGIBLE = 'REMAINING_ELIGIBLE';

    public const MAX_CANDIDATE_POOL = 20;
    public const MAX_COMBINATION_SIZE = 5;

    public function __construct(
        private readonly PricingContractEngine $pricingEngine,
    ) {}

    /**
     * Evaluate promotion stacking and precedence deterministically in integer pence.
     *
     * @param  array<string, mixed>  $basketRequest  Input compatible with PricingContractEngine::calculate()
     * @param  array<int, array<string, mixed>>  $promotions  Candidate promotion definitions
     * @param  array<string, mixed>  $context  branch_id, channel, fulfilment_type, coupon_codes, at_utc, include_draft_previews
     * @return array<string, mixed>
     */
    public function evaluate(array $basketRequest, array $promotions, array $context = []): array
    {
        $basePricing = $this->pricingEngine->calculate($basketRequest);
        $lines = $this->enrichLinesWithEligibility($basketRequest['lines'] ?? [], $basePricing['lines'] ?? []);
        $originalSubtotalPence = (int) $basePricing['basket_subtotal_pence'];

        $couponCodes = array_values(array_unique(array_map(
            static fn ($c) => strtoupper(trim((string) $c)),
            array_filter($context['coupon_codes'] ?? [], static fn ($c) => trim((string) $c) !== '')
        )));

        $eligible = [];
        $rejected = [];

        foreach ($promotions as $rawPromo) {
            $promo = $this->normalizePromotion($rawPromo);
            $rejection = $this->checkEligibility($promo, $lines, $originalSubtotalPence, $couponCodes, $context);
            if ($rejection !== null) {
                $rejected[] = [
                    'promotion_id' => $promo['id'],
                    'promotion_uid' => $promo['promotion_uid'],
                    'code' => $promo['code'],
                    'name' => $promo['name'],
                    'reason_code' => $rejection['code'],
                    'reason' => $rejection['message'],
                ];
                continue;
            }
            $eligible[] = $promo;
        }

        if (count($eligible) > self::MAX_CANDIDATE_POOL) {
            throw new InvalidArgumentException(
                'COMBINATION_POOL_EXCEEDED: Eligible promotion count (' . count($eligible) . ') exceeds maximum safe bound (' . self::MAX_CANDIDATE_POOL . ').'
            );
        }

        $combinations = $this->generateValidCombinations($eligible);

        $bestResult = [
            'applied_promotions' => [],
            'total_effective_savings_pence' => 0,
            'remaining_eligible_pence' => $originalSubtotalPence,
            'final_discounted_subtotal_pence' => $originalSubtotalPence,
            'max_priority' => -1,
            'tie_key' => '',
        ];

        foreach ($combinations as $combo) {
            $sim = $this->simulateCombination($combo, $lines, $originalSubtotalPence);
            if ($this->isBetterResult($sim, $bestResult)) {
                $bestResult = $sim;
            }
        }

        $appliedIds = array_column($bestResult['applied_promotions'], 'promotion_id');
        foreach ($eligible as $promo) {
            if (! in_array($promo['id'], $appliedIds, true)) {
                $rejected[] = [
                    'promotion_id' => $promo['id'],
                    'promotion_uid' => $promo['promotion_uid'],
                    'code' => $promo['code'],
                    'name' => $promo['name'],
                    'reason_code' => $promo['combination_policy'] === self::POLICY_NON_STACKABLE
                        ? 'OUTRANKED_BY_HIGHER_SAVING_OR_PRIORITY'
                        : 'INCOMPATIBLE_OR_LOWER_COMBINATION_BENEFIT',
                    'reason' => 'Not selected in the optimal valid promotion combination.',
                ];
            }
        }

        return [
            'contract_version' => PricingContractEngine::CONTRACT_VERSION,
            'currency' => PricingContractEngine::CURRENCY,
            'original_subtotal_pence' => $originalSubtotalPence,
            'eligible_promotions' => array_map(static fn ($p) => [
                'promotion_id' => $p['id'],
                'promotion_uid' => $p['promotion_uid'],
                'code' => $p['code'],
                'name' => $p['name'],
                'combination_policy' => $p['combination_policy'],
                'discount_basis' => $p['discount_basis'],
                'priority' => $p['priority'],
                'is_draft_preview' => $p['is_draft_preview'],
            ], $eligible),
            'applied_promotions' => $bestResult['applied_promotions'],
            'rejected_promotions' => $rejected,
            'entered_coupon_codes' => $couponCodes,
            'remaining_eligible_pence' => $bestResult['remaining_eligible_pence'],
            'total_effective_savings_pence' => $bestResult['total_effective_savings_pence'],
            'final_discounted_subtotal_pence' => $bestResult['final_discounted_subtotal_pence'],
            'is_draft_preview' => (bool) ($context['include_draft_previews'] ?? false),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawLines
     * @param  array<int, array<string, mixed>>  $calculatedLines
     * @return array<int, array<string, mixed>>
     */
    private function enrichLinesWithEligibility(array $rawLines, array $calculatedLines): array
    {
        $enriched = [];
        foreach ($calculatedLines as $idx => $calcLine) {
            $raw = $rawLines[$idx] ?? [];
            $excluded = (bool) ($raw['excluded_from_promotions'] ?? false);
            $excludedModifierPence = 0;
            foreach ($raw['modifiers'] ?? [] as $mod) {
                if (! empty($mod['excluded_from_promotions'])) {
                    $scope = $mod['charge_scope'] ?? 'per_item';
                    $modTotal = ((int) ($mod['unit_price_pence'] ?? 0)) * ((int) ($mod['quantity'] ?? 1));
                    $excludedModifierPence += $scope === 'once_per_line'
                        ? $modTotal
                        : $modTotal * ((int) $calcLine['quantity']);
                }
            }

            $lineSubtotal = (int) $calcLine['line_subtotal_pence'];
            $eligibleSubtotal = $excluded ? 0 : max(0, $lineSubtotal - $excludedModifierPence);

            $enriched[] = [
                'line_id' => $calcLine['line_id'],
                'product_id' => $raw['product_id'] ?? null,
                'category_id' => $raw['category_id'] ?? null,
                'variant_id' => $raw['variant_id'] ?? null,
                'quantity' => (int) $calcLine['quantity'],
                'line_subtotal_pence' => $lineSubtotal,
                'eligible_subtotal_pence' => $eligibleSubtotal,
            ];
        }

        return $enriched;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizePromotion(array $raw): array
    {
        $policy = strtoupper((string) ($raw['combination_policy'] ?? self::POLICY_NON_STACKABLE));
        if (! in_array($policy, [self::POLICY_NON_STACKABLE, self::POLICY_STACKABLE, self::POLICY_EXCLUSIVE], true)) {
            $policy = self::POLICY_NON_STACKABLE;
        }

        $basis = strtoupper((string) ($raw['discount_basis'] ?? self::BASIS_REMAINING_ELIGIBLE));
        if (! in_array($basis, [self::BASIS_ORIGINAL_ELIGIBLE, self::BASIS_REMAINING_ELIGIBLE], true)) {
            $basis = self::BASIS_REMAINING_ELIGIBLE;
        }

        return [
            'id' => (string) ($raw['id'] ?? $raw['promotion_id'] ?? ''),
            'promotion_uid' => (string) ($raw['promotion_uid'] ?? $raw['id'] ?? ''),
            'code' => (string) ($raw['code'] ?? ''),
            'name' => (string) ($raw['name'] ?? $raw['internal_name'] ?? 'Promotion'),
            'priority' => (int) ($raw['priority'] ?? 100),
            'combination_policy' => $policy,
            'discount_basis' => $basis,
            'compatible_promotion_ids' => array_map('strval', $raw['compatible_promotion_ids'] ?? []),
            'compatible_group_keys' => array_map('strval', $raw['compatible_group_keys'] ?? []),
            'stacking_group' => isset($raw['stacking_group']) ? (string) $raw['stacking_group'] : null,
            'targets' => $raw['targets'] ?? [],
            'exclusions' => $raw['exclusions'] ?? [],
            'conditions' => $raw['conditions'] ?? [],
            'rewards' => $raw['rewards'] ?? [],
            'caps' => $raw['caps'] ?? [],
            'branch_scope' => $raw['branch_scope'] ?? [],
            'channel_scope' => $raw['channel_scope'] ?? [],
            'coupon_required' => (bool) ($raw['coupon_required'] ?? false),
            'required_coupons' => array_map(
                static fn ($c) => strtoupper(trim((string) $c)),
                $raw['required_coupons'] ?? []
            ),
            'is_draft_preview' => (bool) ($raw['is_draft_preview'] ?? false),
        ];
    }

    /**
     * @return array{code: string, message: string}|null
     */
    private function checkEligibility(
        array $promo,
        array $lines,
        int $originalSubtotalPence,
        array $couponCodes,
        array $context
    ): ?array {
        // Branch & channel scope
        $branchId = $context['branch_id'] ?? null;
        if ($branchId !== null && ! empty($promo['branch_scope']) && ! in_array((string) $branchId, array_map('strval', $promo['branch_scope']), true)) {
            return ['code' => 'BRANCH_NOT_ELIGIBLE', 'message' => 'Promotion is not valid for this branch.'];
        }

        $channel = $context['channel'] ?? null;
        if ($channel !== null && ! empty($promo['channel_scope']) && ! in_array((string) $channel, array_map('strval', $promo['channel_scope']), true)) {
            return ['code' => 'CHANNEL_NOT_ELIGIBLE', 'message' => 'Promotion is not valid for this channel.'];
        }

        // Coupon validation
        $conditions = $promo['conditions'];
        $couponRequired = $promo['coupon_required'] || ! empty($conditions['coupon_required']) || ! empty($promo['required_coupons']);
        if ($couponRequired) {
            if (empty($couponCodes)) {
                return ['code' => 'COUPON_REQUIRED', 'message' => 'A valid coupon code is required for this promotion.'];
            }
            if (! empty($promo['required_coupons'])) {
                $matched = array_intersect($couponCodes, $promo['required_coupons']);
                if (empty($matched)) {
                    return ['code' => 'INVALID_OR_EXPIRED_COUPON', 'message' => 'Provided coupon code does not match or is invalid.'];
                }
            }
        }

        // Eligible lines & pre-promotion threshold
        $eligibleAmount = $this->computeEligibleOriginalAmount($promo, $lines);
        if ($eligibleAmount <= 0) {
            return ['code' => 'NO_ELIGIBLE_ITEMS', 'message' => 'No eligible items in the basket for this promotion.'];
        }

        $minSpend = isset($conditions['min_spend_pence']) ? (int) $conditions['min_spend_pence'] : null;
        if ($minSpend !== null && $originalSubtotalPence < $minSpend) {
            return ['code' => 'MIN_SPEND_NOT_MET', 'message' => 'Basket subtotal does not meet minimum spend threshold.'];
        }

        $maxSpend = isset($conditions['max_spend_pence']) ? (int) $conditions['max_spend_pence'] : null;
        if ($maxSpend !== null && $originalSubtotalPence > $maxSpend) {
            return ['code' => 'MAX_SPEND_EXCEEDED', 'message' => 'Basket subtotal exceeds maximum spend threshold.'];
        }

        return null;
    }

    private function computeEligibleOriginalAmount(array $promo, array $lines): int
    {
        $total = 0;
        foreach ($lines as $line) {
            if ($this->lineMatchesPromotion($promo, $line)) {
                $total += (int) $line['eligible_subtotal_pence'];
            }
        }

        return $total;
    }

    private function lineMatchesPromotion(array $promo, array $line): bool
    {
        if ((int) $line['eligible_subtotal_pence'] <= 0) {
            return false;
        }

        $exclusions = $promo['exclusions'];
        if ($line['product_id'] !== null && in_array($line['product_id'], $exclusions['product_ids'] ?? [], false)) {
            return false;
        }
        if ($line['category_id'] !== null && in_array($line['category_id'], $exclusions['category_ids'] ?? [], false)) {
            return false;
        }

        $targets = $promo['targets'];
        $targetProducts = $targets['product_ids'] ?? [];
        $targetCategories = $targets['category_ids'] ?? [];

        if (empty($targetProducts) && empty($targetCategories)) {
            return true;
        }

        if ($line['product_id'] !== null && in_array($line['product_id'], $targetProducts, false)) {
            return true;
        }
        if ($line['category_id'] !== null && in_array($line['category_id'], $targetCategories, false)) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $eligible
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function generateValidCombinations(array $eligible): array
    {
        $combos = [];
        $count = count($eligible);

        // Single-promotion combinations are always valid
        foreach ($eligible as $promo) {
            $combos[] = [$promo];
        }

        // Multi-promotion combinations only for STACKABLE promotions with reciprocal compatibility
        $stackable = array_values(array_filter(
            $eligible,
            static fn ($p) => $p['combination_policy'] === self::POLICY_STACKABLE
        ));

        $stackCount = count($stackable);
        if ($stackCount >= 2) {
            $this->searchCliques($stackable, 0, [], $combos);
        }

        return $combos;
    }

    /**
     * @param  array<int, array<string, mixed>>  $stackable
     * @param  array<int, array<string, mixed>>  $current
     * @param  array<int, array<int, array<string, mixed>>>  $combos
     */
    private function searchCliques(array $stackable, int $startIdx, array $current, array &$combos): void
    {
        if (count($current) >= 2) {
            $combos[] = $current;
        }
        if (count($current) >= self::MAX_COMBINATION_SIZE) {
            return;
        }

        $n = count($stackable);
        for ($i = $startIdx; $i < $n; $i++) {
            $candidate = $stackable[$i];
            $compatibleWithAll = true;
            foreach ($current as $existing) {
                if (! $this->areReciprocallyCompatible($existing, $candidate)) {
                    $compatibleWithAll = false;
                    break;
                }
            }
            if ($compatibleWithAll) {
                $next = $current;
                $next[] = $candidate;
                $this->searchCliques($stackable, $i + 1, $next, $combos);
            }
        }
    }

    public function areReciprocallyCompatible(array $a, array $b): bool
    {
        if ($a['id'] === $b['id']) {
            return false;
        }
        if ($a['combination_policy'] !== self::POLICY_STACKABLE || $b['combination_policy'] !== self::POLICY_STACKABLE) {
            return false;
        }

        return $this->allowsTarget($a, $b) && $this->allowsTarget($b, $a);
    }

    private function allowsTarget(array $source, array $target): bool
    {
        if (in_array($target['id'], $source['compatible_promotion_ids'], true)) {
            return true;
        }
        if ($target['promotion_uid'] !== '' && in_array($target['promotion_uid'], $source['compatible_promotion_ids'], true)) {
            return true;
        }
        if ($target['stacking_group'] !== null && in_array($target['stacking_group'], $source['compatible_group_keys'], true)) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $combo
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<string, mixed>
     */
    private function simulateCombination(array $combo, array $lines, int $originalSubtotalPence): array
    {
        // Deterministic application order: priority DESC, then id ASC
        usort($combo, static function (array $a, array $b): int {
            if ($a['priority'] !== $b['priority']) {
                return $b['priority'] <=> $a['priority'];
            }

            return strcmp($a['id'], $b['id']);
        });

        $remainingByLine = [];
        foreach ($lines as $idx => $line) {
            $remainingByLine[$idx] = (int) $line['eligible_subtotal_pence'];
        }

        $applied = [];
        $totalSavings = 0;

        foreach ($combo as $orderIdx => $promo) {
            $originalEligible = 0;
            $remainingEligible = 0;
            foreach ($lines as $idx => $line) {
                if ($this->lineMatchesPromotion($promo, $line)) {
                    $originalEligible += (int) $line['eligible_subtotal_pence'];
                    $remainingEligible += $remainingByLine[$idx];
                }
            }

            $basisAmount = $promo['discount_basis'] === self::BASIS_ORIGINAL_ELIGIBLE
                ? $originalEligible
                : $remainingEligible;

            $rawDiscount = $this->computeRawRewardPence($promo, $basisAmount);

            $capPence = isset($promo['caps']['max_discount_pence']) ? (int) $promo['caps']['max_discount_pence'] : null;
            $capAppliedPence = 0;
            if ($capPence !== null && $rawDiscount > $capPence) {
                $capAppliedPence = $rawDiscount - $capPence;
                $rawDiscount = $capPence;
            }

            // Never exceed remaining eligible balance
            $effectiveDiscount = min($rawDiscount, $remainingEligible);
            $effectiveDiscount = max(0, $effectiveDiscount);

            // Deduct from remaining line balances deterministically
            $toDeduct = $effectiveDiscount;
            foreach ($lines as $idx => $line) {
                if ($toDeduct <= 0) {
                    break;
                }
                if (! $this->lineMatchesPromotion($promo, $line) || $remainingByLine[$idx] <= 0) {
                    continue;
                }
                $deduct = min($toDeduct, $remainingByLine[$idx]);
                $remainingByLine[$idx] -= $deduct;
                $toDeduct -= $deduct;
            }

            $totalSavings += $effectiveDiscount;

            $applied[] = [
                'order_index' => $orderIdx + 1,
                'promotion_id' => $promo['id'],
                'promotion_uid' => $promo['promotion_uid'],
                'code' => $promo['code'],
                'name' => $promo['name'],
                'priority' => $promo['priority'],
                'combination_policy' => $promo['combination_policy'],
                'discount_basis' => $promo['discount_basis'],
                'basis_amount_pence' => $basisAmount,
                'discount_pence' => $effectiveDiscount,
                'cap_applied_pence' => $capAppliedPence,
                'is_draft_preview' => $promo['is_draft_preview'],
            ];
        }

        $finalSubtotal = max(0, $originalSubtotalPence - $totalSavings);
        $maxPriority = max(array_column($combo, 'priority'));
        $ids = array_column($combo, 'id');
        sort($ids);

        return [
            'applied_promotions' => $applied,
            'total_effective_savings_pence' => $totalSavings,
            'remaining_eligible_pence' => array_sum($remainingByLine),
            'final_discounted_subtotal_pence' => $finalSubtotal,
            'max_priority' => $maxPriority,
            'tie_key' => implode('|', $ids),
        ];
    }

    private function computeRawRewardPence(array $promo, int $basisAmountPence): int
    {
        if ($basisAmountPence <= 0) {
            return 0;
        }

        $reward = $promo['rewards'];
        $type = $reward['type'] ?? 'percentage';

        if ($type === 'percentage') {
            $bps = (int) ($reward['percentage_bps'] ?? 0);

            return (int) floor(($basisAmountPence * $bps + 5000) / 10000);
        }

        if ($type === 'fixed_amount') {
            return max(0, (int) ($reward['amount_pence'] ?? 0));
        }

        return 0;
    }

    private function isBetterResult(array $candidate, array $currentBest): bool
    {
        if ($candidate['total_effective_savings_pence'] !== $currentBest['total_effective_savings_pence']) {
            return $candidate['total_effective_savings_pence'] > $currentBest['total_effective_savings_pence'];
        }
        if ($candidate['max_priority'] !== $currentBest['max_priority']) {
            return $candidate['max_priority'] > $currentBest['max_priority'];
        }
        if ($currentBest['tie_key'] === '') {
            return true;
        }

        return strcmp($candidate['tie_key'], $currentBest['tie_key']) < 0;
    }
}
