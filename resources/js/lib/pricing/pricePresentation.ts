export interface VariantPriceInput {
    price_pence?: number | null;
    is_available?: boolean;
    status?: string;
}

export interface PricePresentationResult {
    display: string;
    min_pence: number | null;
    max_pence: number | null;
    min_display: string;
    max_display: string;
    available_variants_count: number;
    total_variants_count: number;
}

export function formatGbpPence(pence: number): string {
    return `£${(pence / 100).toFixed(2)}`;
}

export function resolveProductPricePresentation(
    basePricePence: number | null | undefined,
    variants: VariantPriceInput[] = [],
    intentionallyFree = false,
): PricePresentationResult {
    if (variants.length > 0) {
        const priced = variants
            .map((v) => v.price_pence)
            .filter((p): p is number => typeof p === 'number' && p >= 0);
        const availableCount = variants.filter(
            (v) => v.is_available === true || (v.status !== undefined && v.status === 'active'),
        ).length;

        if (priced.length === 0) {
            return {
                display: 'Price not configured',
                min_pence: null,
                max_pence: null,
                min_display: 'Price not configured',
                max_display: 'Price not configured',
                available_variants_count: availableCount,
                total_variants_count: variants.length,
            };
        }

        const min = Math.min(...priced);
        const max = Math.max(...priced);
        const minDisp = formatGbpPence(min);
        const maxDisp = formatGbpPence(max);

        return {
            display: min === max ? minDisp : `${minDisp}–${maxDisp}`,
            min_pence: min,
            max_pence: max,
            min_display: minDisp,
            max_display: maxDisp,
            available_variants_count: availableCount,
            total_variants_count: variants.length,
        };
    }

    if (basePricePence === null || basePricePence === undefined || basePricePence < 0) {
        return {
            display: 'Price not configured',
            min_pence: null,
            max_pence: null,
            min_display: 'Price not configured',
            max_display: 'Price not configured',
            available_variants_count: 0,
            total_variants_count: 0,
        };
    }

    if (basePricePence === 0 && !intentionallyFree) {
        return {
            display: 'Price not configured',
            min_pence: null,
            max_pence: null,
            min_display: 'Price not configured',
            max_display: 'Price not configured',
            available_variants_count: 0,
            total_variants_count: 0,
        };
    }

    const formatted = basePricePence === 0 ? 'Free' : formatGbpPence(basePricePence);
    return {
        display: formatted,
        min_pence: basePricePence,
        max_pence: basePricePence,
        min_display: formatted,
        max_display: formatted,
        available_variants_count: 0,
        total_variants_count: 0,
    };
}
