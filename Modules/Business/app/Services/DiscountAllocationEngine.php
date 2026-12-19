<?php

namespace Modules\Business\Services;

use Illuminate\Support\Str;
use InvalidArgumentException;

class DiscountAllocationEngine
{
    public const SCHEMA_VERSION = '1.0.0';
    public const ALLOCATION_POLICY_VERSION = 'largest_remainder_v1';

    /**
     * Deterministic largest-remainder integer-pence allocation.
     *
     * @param  int  $totalDiscountPence
     * @param  array<int, array{id: string, weight_pence: int, eligible?: bool}>  $components
     * @return array<string, int>  Map of component id => allocated discount pence
     */
    public function allocateLargestRemainder(int $totalDiscountPence, array $components): array
    {
        if ($totalDiscountPence < 0) {
            throw new InvalidArgumentException('Discount cannot be negative.');
        }

        $eligible = array_values(array_filter(
            $components,
            static fn (array $c): bool => ($c['eligible'] ?? true) && (int) $c['weight_pence'] > 0
        ));

        // Sort deterministically by id ASC so input array order never affects output
        usort($eligible, static fn (array $a, array $b): int => strcmp((string) $a['id'], (string) $b['id']));

        $totalWeight = array_sum(array_map(static fn (array $c): int => (int) $c['weight_pence'], $eligible));
        $allocations = [];
        foreach ($components as $c) {
            $allocations[(string) $c['id']] = 0;
        }

        if ($totalDiscountPence === 0 || $totalWeight === 0) {
            return $allocations;
        }

        if ($totalDiscountPence > $totalWeight) {
            throw new InvalidArgumentException('INSUFFICIENT_ELIGIBLE_WEIGHT: Discount exceeds total eligible weight.');
        }

        $remainders = [];
        $allocatedSum = 0;

        foreach ($eligible as $c) {
            $id = (string) $c['id'];
            $weight = (int) $c['weight_pence'];
            $numerator = $totalDiscountPence * $weight;
            $initial = intdiv($numerator, $totalWeight);
            $allocations[$id] = $initial;
            $allocatedSum += $initial;
            $remainders[] = [
                'id' => $id,
                'remainder' => $numerator % $totalWeight,
                'capacity' => $weight - $initial,
            ];
        }

        $remainingPennies = $totalDiscountPence - $allocatedSum;

        // Descending remainder, tie-break by ascending stable id
        usort($remainders, static function (array $a, array $b): int {
            if ($a['remainder'] !== $b['remainder']) {
                return $b['remainder'] <=> $a['remainder'];
            }

            return strcmp($a['id'], $b['id']);
        });

        foreach ($remainders as $r) {
            if ($remainingPennies <= 0) {
                break;
            }
            if ($r['capacity'] > 0) {
                $allocations[$r['id']] += 1;
                $remainingPennies -= 1;
            }
        }

        return $allocations;
    }

    /**
     * Partition a line's final gross total into exact per-unit integer pence values.
     *
     * @return array<int, int>
     */
    public function partitionUnits(int $finalGrossPence, int $quantity): array
    {
        if ($quantity <= 0) {
            return [];
        }
        $base = intdiv($finalGrossPence, $quantity);
        $rem = $finalGrossPence % $quantity;
        $units = [];
        // Assign smaller/larger remainder deterministically:
        // If discounted, e.g. 299 / 3 = 99 rem 2 -> [99, 100, 100]
        $fullUnits = $rem;
        $lowerUnits = $quantity - $fullUnits;
        for ($i = 0; $i < $quantity; $i++) {
            $units[] = $i < $lowerUnits ? $base : $base + 1;
        }

        return $units;
    }

    /**
     * Calculate VAT from inclusive gross in pence: G * r / (10000 + r) with half_up rounding.
     *
     * @return array{gross_pence: int, net_pence: int|null, vat_pence: int|null, tax_status: string}
     */
    public function calculateVatFromGross(int $grossPence, ?int $rateBps, string $taxTreatment = 'STANDARD'): array
    {
        if ($taxTreatment === 'UNRESOLVED' || $rateBps === null) {
            return [
                'gross_pence' => $grossPence,
                'net_pence' => null,
                'vat_pence' => null,
                'tax_status' => 'UNRESOLVED',
            ];
        }

        if ($rateBps === 0 || in_array($taxTreatment, ['ZERO', 'EXEMPT', 'OUTSIDE_SCOPE'], true)) {
            return [
                'gross_pence' => $grossPence,
                'net_pence' => $grossPence,
                'vat_pence' => 0,
                'tax_status' => $taxTreatment,
            ];
        }

        $denom = 10000 + $rateBps;
        $vatPence = (int) floor(($grossPence * $rateBps + intdiv($denom, 2)) / $denom);
        $netPence = $grossPence - $vatPence;

        return [
            'gross_pence' => $grossPence,
            'net_pence' => $netPence,
            'vat_pence' => $vatPence,
            'tax_status' => $taxTreatment,
        ];
    }

