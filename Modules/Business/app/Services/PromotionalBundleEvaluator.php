<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use InvalidArgumentException;

/**
 * R057: Fixed-Price Promotional Bundle & Mix-and-Match Meal Deal Evaluator.
 * Enforces distinct unit assignment across groups and bundle price protection (never increases price).
 */
class PromotionalBundleEvaluator
{
    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $bundleRule
     * @return array<string, mixed>
     */
    public function evaluate(array $lines, array $bundleRule): array
    {
        $bundlePricePence = MoneyPence::assertSafePence((int) ($bundleRule['bundle_price_pence'] ?? 0));
        $groups = (array) ($bundleRule['groups'] ?? []);
        if ($groups === []) {
            throw new InvalidArgumentException('Bundle must define at least one component group.');
        }

        $maxApps = $bundleRule['max_applications'] ?? null;
        $includeExtras = (bool) ($bundleRule['include_paid_extras'] ?? false);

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

            if (!empty($line['is_combo_component']) || $qty <= 0) {
                continue;
            }

            $eligiblePrice = $includeExtras ? $unitTotal : $basePrice;
            for ($u = 0; $u < $qty; $u++) {
                $units[] = [
                    'unit_id' => "{$lineId}#{$u}",
                    'product_id' => $productId,
                    'eligible_price_pence' => $eligiblePrice,
                ];
            }
        }

        // Sort deterministically by unit_id
        usort($units, static fn (array $a, array $b) => strcmp($a['unit_id'], $b['unit_id']));

        $usedUnitIds = [];
        $applications = 0;
        $totalBundleDiscount = 0;

        while ($maxApps === null || $applications < $maxApps) {
            $tentativeUsed = $usedUnitIds;
            $groupOriginalSum = 0;
            $complete = true;

            foreach ($groups as $group) {
                $reqQty = (int) ($group['required_quantity'] ?? 1);
                $eligibleIds = array_map('strval', (array) ($group['eligible_product_ids'] ?? []));
                $found = 0;

                foreach ($units as $u) {
                    if (isset($tentativeUsed[$u['unit_id']])) {
                        continue;
                    }
                    if (in_array($u['product_id'], $eligibleIds, true)) {
                        $tentativeUsed[$u['unit_id']] = true;
                        $groupOriginalSum += $u['eligible_price_pence'];
                        $found++;
                        if ($found >= $reqQty) {
                            break;
                        }
                    }
                }

                if ($found < $reqQty) {
                    $complete = false;
                    break;
                }
            }

            if (!$complete) {
                break;
            }

            // Bundle price protection: never increase price
            if ($groupOriginalSum <= $bundlePricePence) {
                if ($applications === 0) {
                    return [
                        'eligible' => false,
                        'reason_code' => 'NO_BENEFIT_BUNDLE_PRICE',
                        'applications' => 0,
                        'final_discount_pence' => 0,
                        'original_subtotal_pence' => $totalSubtotal,
                        'final_subtotal_pence' => $totalSubtotal,
                    ];
                }
                break;
            }

            $usedUnitIds = $tentativeUsed;
            $totalBundleDiscount += ($groupOriginalSum - $bundlePricePence);
            $applications++;
        }

        if ($applications === 0) {
            return [
                'eligible' => false,
                'reason_code' => 'INCOMPLETE_BUNDLE',
                'applications' => 0,
                'final_discount_pence' => 0,
                'original_subtotal_pence' => $totalSubtotal,
                'final_subtotal_pence' => $totalSubtotal,
            ];
        }

        $finalDiscount = max(0, min($totalBundleDiscount, $totalSubtotal));

        return [
            'eligible' => true,
            'reason_code' => 'APPLIED',
            'applications' => $applications,
            'final_discount_pence' => $finalDiscount,
            'original_subtotal_pence' => $totalSubtotal,
            'final_subtotal_pence' => $totalSubtotal - $finalDiscount,
        ];
    }
}
