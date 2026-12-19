import { assertSafePence, MAX_QUANTITY, MAX_SAFE_PENCE } from './money';
import { roundHalfUpDiv } from './vat';

export interface ProductDiscountCampaign {
    targets: {
        product_ids?: Array<number | string>;
        variant_ids?: Array<number | string>;
        excluded_variant_ids?: Array<number | string>;
    };
    modifier_policy?: 'base_only' | 'include_all_paid' | 'include_selected' | 'exclude_selected';
    included_modifier_names?: string[];
    excluded_modifier_names?: string[];
    rewards: { type: 'percentage' | 'fixed_amount'; percentage_bps?: number; amount_pence?: number };
    conditions?: { min_spend_pence?: number | null; max_spend_pence?: number | null };
    caps?: { max_discount_pence?: number | null };
}

export interface DiscountableLine {
    line_id?: string;
    product_id: number | string;
    variant_id?: number | string | null;
    base_price_pence: number | null;
    quantity: number;
    modifiers?: Array<{ name: string; unit_price_pence: number; quantity: number; charge_scope?: 'per_item' | 'once_per_line' }>;
}

export function evaluateProductDiscount(campaign: ProductDiscountCampaign, lines: DiscountableLine[]) {
    if (campaign.conditions?.min_spend_pence || campaign.conditions?.max_spend_pence || campaign.caps?.max_discount_pence) {
        throw new Error('UNSUPPORTED_CAPABILITY: Spend thresholds and configurable caps belong to R052/R053.');
    }

    const reward = campaign.rewards;
    if (reward.type === 'percentage') {
        const bps = reward.percentage_bps ?? -1;
        if (!Number.isInteger(bps) || bps < 0 || bps > 10000) {
            throw new Error('INVALID_PERCENTAGE_BOUNDS: Percentage must be 0..10000 basis points.');
        }
    } else if (reward.type === 'fixed_amount') {
        const amt = reward.amount_pence ?? -1;
        if (!Number.isInteger(amt) || amt < 0 || amt > MAX_SAFE_PENCE) {
            throw new Error('INVALID_FIXED_REWARD: Fixed amount must be non-negative integer pence.');
        }
    } else {
        throw new Error('UNSUPPORTED_REWARD_TYPE');
    }

    const productIds = new Set((campaign.targets.product_ids ?? []).map(String));
    const variantIds = new Set((campaign.targets.variant_ids ?? []).map(String));
    const excludedVariantIds = new Set((campaign.targets.excluded_variant_ids ?? []).map(String));
    const modPolicy = campaign.modifier_policy ?? 'base_only';
    const includedMods = new Set(campaign.included_modifier_names ?? []);
    const excludedMods = new Set(campaign.excluded_modifier_names ?? []);

    let totalOriginalPence = 0;
    let totalDiscountPence = 0;

    const evaluatedLines = lines.map((line, idx) => {
        if (line.base_price_pence === null || !Number.isInteger(line.base_price_pence)) {
            throw new Error('MISSING_PRICE: Base price in integer pence is required.');
        }
        const basePence = assertSafePence(line.base_price_pence);
        if (!Number.isInteger(line.quantity) || line.quantity < 1 || line.quantity > MAX_QUANTITY) {
            throw new Error('INVALID_QUANTITY');
        }

        const pid = String(line.product_id);
        const vid = line.variant_id !== undefined && line.variant_id !== null ? String(line.variant_id) : null;
        const isExcluded = vid !== null && excludedVariantIds.has(vid);
        const isEligible = !isExcluded && (productIds.has(pid) || (vid !== null && variantIds.has(vid)));

        const baseLinePence = basePence * line.quantity;
        let eligibleModPence = 0;
        let ineligibleModPence = 0;

        for (const mod of line.modifiers ?? []) {
            const modLinePence = mod.charge_scope === 'once_per_line'
                ? mod.unit_price_pence * mod.quantity
                : mod.unit_price_pence * mod.quantity * line.quantity;

            let modEligible = false;
            if (modPolicy === 'include_all_paid') modEligible = true;
            else if (modPolicy === 'include_selected') modEligible = includedMods.has(mod.name);
            else if (modPolicy === 'exclude_selected') modEligible = !excludedMods.has(mod.name);

            if (isEligible && modEligible) eligibleModPence += modLinePence;
            else ineligibleModPence += modLinePence;
        }

        const originalLinePence = baseLinePence + eligibleModPence + ineligibleModPence;
        const eligibleLinePence = isEligible ? baseLinePence + eligibleModPence : 0;

        let rawDiscountPence = 0;
        if (isEligible && eligibleLinePence > 0) {
            rawDiscountPence = reward.type === 'percentage'
                ? roundHalfUpDiv(eligibleLinePence * (reward.percentage_bps ?? 0), 10000)
                : (reward.amount_pence ?? 0) * line.quantity;
        }

        const appliedDiscountPence = Math.min(eligibleLinePence, rawDiscountPence);
        const discountedLinePence = originalLinePence - appliedDiscountPence;

        totalOriginalPence += originalLinePence;
        totalDiscountPence += appliedDiscountPence;

        return {
            line_id: line.line_id ?? `line-${idx + 1}`,
            is_eligible: isEligible,
            original_line_pence: originalLinePence,
            eligible_line_pence: eligibleLinePence,
            applied_discount_pence: appliedDiscountPence,
            discounted_line_pence: discountedLinePence,
        };
    });

    return {
        evaluator_version: '1.0.0',
        original_subtotal_pence: totalOriginalPence,
        total_discount_pence: totalDiscountPence,
        discounted_subtotal_pence: totalOriginalPence - totalDiscountPence,
        lines: evaluatedLines,
    };
}