    /**
     * Build an immutable financial pricing snapshot with line allocations, unit partitions, and VAT buckets.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @param  int  $autoDiscountPence
     * @param  int  $manualDiscountPence
     * @return array<string, mixed>
     */
    public function buildSnapshot(array $lines, int $autoDiscountPence = 0, int $manualDiscountPence = 0): array
    {
        $components = array_map(static fn (array $l): array => [
            'id' => (string) $l['id'],
            'weight_pence' => (int) $l['original_gross_pence'],
            'eligible' => (bool) ($l['eligible'] ?? true),
        ], $lines);

        $autoAlloc = $this->allocateLargestRemainder($autoDiscountPence, $components);

        $remainingComponents = array_map(static fn (array $l): array => [
            'id' => (string) $l['id'],
            'weight_pence' => max(0, (int) $l['original_gross_pence'] - ($autoAlloc[(string) $l['id']] ?? 0)),
            'eligible' => (bool) ($l['eligible'] ?? true),
        ], $lines);

        $manualAlloc = $this->allocateLargestRemainder($manualDiscountPence, $remainingComponents);

        $snapshotLines = [];
        $hasUnresolvedTax = false;
        $totalOriginalGross = 0;
        $totalFinalGross = 0;
        $totalNet = 0;
        $totalVat = 0;

        foreach ($lines as $l) {
            $id = (string) $l['id'];
            $origGross = (int) $l['original_gross_pence'];
            $qty = (int) ($l['quantity'] ?? 1);
            $autoD = $autoAlloc[$id] ?? 0;
            $manualD = $manualAlloc[$id] ?? 0;
            $finalGross = $origGross - $autoD - $manualD;

            $tax = $this->calculateVatFromGross(
                $finalGross,
                isset($l['tax_rate_bps']) ? (int) $l['tax_rate_bps'] : null,
                (string) ($l['tax_treatment'] ?? 'UNRESOLVED')
            );

            if ($tax['tax_status'] === 'UNRESOLVED') {
                $hasUnresolvedTax = true;
            } else {
                $totalNet += (int) $tax['net_pence'];
                $totalVat += (int) $tax['vat_pence'];
            }

            $totalOriginalGross += $origGross;
            $totalFinalGross += $finalGross;

            $snapshotLines[] = [
                'id' => $id,
                'name' => $l['name'] ?? $id,
                'quantity' => $qty,
                'eligible' => (bool) ($l['eligible'] ?? true),
                'original_gross_pence' => $origGross,
                'auto_discount_pence' => $autoD,
                'manual_discount_pence' => $manualD,
                'total_discount_pence' => $autoD + $manualD,
                'final_gross_pence' => $finalGross,
                'unit_values_pence' => $this->partitionUnits($finalGross, $qty),
                'tax_treatment' => $tax['tax_status'],
                'tax_rate_bps' => $l['tax_rate_bps'] ?? null,
                'net_pence' => $tax['net_pence'],
                'vat_pence' => $tax['vat_pence'],
            ];
        }

        return [
            'snapshot_id' => (string) Str::ulid(),
            'schema_version' => self::SCHEMA_VERSION,
            'allocation_policy_version' => self::ALLOCATION_POLICY_VERSION,
            'original_gross_pence' => $totalOriginalGross,
            'auto_discount_pence' => $autoDiscountPence,
            'manual_discount_pence' => $manualDiscountPence,
            'total_discount_pence' => $autoDiscountPence + $manualDiscountPence,
            'final_gross_pence' => $totalFinalGross,
            'net_pence' => $hasUnresolvedTax ? null : $totalNet,
            'vat_pence' => $hasUnresolvedTax ? null : $totalVat,
            'reconciliation_status' => $hasUnresolvedTax ? 'UNRESOLVED_TAX' : 'RECONCILED',
            'lines' => $snapshotLines,
        ];
    }
}
