<?php

namespace Modules\Business\Services;

use InvalidArgumentException;

class CategoryDiscountEvaluator
{
    public const EVALUATOR_VERSION = '1.0.0';

    public function __construct(
        private readonly ProductDiscountEvaluator $productEvaluator,
    ) {}

    /**
     * Resolve eligible category IDs from hierarchy, descendants policy, and exclusions.
     *
     * @param  array<int, array{id: int|string, parent_id?: int|string|null}>  $allCategories
     * @param  array<int, int|string>  $selectedCategoryIds
     * @param  bool  $includeDescendants
     * @param  array<int, int|string>  $excludedCategoryIds
     * @return array<int, string>
     */
    public function resolveEligibleCategoryIds(
        array $allCategories,
        array $selectedCategoryIds,
        bool $includeDescendants,
        array $excludedCategoryIds = []
    ): array {
        $childrenByParent = [];
        foreach ($allCategories as $cat) {
            $pid = isset($cat['parent_id']) && $cat['parent_id'] !== null ? (string) $cat['parent_id'] : null;
            if ($pid !== null) {
                $childrenByParent[$pid][] = (string) $cat['id'];
            }
        }

        $eligible = [];
        $queue = array_map('strval', $selectedCategoryIds);
        $visited = [];

        while (count($queue) > 0) {
            $cid = array_shift($queue);
            if (isset($visited[$cid])) {
                continue;
            }
            $visited[$cid] = true;
            $eligible[$cid] = true;

            if ($includeDescendants && isset($childrenByParent[$cid])) {
                foreach ($childrenByParent[$cid] as $childId) {
                    if (! isset($visited[$childId])) {
                        $queue[] = $childId;
                    }
                }
            }
        }

        foreach ($excludedCategoryIds as $exId) {
            unset($eligible[(string) $exId]);
        }

        return array_map('strval', array_keys($eligible));
    }

    public function evaluate(array $campaign, array $allCategories, array $lines): array
    {
        $conditions = $campaign['conditions'] ?? [];
        $caps = $campaign['caps'] ?? [];
        if (! empty($conditions['min_spend_pence']) || ! empty($conditions['max_spend_pence']) || ! empty($caps['max_discount_pence'])) {
            throw new InvalidArgumentException('UNSUPPORTED_CAPABILITY: Spend thresholds and configurable caps belong to R052/R053.');
        }

        $targets = $campaign['targets'] ?? [];
        $selectedCatIds = $targets['category_ids'] ?? [];
        $includeDescendants = (bool) ($targets['include_descendants'] ?? false);
        $excludedCatIds = $targets['excluded_category_ids'] ?? [];
        $excludedProductIds = array_map('strval', $targets['excluded_product_ids'] ?? []);
        $excludedVariantIds = array_map('strval', $targets['excluded_variant_ids'] ?? []);

        $eligibleCategoryIds = $this->resolveEligibleCategoryIds(
            $allCategories,
            $selectedCatIds,
            $includeDescendants,
            $excludedCatIds
        );

        // Deduplicate: each line qualifies at most once even if it matches multiple category paths
        $eligibleProductIds = [];
        foreach ($lines as $line) {
            $pid = (string) ($line['product_id'] ?? '');
            $catId = isset($line['category_id']) ? (string) $line['category_id'] : '';
            if ($pid !== '' && $catId !== '' && in_array($catId, $eligibleCategoryIds, true) && ! in_array($pid, $excludedProductIds, true)) {
                $eligibleProductIds[$pid] = true;
            }
        }

        $delegatedCampaign = [
            'targets' => [
                'product_ids' => array_keys($eligibleProductIds),
                'excluded_variant_ids' => $excludedVariantIds,
            ],
            'modifier_policy' => $campaign['modifier_policy'] ?? 'base_only',
            'included_modifier_names' => $campaign['included_modifier_names'] ?? [],
            'excluded_modifier_names' => $campaign['excluded_modifier_names'] ?? [],
            'rewards' => $campaign['rewards'],
        ];

        $result = $this->productEvaluator->evaluate($delegatedCampaign, $lines);
        $result['evaluator_version'] = self::EVALUATOR_VERSION;
        $result['resolved_category_ids'] = $eligibleCategoryIds;

        return $result;
    }
}
