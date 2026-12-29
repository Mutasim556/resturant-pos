<?php

declare(strict_types=1);

namespace Modules\Business\Services;

/**
 * R034.3: Centralised product price presentation resolver (integer pence -> GBP).
 * Never treats missing parent base price as missing variant price, and never treats null as £0.00.
 */
class ProductPricePresentationResolver
{
    public function formatGbp(int $pence): string
    {
        return '£' . number_format($pence / 100, 2, '.', '');
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     * @return array<string, mixed>
     */
    public function resolve(?int $basePricePence, array $variants = [], bool $intentionallyFree = false): array
    {
        if ($variants !== []) {
            $priced = [];
            $availableCount = 0;

            foreach ($variants as $v) {
                $p = $v['price_pence'] ?? null;
                if (is_int($p) && $p >= 0) {
                    $priced[] = $p;
                }
                if (($v['is_available'] ?? false) === true || ($v['status'] ?? null) === 'active') {
                    $availableCount++;
                }
            }

            if ($priced === []) {
                return [
                    'display' => 'Price not configured',
                    'min_pence' => null,
                    'max_pence' => null,
                    'min_display' => 'Price not configured',
                    'max_display' => 'Price not configured',
                    'available_variants_count' => $availableCount,
                    'total_variants_count' => count($variants),
                ];
            }

            $min = min($priced);
            $max = max($priced);
            $minDisp = $this->formatGbp($min);
            $maxDisp = $this->formatGbp($max);

            return [
                'display' => $min === $max ? $minDisp : "{$minDisp}–{$maxDisp}",
                'min_pence' => $min,
                'max_pence' => $max,
                'min_display' => $minDisp,
                'max_display' => $maxDisp,
                'available_variants_count' => $availableCount,
                'total_variants_count' => count($variants),
            ];
        }

        if ($basePricePence === null || $basePricePence < 0 || ($basePricePence === 0 && !$intentionallyFree)) {
            return [
                'display' => 'Price not configured',
                'min_pence' => null,
                'max_pence' => null,
                'min_display' => 'Price not configured',
                'max_display' => 'Price not configured',
                'available_variants_count' => 0,
                'total_variants_count' => 0,
            ];
        }

        $formatted = $basePricePence === 0 ? 'Free' : $this->formatGbp($basePricePence);

        return [
            'display' => $formatted,
            'min_pence' => $basePricePence,
            'max_pence' => $basePricePence,
            'min_display' => $formatted,
            'max_display' => $formatted,
            'available_variants_count' => 0,
            'total_variants_count' => 0,
        ];
    }
}
