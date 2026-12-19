export const COUPON_MAX_LENGTH = 32;

export function normalizeCouponCode(rawCode: string): string {
    const trimmed = rawCode.trim();
    if (!trimmed) {
        throw new Error('Coupon code cannot be empty.');
    }
    if (trimmed.length > COUPON_MAX_LENGTH) {
        throw new Error(`Coupon code exceeds maximum length of ${COUPON_MAX_LENGTH} characters.`);
    }
    const upper = trimmed.toUpperCase();
    if (!/^[A-Z0-9_-]+$/.test(upper)) {
        throw new Error('Coupon code contains invalid characters or internal whitespace.');
    }
    return upper;
}

export interface CouponPreviewState {
    normalized_code: string;
    total_limit: number | null;
    committed_count: number;
    reserved_count: number;
    per_customer_limit: number | null;
    customer_used_count?: number;
    requires_verified_identity: boolean;
    requires_first_order: boolean;
}

export function checkCouponQuotaPreview(
    coupon: CouponPreviewState,
    context: {
        verified_customer_id?: string | null;
        order_history_available?: boolean;
        prior_completed_orders?: number;
    } = {},
): { eligible: boolean; reason_code: string } {
    if (coupon.total_limit !== null) {
        const used = coupon.committed_count + coupon.reserved_count;
        if (coupon.total_limit === 0 || used >= coupon.total_limit) {
            return { eligible: false, reason_code: 'COUPON_QUOTA_EXHAUSTED' };
        }
    }

    if (coupon.requires_verified_identity && !context.verified_customer_id) {
        return { eligible: false, reason_code: 'IDENTITY_UNVERIFIED' };
    }

    if (coupon.per_customer_limit !== null) {
        if (!context.verified_customer_id) {
            return { eligible: false, reason_code: 'IDENTITY_UNVERIFIED' };
        }
        const custUsed = coupon.customer_used_count ?? 0;
        if (coupon.per_customer_limit === 0 || custUsed >= coupon.per_customer_limit) {
            return { eligible: false, reason_code: 'CUSTOMER_QUOTA_EXHAUSTED' };
        }
    }

    if (coupon.requires_first_order) {
        if (!context.verified_customer_id) {
            return { eligible: false, reason_code: 'IDENTITY_UNVERIFIED' };
        }
        if (!context.order_history_available) {
            return { eligible: false, reason_code: 'ORDER_HISTORY_UNAVAILABLE' };
        }
        if ((context.prior_completed_orders ?? 0) > 0) {
            return { eligible: false, reason_code: 'NOT_FIRST_ORDER' };
        }
    }

    return { eligible: true, reason_code: 'QUOTA_AVAILABLE' };
}
