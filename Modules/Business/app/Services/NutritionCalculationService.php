<?php

namespace Modules\Business\Services;

class NutritionCalculationService
{
    /**
     * Calculate exact nutrition from evidenced ingredient/modifier/combo components.
     *
     * @param  array<int, array{name: string, quantity: float, unit: string, repeat_count?: int, energy_kcal_per_100?: float|null, energy_kcal_per_portion?: float|null}>  $components
     */
    public function calculate(array $components): array
    {
        $knownSubtotalKcal = 0.0;
        $missingInputs = [];
        $trace = [];

        foreach ($components as $comp) {
            $name = $comp['name'] ?? 'Unknown component';
            $qty = (float) ($comp['quantity'] ?? 0);
            $repeat = max(1, (int) ($comp['repeat_count'] ?? 1));

            if (isset($comp['energy_kcal_per_portion']) && $comp['energy_kcal_per_portion'] !== null) {
                $contrib = ((float) $comp['energy_kcal_per_portion']) * $qty * $repeat;
                $knownSubtotalKcal += $contrib;
                $trace[] = [
                    'name' => $name,
                    'basis' => 'per_portion',
                    'quantity' => $qty * $repeat,
                    'kcal' => round($contrib, 2),
                ];
            } elseif (isset($comp['energy_kcal_per_100']) && $comp['energy_kcal_per_100'] !== null) {
                $contrib = (((float) $comp['energy_kcal_per_100']) * ($qty * $repeat)) / 100.0;
                $knownSubtotalKcal += $contrib;
                $trace[] = [
                    'name' => $name,
                    'basis' => 'per_100',
                    'quantity' => $qty * $repeat,
                    'kcal' => round($contrib, 2),
                ];
            } else {
                $missingInputs[] = "Missing nutrition evidence for '{$name}'.";
                $trace[] = [
                    'name' => $name,
                    'basis' => 'unknown',
                    'quantity' => $qty * $repeat,
                    'kcal' => null,
                ];
            }
        }

        $isComplete = count($missingInputs) === 0 && count($components) > 0;

        return [
            'is_complete' => $isComplete,
            'energy_kcal' => $isComplete ? round($knownSubtotalKcal, 2) : null,
            'known_subtotal_kcal' => round($knownSubtotalKcal, 2),
            'missing_inputs' => $missingInputs,
            'trace' => $trace,
        ];
    }

    public function determineClassification(array $input): string
    {
        $isPackaged = (bool) ($input['is_packaged'] ?? false);
        if (! $isPackaged) {
            return 'non_prepacked';
        }

        $beforeSelection = (bool) ($input['packaged_before_selection'] ?? false);
        if (! $beforeSelection) {
            return 'non_prepacked';
        }

        $sameSite = trim((string) ($input['packaging_location'] ?? '')) !== ''
            && trim((string) ($input['packaging_location'] ?? '')) === trim((string) ($input['selling_location'] ?? ''));

        return $sameSite ? 'ppds' : 'prepacked';
    }
}
