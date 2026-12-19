import { assertSafePence } from './money';
import { roundHalfUpDiv } from './vat';

export interface BxgyLine {
    line_id?: string;
    product_id?: string;
    base_price_pence?: number;
    unit_price_pence?: number;
    extras_price_pence?: number;
    quantity: number;
    is_combo_component?: boolean;
}

export interface BxgyRule {
    buy_quantity: number;
    get_quantity: number;
    qualifying_product_ids: string[];
    reward_product_ids: string[];
    excluded_product_ids?: string[];
    include_paid_extras?: boolean;
    reward_type?: 'free' | 'percentage' | 'fixed_per_unit';
    reward_value?: number;
    max_applications?: number | null;
    max_discount_pence?: number | null;
}

export function evaluateBuyXGetY(lines: BxgyLine[], rule: BxgyRule) {
    if (rule.buy_quantity <= 0 || rule.get_quantity <= 0) {
        throw new Error('buy_quantity and get_quantity must be positive integers.');
    }

    const excluded = new Set(rule.excluded_product_ids ?? []);
    const qualSet = new Set(rule.qualifying_product_ids);
    const rewSet = new Set(rule.reward_product_ids);
    const includeExtras = rule.include_paid_extras ?? false;
    const rewardType = rule.reward_type ?? 'free';
    const rewardValue = rule.reward_value ?? 0;

    let totalSubtotal = 0;
    const units: Array<{ unit_id: string; eligible_price_pence: number; in_qual: boolean; in_rew: boolean }> = [];

    lines.forEach((line, idx) => {
        const lineId = line.line_id ?? `line_${idx}`;
        const productId = line.product_id ?? lineId;
        const base = assertSafePence(line.base_price_pence ?? line.unit_price_pence ?? 0);
        const extras = assertSafePence(line.extras_price_pence ?? 0);
        const qty = line.quantity ?? 0;
        totalSubtotal += (base + extras) * qty;

        if (line.is_combo_component || qty <= 0 || excluded.has(productId)) return;
        const inQual = qualSet.has(productId);
        const inRew = rewSet.has(productId);
        if (!inQual && !inRew) return;

        const eligiblePrice = includeExtras ? base + extras : base;
        for (let u = 0; u < qty; u++) {
            units.push({ unit_id: `${lineId}#${u}`, eligible_price_pence: eligiblePrice, in_qual: inQual, in_rew: inRew });
        }
    });

    if (rule.max_applications === 0) {
        return { eligible: false, reason_code: 'MAX_APPLICATIONS_ZERO', applications: 0, final_discount_pence: 0, original_subtotal_pence: totalSubtotal, final_subtotal_pence: totalSubtotal };
    }

    units.sort((a, b) => a.eligible_price_pence !== b.eligible_price_pence
        ? a.eligible_price_pence - b.eligible_price_pence
        : (a.unit_id < b.unit_id ? -1 : a.unit_id > b.unit_id ? 1 : 0));

    const qualOnly = units.filter((u) => u.in_qual && !u.in_rew);
    const rewOnly = units.filter((u) => !u.in_qual && u.in_rew);
    const overlap = units.filter((u) => u.in_qual && u.in_rew);

    const totalQual = qualOnly.length + overlap.length;
    const totalRew = rewOnly.length + overlap.length;

    let applications = Math.min(
        Math.floor(units.length / (rule.buy_quantity + rule.get_quantity)),
        Math.floor(totalQual / rule.buy_quantity),
        Math.floor(totalRew / rule.get_quantity),
    );
    if (rule.max_applications !== null && rule.max_applications !== undefined) {
        applications = Math.min(applications, rule.max_applications);
    }

    if (applications <= 0) {
        const reason = totalQual >= rule.buy_quantity && totalRew < rule.get_quantity
            ? 'REWARD_SELECTION_REQUIRED'
            : 'INCOMPLETE_QUALIFYING_GROUP';
        return { eligible: false, reason_code: reason, applications: 0, final_discount_pence: 0, original_subtotal_pence: totalSubtotal, final_subtotal_pence: totalSubtotal };
    }

    const neededRew = applications * rule.get_quantity;
    const assignedReward = [...rewOnly, ...overlap].slice(0, neededRew);

    let rawDiscount = 0;
    for (const u of assignedReward) {
        if (rewardType === 'free') rawDiscount += u.eligible_price_pence;
        else if (rewardType === 'percentage') rawDiscount += roundHalfUpDiv(u.eligible_price_pence * rewardValue, 10000);
        else rawDiscount += Math.min(u.eligible_price_pence, rewardValue);
    }

    let finalDiscount = rawDiscount;
    if (rule.max_discount_pence !== null && rule.max_discount_pence !== undefined && finalDiscount > rule.max_discount_pence) {
        finalDiscount = Math.max(0, rule.max_discount_pence);
    }
    finalDiscount = Math.max(0, Math.min(finalDiscount, totalSubtotal));

    return {
        eligible: true,
        reason_code: 'APPLIED',
        applications,
        final_discount_pence: finalDiscount,
        original_subtotal_pence: totalSubtotal,
        final_subtotal_pence: totalSubtotal - finalDiscount,
    };
}
