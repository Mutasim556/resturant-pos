<?php

namespace Modules\Business\Services;

use InvalidArgumentException;

class VATCalculationService
{
    public const CONTRACT_VERSION = '1.0.0';
    public const ROUNDING_POLICY = 'nearest_penny_half_up';

    public function roundHalfUpDiv(int $numerator, int $denominator): int
    {
        if ($denominator <= 0) {
            throw new InvalidArgumentException('Denominator must be positive.');
        }

        return intdiv(($numerator * 2) + $denominator, $denominator * 2);
    }

    public function calculateInclusiveLine(int $grossPence, int $rateBps, string $treatment): array
    {
        MoneyPence::assertSafePence($grossPence);

        if ($treatment === 'unknown') {
            throw new InvalidArgumentException('UNRESOLVED_TAX_TREATMENT: Cannot calculate VAT for unknown treatment.');
        }

        if (in_array($treatment, ['zero_rated', 'exempt', 'outside_scope', 'non_registered'], true) || $rateBps === 0) {
            return [
                'gross_pence' => $grossPence,
                'net_pence' => $grossPence,
                'vat_pence' => 0,
                'rate_bps' => 0,
                'treatment' => $treatment,
            ];
        }

        $vatPence = $this->roundHalfUpDiv($grossPence * $rateBps, 10000 + $rateBps);
        $netPence = $grossPence - $vatPence;

        if ($netPence + $vatPence !== $grossPence) {
            throw new InvalidArgumentException('RECONCILIATION_ERROR: Gross != Net + VAT.');
        }

        return [
            'gross_pence' => $grossPence,
            'net_pence' => $netPence,
            'vat_pence' => $vatPence,
            'rate_bps' => $rateBps,
            'treatment' => $treatment,
        ];
    }

    /**
     * Largest-remainder deterministic penny allocation.
     *
     * @param  array<int, array{id: string, weight: int, rate_bps: int, treatment: string}>  $supplies
     */
    public function allocateMixedSupplies(int $totalGrossPence, array $supplies): array
    {
        MoneyPence::assertSafePence($totalGrossPence);
        if (count($supplies) === 0) {
            throw new InvalidArgumentException('MISSING_ALLOCATION_BASIS: At least one supply is required.');
        }

        $totalWeight = array_sum(array_column($supplies, 'weight'));
        if ($totalWeight <= 0) {
            throw new InvalidArgumentException('MISSING_ALLOCATION_BASIS: Total weight must be positive.');
        }

        $floors = [];
        $remainders = [];
        $allocatedSum = 0;

        foreach ($supplies as $idx => $s) {
            $exactNum = $totalGrossPence * $s['weight'];
            $floor = intdiv($exactNum, $totalWeight);
            $rem = $exactNum % $totalWeight;
            $floors[$idx] = $floor;
            $remainders[] = ['idx' => $idx, 'rem' => $rem, 'id' => (string) $s['id']];
            $allocatedSum += $floor;
        }

        $leftover = $totalGrossPence - $allocatedSum;
        usort($remainders, static function (array $a, array $b): int {
            if ($a['rem'] !== $b['rem']) {
                return $b['rem'] <=> $a['rem'];
            }
            return strcmp($a['id'], $b['id']);
        });

        for ($i = 0; $i < $leftover; $i++) {
            $floors[$remainders[$i]['idx']]++;
        }

        $results = [];
        $totalNet = 0;
        $totalVat = 0;

        foreach ($supplies as $idx => $s) {
            $calc = $this->calculateInclusiveLine($floors[$idx], $s['rate_bps'], $s['treatment']);
            $calc['id'] = $s['id'];
            $results[] = $calc;
            $totalNet += $calc['net_pence'];
            $totalVat += $calc['vat_pence'];
        }

        return [
            'gross_pence' => $totalGrossPence,
            'net_pence' => $totalNet,
            'vat_pence' => $totalVat,
            'supplies' => $results,
        ];
    }

    public function calculateRefund(
        int $originalGrossPence,
        int $originalNetPence,
        int $originalVatPence,
        int $rateBps,
        string $treatment,
        int $refundGrossPence,
        int $alreadyRefundedGrossPence = 0,
        int $alreadyRefundedNetPence = 0,
        int $alreadyRefundedVatPence = 0
    ): array {
        if ($refundGrossPence <= 0) {
            throw new InvalidArgumentException('INVALID_REFUND_AMOUNT: Refund gross must be positive.');
        }

        if ($alreadyRefundedGrossPence + $refundGrossPence > $originalGrossPence) {
            throw new InvalidArgumentException('REFUND_EXCEEDS_ORIGINAL: Cumulative refunds cannot exceed original gross amount.');
        }

        $isFinal = ($alreadyRefundedGrossPence + $refundGrossPence) === $originalGrossPence;

        if ($isFinal) {
            $refundVat = $originalVatPence - $alreadyRefundedVatPence;
            $refundNet = $originalNetPence - $alreadyRefundedNetPence;
        } else {
            $calc = $this->calculateInclusiveLine($refundGrossPence, $rateBps, $treatment);
            $refundVat = $calc['vat_pence'];
            $refundNet = $calc['net_pence'];
        }

        return [
            'refund_gross_pence' => $refundGrossPence,
            'refund_net_pence' => $refundNet,
            'refund_vat_pence' => $refundVat,
            'remaining_gross_pence' => $originalGrossPence - ($alreadyRefundedGrossPence + $refundGrossPence),
        ];
    }
}
