export interface PromotionContextConditions {
    included_branch_ids?: string[] | null;
    excluded_branch_ids?: string[];
    included_terminal_ids?: string[] | null;
    excluded_terminal_ids?: string[];
    included_channels?: string[] | null;
    excluded_channels?: string[];
    included_order_types?: string[] | null;
    excluded_order_types?: string[];
    requires_verified_identity?: boolean;
    included_customer_group_ids?: string[] | null;
    excluded_customer_group_ids?: string[];
    group_match_mode?: 'any' | 'all';
    requires_first_order?: boolean;
    requires_delivery_serviceability?: boolean;
}

export interface PromotionEvaluationContext {
    branch_id?: string | null;
    terminal_id?: string | null;
    terminal_branch_id?: string | null;
    sales_channel?: string | null;
    order_type?: string | null;
    verified_customer_id?: string | null;
    identity_verified?: boolean;
    membership_verified?: boolean;
    customer_group_ids?: string[];
    order_history_available?: boolean;
    prior_completed_orders?: number;
    delivery_provider_available?: boolean;
    delivery_serviceable?: boolean;
}

function evalIncludeExclude(
    actual: string | null | undefined,
    included: string[] | null | undefined,
    excluded: string[] | undefined,
    notEligibleCode: string,
    unknownCode: string,
): { satisfied: boolean; reason_code: string } {
    const exc = excluded ?? [];
    if ((included === null || included === undefined) && exc.length === 0) {
        return { satisfied: true, reason_code: 'UNRESTRICTED' };
    }
    if (!actual) {
        return { satisfied: false, reason_code: unknownCode };
    }
    if (exc.includes(actual)) {
        return { satisfied: false, reason_code: notEligibleCode };
    }
    if (included !== null && included !== undefined) {
        if (included.length === 0 || !included.includes(actual)) {
            return { satisfied: false, reason_code: notEligibleCode };
        }
    }
    return { satisfied: true, reason_code: 'SATISFIED' };
}

export function evaluatePromotionContext(
    conditions: PromotionContextConditions,
    context: PromotionEvaluationContext,
): { eligible: boolean; reason_code: string } {
    const branchRes = evalIncludeExclude(context.branch_id, conditions.included_branch_ids, conditions.excluded_branch_ids, 'BRANCH_NOT_ELIGIBLE', 'BRANCH_UNKNOWN');
    if (!branchRes.satisfied) return { eligible: false, reason_code: branchRes.reason_code };

    if ((conditions.included_terminal_ids && conditions.included_terminal_ids.length > 0) || (conditions.excluded_terminal_ids && conditions.excluded_terminal_ids.length > 0)) {
        if (context.terminal_id && context.terminal_branch_id && context.branch_id && context.terminal_branch_id !== context.branch_id) {
            return { eligible: false, reason_code: 'TERMINAL_BRANCH_MISMATCH' };
        }
        const termRes = evalIncludeExclude(context.terminal_id, conditions.included_terminal_ids, conditions.excluded_terminal_ids, 'TERMINAL_NOT_ELIGIBLE', 'TERMINAL_UNKNOWN');
        if (!termRes.satisfied) return { eligible: false, reason_code: termRes.reason_code };
    }

    const chanRes = evalIncludeExclude(context.sales_channel, conditions.included_channels, conditions.excluded_channels, 'CHANNEL_NOT_ELIGIBLE', 'CHANNEL_UNKNOWN');
    if (!chanRes.satisfied) return { eligible: false, reason_code: chanRes.reason_code };

    const otRes = evalIncludeExclude(context.order_type, conditions.included_order_types, conditions.excluded_order_types, 'ORDER_TYPE_NOT_ELIGIBLE', 'ORDER_TYPE_UNKNOWN');
    if (!otRes.satisfied) return { eligible: false, reason_code: otRes.reason_code };

    const needsCust = Boolean(conditions.requires_verified_identity)
        || conditions.included_customer_group_ids !== undefined
        || (conditions.excluded_customer_group_ids && conditions.excluded_customer_group_ids.length > 0)
        || Boolean(conditions.requires_first_order);

    const identityVerified = context.identity_verified ?? Boolean(context.verified_customer_id);
    if (needsCust && !identityVerified) {
        return { eligible: false, reason_code: 'IDENTITY_UNVERIFIED' };
    }

    if (conditions.included_customer_group_ids !== undefined || (conditions.excluded_customer_group_ids && conditions.excluded_customer_group_ids.length > 0)) {
        if (!context.membership_verified) {
            return { eligible: false, reason_code: 'MEMBERSHIP_UNVERIFIED' };
        }
        const custGroups = context.customer_group_ids ?? [];
        const exc = conditions.excluded_customer_group_ids ?? [];
        if (exc.some((g) => custGroups.includes(g))) {
            return { eligible: false, reason_code: 'CUSTOMER_GROUP_EXCLUDED' };
        }
        if (conditions.included_customer_group_ids !== null && conditions.included_customer_group_ids !== undefined) {
            const inc = conditions.included_customer_group_ids;
            if (inc.length === 0) return { eligible: false, reason_code: 'CUSTOMER_GROUP_NOT_ELIGIBLE' };
            const matched = conditions.group_match_mode === 'all'
                ? inc.every((g) => custGroups.includes(g))
                : inc.some((g) => custGroups.includes(g));
            if (!matched) return { eligible: false, reason_code: 'CUSTOMER_GROUP_NOT_ELIGIBLE' };
        }
    }

    if (conditions.requires_first_order) {
        if (!context.order_history_available) return { eligible: false, reason_code: 'ORDER_HISTORY_UNAVAILABLE' };
        if ((context.prior_completed_orders ?? 0) > 0) return { eligible: false, reason_code: 'NOT_FIRST_ORDER' };
    }

    if (conditions.requires_delivery_serviceability) {
        if (!context.delivery_provider_available) return { eligible: false, reason_code: 'DELIVERY_ELIGIBILITY_UNAVAILABLE' };
        if (!context.delivery_serviceable) return { eligible: false, reason_code: 'DELIVERY_UNSERVICEABLE' };
    }

    return { eligible: true, reason_code: 'CONTEXT_SATISFIED' };
}
