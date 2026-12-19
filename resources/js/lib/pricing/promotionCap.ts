import { assertSafePence } from './money';
import { roundHalfUpDiv } from './vat';

export interface PromotionCapLine {
    line_id?: string;
    unit_price_pence: number;
    quantity: number;
    eligible?: boolean;
}

export interface PromotionCapRule {
    reward_type?: 'percentage' | 'fixed_amount';
    reward_value?: number;
    max_discount_pence?: number | null;
    max_effective_percentage_bps?: number | null;
    max_discounted_quantity?: number | null;
    quantity_cap_policy?: 'cheapest_first' | 'highest_price_first';
    min_spend_pence?: number | null;
    max_spend_pence?: number | null;
    [key: string]: unknown;
}

export interface PromotionCapResult {
    eligible: boolean;
    reason_code: string;
    unsupported_capability?: string;
    raw_discount_pence: number;
    final_discount_pence: number;
    capped_by: string[];
    effective_percentage_bps: number;
    discounted_quantity: number;
    eligible_subtotal_pence: number;
    final_subtotal_pence: number;
}

const UNSUPPORTED_CAPABILITIES = [
    'schedule',
    'recurrence',
    'coupon',
    'stacking',
    'buy_x_get_y',
    'customer_condition',
    'channel_condition',
] as const;

function validateOptionalNonNegativeInt(value: unknown, field: string): number | null {
    if (value === null || value === undefined) {
        return null;
    }
    if (typeof value !== 'number' || !Number.isInteger(value) || value < 0) {
        throw new Error(`${field} must be null or a non-negative integer.`);
    }
    return value;
}

function validateOptionalBps(value: unknown, field: string): number | null {
    if (value === null || value === undefined) {
        return null;
    }
    if (typeof value !== 'number' || !Number.isInteger(value) || value < 0 || value > 10000) {
        throw new Error(`${field} must be null or an integer between 0 and 10000.`);
    }
    return value;
}

function computeUnitRawDiscount(unitPrice: number, rewardType: string, rewardValue: number): number {
    if (rewardType === 'percentage') {
        return roundHalfUpDiv(unitPrice * rewardValue, 10000);
    }
    if (rewardType === 'fixed_amount') {
        return Math.min(unitPrice, rewardValue);
    }
    throw new Error(`Unsupported reward_type: ${rewardType}`);
}

