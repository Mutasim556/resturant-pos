import { calculatePricing, type PricingLineInput } from './engine';

export type CombinationPolicy = 'NON_STACKABLE' | 'STACKABLE' | 'EXCLUSIVE';
export type DiscountBasis = 'ORIGINAL_ELIGIBLE' | 'REMAINING_ELIGIBLE';

export interface PromotionStackingLineInput extends PricingLineInput {
    product_id?: number | string | null;
    category_id?: number | string | null;
    variant_id?: number | string | null;
    excluded_from_promotions?: boolean;
}

export interface PromotionDefinition {
    id: string | number;
    promotion_uid?: string;
    code?: string;
    name?: string;
    internal_name?: string;
    priority?: number;
    combination_policy?: CombinationPolicy | string;
    discount_basis?: DiscountBasis | string;
    compatible_promotion_ids?: Array<string | number>;
    compatible_group_keys?: string[];
    stacking_group?: string | null;
    targets?: { product_ids?: Array<number | string>; category_ids?: Array<number | string> };
    exclusions?: { product_ids?: Array<number | string>; category_ids?: Array<number | string> };
    conditions?: { min_spend_pence?: number | null; max_spend_pence?: number | null; coupon_required?: boolean };
    rewards?: { type?: 'percentage' | 'fixed_amount' | string; percentage_bps?: number; amount_pence?: number };
    caps?: { max_discount_pence?: number | null };
    branch_scope?: Array<string | number>;
    channel_scope?: string[];
    coupon_required?: boolean;
    required_coupons?: string[];
    is_draft_preview?: boolean;
}

export interface StackingContext {
    branch_id?: string | number | null;
    channel?: string | null;
    coupon_codes?: string[];
    include_draft_previews?: boolean;
}

export const MAX_CANDIDATE_POOL = 20;
export const MAX_COMBINATION_SIZE = 5;

export function evaluatePromotionStacking(
    basketRequest: { currency?: string; lines: PromotionStackingLineInput[] },
    promotions: PromotionDefinition[],
    context: StackingContext = {}
) {
    const basePricing = calculatePricing(basketRequest);
    const originalSubtotalPence = basePricing.basket_subtotal_pence;

    const lines = basePricing.lines.map((calcLine, idx) => {
        const raw = basketRequest.lines[idx] ?? {};
        const excluded = Boolean(raw.excluded_from_promotions);
        let excludedModifierPence = 0;
        for (const mod of raw.modifiers ?? []) {
            if ((mod as { excluded_from_promotions?: boolean }).excluded_from_promotions) {
                const scope = mod.charge_scope ?? 'per_item';
                const modTotal = mod.unit_price_pence * mod.quantity;
                excludedModifierPence += scope === 'once_per_line' ? modTotal : modTotal * calcLine.quantity;
            }
        }
        const eligibleSubtotal = excluded ? 0 : Math.max(0, calcLine.line_subtotal_pence - excludedModifierPence);
        return {
            line_id: calcLine.line_id,
            product_id: raw.product_id ?? null,
            category_id: raw.category_id ?? null,
            variant_id: raw.variant_id ?? null,
            quantity: calcLine.quantity,
            line_subtotal_pence: calcLine.line_subtotal_pence,
            eligible_subtotal_pence: eligibleSubtotal,
        };
    });

    const couponCodes = Array.from(
        new Set((context.coupon_codes ?? []).map((c) => String(c).trim().toUpperCase()).filter((c) => c !== ''))
    );

    const eligible: NormalizedPromo[] = [];
    const rejected: Array<Record<string, unknown>> = [];

    for (const rawPromo of promotions) {
        const promo = normalizePromotion(rawPromo);
        const rej = checkEligibility(promo, lines, originalSubtotalPence, couponCodes, context);
        if (rej) {
            rejected.push({
                promotion_id: promo.id,
                promotion_uid: promo.promotion_uid,
                code: promo.code,
                name: promo.name,
                reason_code: rej.code,
                reason: rej.message,
            });
            continue;
        }
        eligible.push(promo);
    }

    if (eligible.length > MAX_CANDIDATE_POOL) {
        throw new Error(`COMBINATION_POOL_EXCEEDED: Eligible promotion count (${eligible.length}) exceeds ${MAX_CANDIDATE_POOL}.`);
    }

    const combinations = generateValidCombinations(eligible);
    let bestResult = {
        applied_promotions: [] as Array<Record<string, unknown>>,
        total_effective_savings_pence: 0,
        remaining_eligible_pence: originalSubtotalPence,
        final_discounted_subtotal_pence: originalSubtotalPence,
        max_priority: -1,
        tie_key: '',
    };

    for (const combo of combinations) {
        const sim = simulateCombination(combo, lines, originalSubtotalPence);
        if (isBetterResult(sim, bestResult)) {
            bestResult = sim;
        }
    }

    const appliedIds = new Set(bestResult.applied_promotions.map((a) => a.promotion_id));
    for (const promo of eligible) {
        if (!appliedIds.has(promo.id)) {
            rejected.push({
                promotion_id: promo.id,
                promotion_uid: promo.promotion_uid,
                code: promo.code,
                name: promo.name,
                reason_code:
                    promo.combination_policy === 'NON_STACKABLE'
                        ? 'OUTRANKED_BY_HIGHER_SAVING_OR_PRIORITY'
                        : 'INCOMPATIBLE_OR_LOWER_COMBINATION_BENEFIT',
                reason: 'Not selected in the optimal valid promotion combination.',
            });
        }
    }

    return {
        contract_version: '1.0.0',
        currency: 'GBP',
        original_subtotal_pence: originalSubtotalPence,
        eligible_promotions: eligible.map((p) => ({
            promotion_id: p.id,
            promotion_uid: p.promotion_uid,
            code: p.code,
            name: p.name,
            combination_policy: p.combination_policy,
            discount_basis: p.discount_basis,
            priority: p.priority,
            is_draft_preview: p.is_draft_preview,
        })),
        applied_promotions: bestResult.applied_promotions,
        rejected_promotions: rejected,
        entered_coupon_codes: couponCodes,
        remaining_eligible_pence: bestResult.remaining_eligible_pence,
        total_effective_savings_pence: bestResult.total_effective_savings_pence,
        final_discounted_subtotal_pence: bestResult.final_discounted_subtotal_pence,
        is_draft_preview: Boolean(context.include_draft_previews),
    };
}

