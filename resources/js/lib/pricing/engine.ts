import { assertSafePence, formatPenceToGbp, MAX_QUANTITY, MAX_SAFE_PENCE } from './money';

export const CONTRACT_VERSION = '1.0.0';
export const CURRENCY = 'GBP';
export const ROUNDING_MODE = 'half_up';
export const STAGE = 'pre_discount_pre_tax_inclusive_subtotal';

export interface PricingModifierInput {
    name?: string;
    unit_price_pence: number;
    quantity: number;
    charge_scope?: 'per_item' | 'once_per_line';
}

export interface PricingUpgradeInput {
    name?: string;
    unit_price_pence: number;
    charge_scope?: 'per_item' | 'once_per_line';
}

export interface PricingLineInput {
    line_id?: string;
    product_name?: string;
    base_price_pence: number | null;
    quantity: number;
    modifiers?: PricingModifierInput[];
    upgrades?: PricingUpgradeInput[];
}

export interface PricingRequest {
    currency?: string;
    lines: PricingLineInput[];
}

export function calculatePricing(request: PricingRequest) {
    const currency = request.currency ?? CURRENCY;
    if (currency !== CURRENCY) {
        throw new Error(`Unsupported currency '${currency}'. Only GBP is supported.`);
    }

    if (!Array.isArray(request.lines) || request.lines.length === 0) {
        throw new Error('At least one pricing line is required.');
    }

    let basketSubtotalPence = 0;

    const calculatedLines = request.lines.map((line, idx) => {
        if (line.base_price_pence === null || line.base_price_pence === undefined || !Number.isInteger(line.base_price_pence)) {
            throw new Error('MISSING_PRICE: Base price in integer pence is required.');
        }
        const basePence = assertSafePence(line.base_price_pence);

        if (!Number.isInteger(line.quantity) || line.quantity < 1 || line.quantity > MAX_QUANTITY) {
            throw new Error('INVALID_QUANTITY: Quantity must be a positive integer within bounds.');
        }

        let perItemModifierPence = 0;
        let oncePerLineModifierPence = 0;

        const modifierBreakdown = (line.modifiers ?? []).map((mod) => {
            if (!Number.isInteger(mod.unit_price_pence) || mod.unit_price_pence < 0 || mod.unit_price_pence > MAX_SAFE_PENCE) {
                throw new Error('INVALID_MODIFIER_PRICE: Modifier price must be non-negative integer pence.');
            }
            if (!Number.isInteger(mod.quantity) || mod.quantity < 1 || mod.quantity > MAX_QUANTITY) {
                throw new Error('INVALID_MODIFIER_QUANTITY: Modifier quantity must be a positive integer.');
            }

            const scope = mod.charge_scope ?? 'per_item';
            const modTotal = mod.unit_price_pence * mod.quantity;
            if (modTotal > MAX_SAFE_PENCE) {
                throw new Error('NUMERIC_OVERFLOW: Modifier total exceeds safe bounds.');
            }

            if (scope === 'once_per_line') {
                oncePerLineModifierPence += modTotal;
            } else {
                perItemModifierPence += modTotal;
            }

            return {
                name: mod.name ?? 'Modifier',
                unit_price_pence: mod.unit_price_pence,
                quantity: mod.quantity,
                charge_scope: scope,
                total_pence: modTotal,
            };
        });

        let perItemUpgradePence = 0;
        let oncePerLineUpgradePence = 0;

        const upgradeBreakdown = (line.upgrades ?? []).map((upg) => {
            if (!Number.isInteger(upg.unit_price_pence) || upg.unit_price_pence < 0 || upg.unit_price_pence > MAX_SAFE_PENCE) {
                throw new Error('INVALID_UPGRADE_PRICE: Upgrade price must be non-negative integer pence.');
            }
            const scope = upg.charge_scope ?? 'per_item';
            if (scope === 'once_per_line') {
                oncePerLineUpgradePence += upg.unit_price_pence;
            } else {
                perItemUpgradePence += upg.unit_price_pence;
            }
            return {
                name: upg.name ?? 'Upgrade',
                unit_price_pence: upg.unit_price_pence,
                charge_scope: scope,
            };
        });

        const unitConfiguredPence = basePence + perItemModifierPence + perItemUpgradePence;
        if (unitConfiguredPence > MAX_SAFE_PENCE) {
            throw new Error('NUMERIC_OVERFLOW: Unit configured price exceeds safe bounds.');
        }

        const lineSubtotalPence = unitConfiguredPence * line.quantity + oncePerLineModifierPence + oncePerLineUpgradePence;
        if (lineSubtotalPence > MAX_SAFE_PENCE) {
            throw new Error('NUMERIC_OVERFLOW: Line subtotal exceeds safe bounds.');
        }

        basketSubtotalPence += lineSubtotalPence;
        if (basketSubtotalPence > MAX_SAFE_PENCE) {
            throw new Error('NUMERIC_OVERFLOW: Basket subtotal exceeds safe bounds.');
        }

        return {
            line_id: line.line_id ?? `line-${idx + 1}`,
            product_name: line.product_name ?? 'Item',
            base_price_pence: basePence,
            per_item_modifier_pence: perItemModifierPence,
            per_item_upgrade_pence: perItemUpgradePence,
            unit_configured_pence: unitConfiguredPence,
            once_per_line_pence: oncePerLineModifierPence + oncePerLineUpgradePence,
            quantity: line.quantity,
            line_subtotal_pence: lineSubtotalPence,
            modifiers: modifierBreakdown,
            upgrades: upgradeBreakdown,
        };
    });

    return {
        contract_version: CONTRACT_VERSION,
        currency: CURRENCY,
        rounding_mode: ROUNDING_MODE,
        stage: STAGE,
        lines: calculatedLines,
        basket_subtotal_pence: basketSubtotalPence,
        basket_subtotal_formatted: formatPenceToGbp(basketSubtotalPence),
    };
}