export function evaluatePromotionCaps(
    lines: PromotionCapLine[],
    rule: PromotionCapRule,
    context: Record<string, unknown> = {},
): PromotionCapResult {
    for (const cap of UNSUPPORTED_CAPABILITIES) {
        if (Boolean(rule[cap]) || Boolean(context[cap])) {
            return {
                eligible: false,
                reason_code: 'UNSUPPORTED_CAPABILITY',
                unsupported_capability: cap,
                raw_discount_pence: 0,
                final_discount_pence: 0,
                capped_by: [],
                effective_percentage_bps: 0,
                discounted_quantity: 0,
                eligible_subtotal_pence: 0,
                final_subtotal_pence: 0,
            };
        }
    }

    const maxDiscountPence = validateOptionalNonNegativeInt(rule.max_discount_pence, 'max_discount_pence');
    const maxEffectivePctBps = validateOptionalBps(rule.max_effective_percentage_bps, 'max_effective_percentage_bps');
    const maxDiscountedQty = validateOptionalNonNegativeInt(rule.max_discounted_quantity, 'max_discounted_quantity');
    const minSpendPence = validateOptionalNonNegativeInt(rule.min_spend_pence, 'min_spend_pence');
    const maxSpendPence = validateOptionalNonNegativeInt(rule.max_spend_pence, 'max_spend_pence');

    const qtyCapPolicy = rule.quantity_cap_policy ?? 'cheapest_first';
    if (qtyCapPolicy !== 'cheapest_first' && qtyCapPolicy !== 'highest_price_first') {
        throw new Error(`Invalid quantity_cap_policy: ${qtyCapPolicy}`);
    }

    const rewardType = rule.reward_type ?? 'percentage';
    const rewardValue = rule.reward_value ?? 0;
    if (!Number.isInteger(rewardValue) || rewardValue < 0) {
        throw new Error('reward_value must be non-negative.');
    }

    let eligibleSubtotalPence = 0;
    let totalSubtotalPence = 0;
    const expandedUnits: Array<{ line_id: string; unit_price_pence: number; raw_discount_pence: number }> = [];

    lines.forEach((line, idx) => {
        const lineId = line.line_id ?? `line_${idx}`;
        const unitPrice = assertSafePence(line.unit_price_pence);
        const quantity = line.quantity ?? 0;
        if (!Number.isInteger(quantity) || quantity < 0) {
            throw new Error(`Line ${lineId} quantity must be non-negative.`);
        }

        const lineTotal = unitPrice * quantity;
        totalSubtotalPence += lineTotal;

        const isEligible = line.eligible ?? true;
        if (isEligible && quantity > 0) {
            eligibleSubtotalPence += lineTotal;
            for (let u = 0; u < quantity; u++) {
                expandedUnits.push({
                    line_id: lineId,
                    unit_price_pence: unitPrice,
                    raw_discount_pence: computeUnitRawDiscount(unitPrice, rewardType, rewardValue),
                });
            }
        }
    });

    if (minSpendPence !== null && eligibleSubtotalPence < minSpendPence) {
        return {
            eligible: false,
            reason_code: 'BELOW_MIN_SPEND',
            raw_discount_pence: 0,
            final_discount_pence: 0,
            capped_by: [],
            effective_percentage_bps: 0,
            discounted_quantity: 0,
            eligible_subtotal_pence: eligibleSubtotalPence,
            final_subtotal_pence: totalSubtotalPence,
        };
    }

    if (maxSpendPence !== null && eligibleSubtotalPence > maxSpendPence) {
        return {
            eligible: false,
            reason_code: 'ABOVE_MAX_SPEND',
            raw_discount_pence: 0,
            final_discount_pence: 0,
            capped_by: [],
            effective_percentage_bps: 0,
            discounted_quantity: 0,
            eligible_subtotal_pence: eligibleSubtotalPence,
            final_subtotal_pence: totalSubtotalPence,
        };
    }

    expandedUnits.sort((a, b) => {
        if (a.unit_price_pence !== b.unit_price_pence) {
            return qtyCapPolicy === 'cheapest_first'
                ? a.unit_price_pence - b.unit_price_pence
                : b.unit_price_pence - a.unit_price_pence;
        }
        return a.line_id < b.line_id ? -1 : a.line_id > b.line_id ? 1 : 0;
    });

    const rawDiscountPence = expandedUnits.reduce((sum, u) => sum + u.raw_discount_pence, 0);
    const cappedBy: string[] = [];
    let afterQtyCapDiscount = 0;
    let discountedQty = 0;

    if (maxDiscountedQty === 0) {
        cappedBy.push('max_discounted_quantity');
    } else if (maxDiscountedQty !== null && expandedUnits.length > maxDiscountedQty) {
        cappedBy.push('max_discounted_quantity');
        const selected = expandedUnits.slice(0, maxDiscountedQty);
        afterQtyCapDiscount = selected.reduce((sum, u) => sum + u.raw_discount_pence, 0);
        discountedQty = selected.length;
    } else {
        afterQtyCapDiscount = rawDiscountPence;
        discountedQty = expandedUnits.length;
    }

    let finalDiscount = afterQtyCapDiscount;

    if (maxEffectivePctBps !== null) {
        const maxPctDiscount = Math.floor((eligibleSubtotalPence * maxEffectivePctBps) / 10000);
        if (finalDiscount > maxPctDiscount || (maxEffectivePctBps === 0 && afterQtyCapDiscount > 0)) {
            finalDiscount = maxPctDiscount;
            cappedBy.push('max_effective_percentage_bps');
        } else if (maxEffectivePctBps === 0 && rawDiscountPence > 0 && !cappedBy.includes('max_effective_percentage_bps')) {
            cappedBy.push('max_effective_percentage_bps');
        }
    }

    if (maxDiscountPence !== null) {
        if (finalDiscount > maxDiscountPence || (maxDiscountPence === 0 && afterQtyCapDiscount > 0)) {
            finalDiscount = maxDiscountPence;
            cappedBy.push('max_discount_pence');
        } else if (maxDiscountPence === 0 && rawDiscountPence > 0 && !cappedBy.includes('max_discount_pence')) {
            cappedBy.push('max_discount_pence');
        }
    }

    finalDiscount = Math.max(0, Math.min(finalDiscount, eligibleSubtotalPence));
    const effectivePctBps = eligibleSubtotalPence > 0
        ? Math.floor((finalDiscount * 10000) / eligibleSubtotalPence)
        : 0;

    return {
        eligible: true,
        reason_code: 'APPLIED',
        raw_discount_pence: rawDiscountPence,
        final_discount_pence: finalDiscount,
        capped_by: Array.from(new Set(cappedBy)),
        effective_percentage_bps: effectivePctBps,
        discounted_quantity: finalDiscount === 0 ? 0 : discountedQty,
        eligible_subtotal_pence: eligibleSubtotalPence,
        final_subtotal_pence: totalSubtotalPence - finalDiscount,
    };
}