interface NormalizedPromo {
    id: string;
    promotion_uid: string;
    code: string;
    name: string;
    priority: number;
    combination_policy: CombinationPolicy;
    discount_basis: DiscountBasis;
    compatible_promotion_ids: string[];
    compatible_group_keys: string[];
    stacking_group: string | null;
    targets: { product_ids?: Array<number | string>; category_ids?: Array<number | string> };
    exclusions: { product_ids?: Array<number | string>; category_ids?: Array<number | string> };
    conditions: { min_spend_pence?: number | null; max_spend_pence?: number | null; coupon_required?: boolean };
    rewards: { type?: string; percentage_bps?: number; amount_pence?: number };
    caps: { max_discount_pence?: number | null };
    branch_scope: string[];
    channel_scope: string[];
    coupon_required: boolean;
    required_coupons: string[];
    is_draft_preview: boolean;
}

function normalizePromotion(raw: PromotionDefinition): NormalizedPromo {
    const rawPolicy = String(raw.combination_policy ?? 'NON_STACKABLE').toUpperCase();
    const combination_policy: CombinationPolicy =
        rawPolicy === 'STACKABLE' || rawPolicy === 'EXCLUSIVE' ? rawPolicy : 'NON_STACKABLE';

    const rawBasis = String(raw.discount_basis ?? 'REMAINING_ELIGIBLE').toUpperCase();
    const discount_basis: DiscountBasis = rawBasis === 'ORIGINAL_ELIGIBLE' ? 'ORIGINAL_ELIGIBLE' : 'REMAINING_ELIGIBLE';

    return {
        id: String(raw.id ?? ''),
        promotion_uid: String(raw.promotion_uid ?? raw.id ?? ''),
        code: String(raw.code ?? ''),
        name: String(raw.name ?? raw.internal_name ?? 'Promotion'),
        priority: Number(raw.priority ?? 100),
        combination_policy,
        discount_basis,
        compatible_promotion_ids: (raw.compatible_promotion_ids ?? []).map(String),
        compatible_group_keys: (raw.compatible_group_keys ?? []).map(String),
        stacking_group: raw.stacking_group != null ? String(raw.stacking_group) : null,
        targets: raw.targets ?? {},
        exclusions: raw.exclusions ?? {},
        conditions: raw.conditions ?? {},
        rewards: raw.rewards ?? {},
        caps: raw.caps ?? {},
        branch_scope: (raw.branch_scope ?? []).map(String),
        channel_scope: (raw.channel_scope ?? []).map(String),
        coupon_required: Boolean(raw.coupon_required),
        required_coupons: (raw.required_coupons ?? []).map((c) => String(c).trim().toUpperCase()),
        is_draft_preview: Boolean(raw.is_draft_preview),
    };
}

