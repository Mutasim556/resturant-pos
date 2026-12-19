<?php

namespace Modules\Business\Services;

use InvalidArgumentException;

class PricingContractEngine
{
    public const CONTRACT_VERSION = '1.0.0';
    public const CURRENCY = 'GBP';
    public const ROUNDING_MODE = 'half_up';
    public const STAGE = 'pre_discount_pre_tax_inclusive_subtotal';

    /**
     * Calculate deterministic integer-pence pricing for a validated request.
     *
     * @param  array{
     *   currency?: string,
     *   lines: array<int, array{
     *     line_id?: string,
     *     product_name?: string,
     *     base_price_pence: int|null,
     *     quantity: int,
     *     modifiers?: array<int, array{name?: string, unit_price_pence: int, quantity: int, charge_scope?: string}>,
     *     upgrades?: array<int, array{name?: string, unit_price_pence: int, charge_scope?: string}>
     *   }>
     * }  $request
     */
    public function calculate(array $request): array
    {
        $currency = $request['currency'] ?? self::CURRENCY;
        if ($currency !== self::CURRENCY) {
            throw new InvalidArgumentException("Unsupported currency '{$currency}'. Only GBP is supported.");
        }

        $linesInput = $request['lines'] ?? [];
        if (! is_array($linesInput) || count($linesInput) === 0) {
            throw new InvalidArgumentException('At least one pricing line is required.');
        }

        $calculatedLines = [];
        $basketSubtotalPence = 0;

        foreach ($linesInput as $idx => $line) {
            $basePence = $line['base_price_pence'] ?? null;
            if ($basePence === null || ! is_int($basePence)) {
                throw new InvalidArgumentException('MISSING_PRICE: Base price in integer pence is required.');
            }
            MoneyPence::assertSafePence($basePence);

            $qty = $line['quantity'] ?? null;
            if (! is_int($qty) || $qty < 1 || $qty > MoneyPence::MAX_QUANTITY) {
                throw new InvalidArgumentException('INVALID_QUANTITY: Quantity must be a positive integer within bounds.');
            }

            $perItemModifierPence = 0;
            $oncePerLineModifierPence = 0;
            $modifierBreakdown = [];

            foreach ($line['modifiers'] ?? [] as $mod) {
                $modPrice = $mod['unit_price_pence'] ?? null;
                $modQty = $mod['quantity'] ?? null;
                if (! is_int($modPrice) || $modPrice < 0 || $modPrice > MoneyPence::MAX_SAFE_PENCE) {
                    throw new InvalidArgumentException('INVALID_MODIFIER_PRICE: Modifier price must be non-negative integer pence.');
                }
                if (! is_int($modQty) || $modQty < 1 || $modQty > MoneyPence::MAX_QUANTITY) {
                    throw new InvalidArgumentException('INVALID_MODIFIER_QUANTITY: Modifier quantity must be a positive integer.');
                }

                $scope = $mod['charge_scope'] ?? 'per_item';
                $modTotal = $modPrice * $modQty;
                if ($modTotal > MoneyPence::MAX_SAFE_PENCE) {
                    throw new InvalidArgumentException('NUMERIC_OVERFLOW: Modifier total exceeds safe bounds.');
                }

                if ($scope === 'once_per_line') {
                    $oncePerLineModifierPence += $modTotal;
                } else {
                    $perItemModifierPence += $modTotal;
                }

                $modifierBreakdown[] = [
                    'name' => $mod['name'] ?? 'Modifier',
                    'unit_price_pence' => $modPrice,
                    'quantity' => $modQty,
                    'charge_scope' => $scope,
                    'total_pence' => $modTotal,
                ];
            }

            $perItemUpgradePence = 0;
            $oncePerLineUpgradePence = 0;
            $upgradeBreakdown = [];

            foreach ($line['upgrades'] ?? [] as $upg) {
                $upgPrice = $upg['unit_price_pence'] ?? null;
                if (! is_int($upgPrice) || $upgPrice < 0 || $upgPrice > MoneyPence::MAX_SAFE_PENCE) {
                    throw new InvalidArgumentException('INVALID_UPGRADE_PRICE: Upgrade price must be non-negative integer pence.');
                }
                $scope = $upg['charge_scope'] ?? 'per_item';
                if ($scope === 'once_per_line') {
                    $oncePerLineUpgradePence += $upgPrice;
                } else {
                    $perItemUpgradePence += $upgPrice;
                }

                $upgradeBreakdown[] = [
                    'name' => $upg['name'] ?? 'Upgrade',
                    'unit_price_pence' => $upgPrice,
                    'charge_scope' => $scope,
                ];
            }

            $unitConfiguredPence = $basePence + $perItemModifierPence + $perItemUpgradePence;
            if ($unitConfiguredPence > MoneyPence::MAX_SAFE_PENCE) {
                throw new InvalidArgumentException('NUMERIC_OVERFLOW: Unit configured price exceeds safe bounds.');
            }

            $lineSubtotalPence = ($unitConfiguredPence * $qty) + $oncePerLineModifierPence + $oncePerLineUpgradePence;
            if ($lineSubtotalPence > MoneyPence::MAX_SAFE_PENCE) {
                throw new InvalidArgumentException('NUMERIC_OVERFLOW: Line subtotal exceeds safe bounds.');
            }

            $basketSubtotalPence += $lineSubtotalPence;
            if ($basketSubtotalPence > MoneyPence::MAX_SAFE_PENCE) {
                throw new InvalidArgumentException('NUMERIC_OVERFLOW: Basket subtotal exceeds safe bounds.');
            }

            $calculatedLines[] = [
                'line_id' => $line['line_id'] ?? ('line-' . ($idx + 1)),
                'product_name' => $line['product_name'] ?? 'Item',
                'base_price_pence' => $basePence,
                'per_item_modifier_pence' => $perItemModifierPence,
                'per_item_upgrade_pence' => $perItemUpgradePence,
                'unit_configured_pence' => $unitConfiguredPence,
                'once_per_line_pence' => $oncePerLineModifierPence + $oncePerLineUpgradePence,
                'quantity' => $qty,
                'line_subtotal_pence' => $lineSubtotalPence,
                'modifiers' => $modifierBreakdown,
                'upgrades' => $upgradeBreakdown,
            ];
        }

        return [
            'contract_version' => self::CONTRACT_VERSION,
            'currency' => self::CURRENCY,
            'rounding_mode' => self::ROUNDING_MODE,
            'stage' => self::STAGE,
            'lines' => $calculatedLines,
            'basket_subtotal_pence' => $basketSubtotalPence,
            'basket_subtotal_formatted' => MoneyPence::formatGbp($basketSubtotalPence),
        ];
    }
}
