import { assertSafePence, MAX_QUANTITY } from './money';
import { roundHalfUpDiv } from './vat';

export interface OrderDiscountCampaign {
    targets?: { excluded_product_ids?: Array<number | string> };
    conditions?: {
        qualifying_basis?: 'entire_basket' | 'eligible_subtotal';
        min_spend_pence?: number | null;
        max_spend_pence?: number | null;
        min_qty?: number | null;
        max_qty?: number | null;
    };
    rewards: { type: 'percentage' | 'fixed_order'; percentage_bps?: number; amount_pence?: number };
    caps?: { max_discount_pence?: number | null };
}

export function evaluateOrderDiscount(
    campaign: OrderDiscountCampaign,
    lines: Array<{
        product_id: number | string;
        base_price_pence: number | null;
        quantity: number;
        is_excluded?: boolean;
        modifiers?: Array<{ unit_price_pence: number; quantity: number; charge_scope?: 'per_item' | 'once_per_line' }>;
    }>
) {
    if (campaign.caps?.max_discount_pence) {
        throw new Error('UNSUPPORTED_CAPABILITY: Configurable discount caps belong to R053.');
    }

    const cond = campaign.conditions ?? {};
    const minSpend = cond.min_spend_pence ?? null;
    const maxSpend = cond.max_spend_pence ?? null;
    const minQty = cond.min_qty ?? null;
    const maxQty = cond.max_qty ?? null;

    if ((minSpend !== null && minSpend < 0) || (maxSpend !== null && maxSpend < 0)) {
        throw new Error('INVALID_SPEND_THRESHOLD');
    }
    if (minSpend !== null && maxSpend !== null && minSpend > maxSpend) {
        throw new Error('INVALID_SPEND_THRESHOLD');
    }
    if ((minQty !== null && minQty < 0) || (maxQty !== null && maxQty < 0)) {
        throw new Error('INVALID_QUANTITY_THRESHOLD');
    }
    if (minQty !== null && maxQty !== null && minQty > maxQty) {
        throw new Error('INVALID_QUANTITY_THRESHOLD');
    }

    const excludedIds = new Set((campaign.targets?.excluded_product_ids ?? []).map(String));
    const basis = cond.qualifying_basis ?? 'entire_basket';

    let originalBasketPence = 0;
    let discountableAmountPence = 0;
    let totalUnits = 0;
    let eligibleUnits = 0;

    for (const line of lines) {
        if (line.base_price_pence === null || !Number.isInteger(line.base_price_pence)) {
            throw new Error('MISSING_PRICE');
        }
        const basePence = assertSafePence(line.base_price_pence);
        if (!Number.isInteger(line.quantity) || line.quantity < 1 || line.quantity > MAX_QUANTITY) {
            throw new Error('INVALID_QUANTITY');
        }

        let lineTotal = basePence * line.quantity;
        for (const mod of line.modifiers ?? []) {
            lineTotal += mod.charge_scope === 'once_per_line'
                ? mod.unit_price_pence * mod.quantity
                : mod.unit_price_pence * mod.quantity * line.quantity;
        }

        originalBasketPence += lineTotal;
        totalUnits += line.quantity;

        const isExcluded = Boolean(line.is_excluded) || excludedIds.has(String(line.product_id));
        if (!isExcluded) {
            discountableAmountPence += lineTotal;
            eligibleUnits += line.quantity;
        }
    }

    const qualifyingAmountPence = basis === 'eligible_subtotal' ? discountableAmountPence : originalBasketPence;
    const qualifyingQty = basis === 'eligible_subtotal' ? eligibleUnits : totalUnits;

    const failureReasons: string[] = [];
    if (minSpend !== null && qualifyingAmountPence < minSpend) failureReasons.push('MIN_SPEND_NOT_MET');
    if (maxSpend !== null && qualifyingAmountPence > maxSpend) failureReasons.push('MAX_SPEND_EXCEEDED');
    if (minQty !== null && qualifyingQty < minQty) failureReasons.push('MIN_QTY_NOT_MET');
    if (maxQty !== null && qualifyingQty > maxQty) failureReasons.push('MAX_QTY_EXCEEDED');

    const isEligible = failureReasons.length === 0;
    let appliedDiscountPence = 0;

    if (isEligible && discountableAmountPence > 0) {
        if (campaign.rewards.type === 'percentage') {
            const bps = campaign.rewards.percentage_bps ?? 0;
            appliedDiscountPence = Math.min(discountableAmountPence, roundHalfUpDiv(discountableAmountPence * bps, 10000));
        } else {
            appliedDiscountPence = Math.min(discountableAmountPence, campaign.rewards.amount_pence ?? 0);
        }
    }

    return {
        evaluator_version: '1.0.0',
        is_eligible: isEligible,
        failure_reasons: failureReasons,
        original_basket_subtotal_pence: originalBasketPence,
        qualifying_amount_pence: qualifyingAmountPence,
        discountable_amount_pence: discountableAmountPence,
        qualifying_quantity: qualifyingQty,
        applied_discount_pence: appliedDiscountPence,
        discounted_subtotal_pence: originalBasketPence - appliedDiscountPence,
    };
}