function checkEligibility(
    promo: NormalizedPromo,
    lines: Array<{ product_id: number | string | null; category_id: number | string | null; eligible_subtotal_pence: number }>,
    originalSubtotalPence: number,
    couponCodes: string[],
    context: StackingContext
): { code: string; message: string } | null {
    if (context.branch_id != null && promo.branch_scope.length > 0 && !promo.branch_scope.includes(String(context.branch_id))) {
        return { code: 'BRANCH_NOT_ELIGIBLE', message: 'Promotion is not valid for this branch.' };
    }
    if (context.channel != null && promo.channel_scope.length > 0 && !promo.channel_scope.includes(String(context.channel))) {
        return { code: 'CHANNEL_NOT_ELIGIBLE', message: 'Promotion is not valid for this channel.' };
    }

    const couponRequired = promo.coupon_required || Boolean(promo.conditions.coupon_required) || promo.required_coupons.length > 0;
    if (couponRequired) {
        if (couponCodes.length === 0) {
            return { code: 'COUPON_REQUIRED', message: 'A valid coupon code is required for this promotion.' };
        }
        if (promo.required_coupons.length > 0 && !couponCodes.some((c) => promo.required_coupons.includes(c))) {
            return { code: 'INVALID_OR_EXPIRED_COUPON', message: 'Provided coupon code does not match or is invalid.' };
        }
    }

    const eligibleAmount = lines.reduce((sum, l) => (lineMatchesPromotion(promo, l) ? sum + l.eligible_subtotal_pence : sum), 0);
    if (eligibleAmount <= 0) {
        return { code: 'NO_ELIGIBLE_ITEMS', message: 'No eligible items in the basket for this promotion.' };
    }

    if (promo.conditions.min_spend_pence != null && originalSubtotalPence < promo.conditions.min_spend_pence) {
        return { code: 'MIN_SPEND_NOT_MET', message: 'Basket subtotal does not meet minimum spend threshold.' };
    }
    if (promo.conditions.max_spend_pence != null && originalSubtotalPence > promo.conditions.max_spend_pence) {
        return { code: 'MAX_SPEND_EXCEEDED', message: 'Basket subtotal exceeds maximum spend threshold.' };
    }

    return null;
}

function lineMatchesPromotion(
    promo: NormalizedPromo,
    line: { product_id: number | string | null; category_id: number | string | null; eligible_subtotal_pence: number }
): boolean {
    if (line.eligible_subtotal_pence <= 0) return false;
    const exclProducts = (promo.exclusions.product_ids ?? []).map(String);
    const exclCategories = (promo.exclusions.category_ids ?? []).map(String);
    if (line.product_id != null && exclProducts.includes(String(line.product_id))) return false;
    if (line.category_id != null && exclCategories.includes(String(line.category_id))) return false;

    const targetProducts = (promo.targets.product_ids ?? []).map(String);
    const targetCategories = (promo.targets.category_ids ?? []).map(String);
    if (targetProducts.length === 0 && targetCategories.length === 0) return true;
    if (line.product_id != null && targetProducts.includes(String(line.product_id))) return true;
    if (line.category_id != null && targetCategories.includes(String(line.category_id))) return true;
    return false;
}

function generateValidCombinations(eligible: NormalizedPromo[]): NormalizedPromo[][] {
    const combos: NormalizedPromo[][] = eligible.map((p) => [p]);
    const stackable = eligible.filter((p) => p.combination_policy === 'STACKABLE');
    if (stackable.length >= 2) {
        searchCliques(stackable, 0, [], combos);
    }
    return combos;
}

function searchCliques(stackable: NormalizedPromo[], startIdx: number, current: NormalizedPromo[], combos: NormalizedPromo[][]) {
    if (current.length >= 2) combos.push(current);
    if (current.length >= MAX_COMBINATION_SIZE) return;

    for (let i = startIdx; i < stackable.length; i++) {
        const candidate = stackable[i];
        if (current.every((existing) => areReciprocallyCompatible(existing, candidate))) {
            searchCliques(stackable, i + 1, [...current, candidate], combos);
        }
    }
}

export function areReciprocallyCompatible(a: NormalizedPromo, b: NormalizedPromo): boolean {
    if (a.id === b.id) return false;
    if (a.combination_policy !== 'STACKABLE' || b.combination_policy !== 'STACKABLE') return false;
    return allowsTarget(a, b) && allowsTarget(b, a);
}

