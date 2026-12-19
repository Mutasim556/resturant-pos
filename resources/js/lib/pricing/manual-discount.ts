export type ManualDiscountType = 'percentage' | 'fixed_amount';

export function calculateManualDiscountPence(
    discountType: ManualDiscountType,
    requestedValue: number,
    eligibleSubtotalPence: number
): number {
    if (eligibleSubtotalPence <= 0 || requestedValue <= 0) {
        return 0;
    }
    if (discountType === 'percentage') {
        return Math.floor((eligibleSubtotalPence * requestedValue + 5000) / 10000);
    }
    return requestedValue;
}