function allowsTarget(source: NormalizedPromo, target: NormalizedPromo): boolean {
    if (source.compatible_promotion_ids.includes(target.id)) return true;
    if (target.promotion_uid !== '' && source.compatible_promotion_ids.includes(target.promotion_uid)) return true;
    if (target.stacking_group !== null && source.compatible_group_keys.includes(target.stacking_group)) return true;
    return false;
}

function simulateCombination(
    combo: NormalizedPromo[],
    lines: Array<{ product_id: number | string | null; category_id: number | string | null; eligible_subtotal_pence: number }>,
    originalSubtotalPence: number
) {
    const ordered = [...combo].sort((a, b) => {
        if (a.priority !== b.priority) return b.priority - a.priority;
        return a.id < b.id ? -1 : a.id > b.id ? 1 : 0;
    });

    const remainingByLine = lines.map((l) => l.eligible_subtotal_pence);
    const applied: Array<Record<string, unknown>> = [];
    let totalSavings = 0;

    ordered.forEach((promo, orderIdx) => {
        let originalEligible = 0;
        let remainingEligible = 0;
        lines.forEach((line, idx) => {
            if (lineMatchesPromotion(promo, line)) {
                originalEligible += line.eligible_subtotal_pence;
                remainingEligible += remainingByLine[idx];
            }
        });

        const basisAmount = promo.discount_basis === 'ORIGINAL_ELIGIBLE' ? originalEligible : remainingEligible;
        let rawDiscount = computeRawRewardPence(promo, basisAmount);

        const capPence = promo.caps.max_discount_pence ?? null;
        let capAppliedPence = 0;
        if (capPence !== null && rawDiscount > capPence) {
            capAppliedPence = rawDiscount - capPence;
            rawDiscount = capPence;
        }

        const effectiveDiscount = Math.max(0, Math.min(rawDiscount, remainingEligible));
        let toDeduct = effectiveDiscount;
        lines.forEach((line, idx) => {
            if (toDeduct <= 0) return;
            if (!lineMatchesPromotion(promo, line) || remainingByLine[idx] <= 0) return;
            const deduct = Math.min(toDeduct, remainingByLine[idx]);
            remainingByLine[idx] -= deduct;
            toDeduct -= deduct;
        });

        totalSavings += effectiveDiscount;
        applied.push({
            order_index: orderIdx + 1,
            promotion_id: promo.id,
            promotion_uid: promo.promotion_uid,
            code: promo.code,
            name: promo.name,
            priority: promo.priority,
            combination_policy: promo.combination_policy,
            discount_basis: promo.discount_basis,
            basis_amount_pence: basisAmount,
            discount_pence: effectiveDiscount,
            cap_applied_pence: capAppliedPence,
            is_draft_preview: promo.is_draft_preview,
        });
    });

    const ids = ordered.map((p) => p.id).sort();
    return {
        applied_promotions: applied,
        total_effective_savings_pence: totalSavings,
        remaining_eligible_pence: remainingByLine.reduce((a, b) => a + b, 0),
        final_discounted_subtotal_pence: Math.max(0, originalSubtotalPence - totalSavings),
        max_priority: Math.max(...ordered.map((p) => p.priority)),
        tie_key: ids.join('|'),
    };
}

function computeRawRewardPence(promo: NormalizedPromo, basisAmountPence: number): number {
    if (basisAmountPence <= 0) return 0;
    const type = promo.rewards.type ?? 'percentage';
    if (type === 'percentage') {
        const bps = Number(promo.rewards.percentage_bps ?? 0);
        return Math.floor((basisAmountPence * bps + 5000) / 10000);
    }
    if (type === 'fixed_amount') {
        return Math.max(0, Number(promo.rewards.amount_pence ?? 0));
    }
    return 0;
}

function isBetterResult(
    candidate: { total_effective_savings_pence: number; max_priority: number; tie_key: string },
    currentBest: { total_effective_savings_pence: number; max_priority: number; tie_key: string }
): boolean {
    if (candidate.total_effective_savings_pence !== currentBest.total_effective_savings_pence) {
        return candidate.total_effective_savings_pence > currentBest.total_effective_savings_pence;
    }
    if (candidate.max_priority !== currentBest.max_priority) {
        return candidate.max_priority > currentBest.max_priority;
    }
    if (currentBest.tie_key === '') return true;
    return candidate.tie_key < currentBest.tie_key;
}
