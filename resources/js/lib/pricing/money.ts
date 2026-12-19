export const MAX_SAFE_PENCE = 100_000_000;
export const MAX_QUANTITY = 10_000;

export function parseGbpToPence(input: string | number): number {
    if (typeof input === 'number') {
        if (!Number.isFinite(input) || !Number.isInteger(input) || input < 0 || input > MAX_SAFE_PENCE) {
            throw new Error('Monetary value out of bounds.');
        }
        return input * 100;
    }

    const raw = input.trim().replace(/^£\s*/, '');
    if (raw === '' || !/^\d+(?:\.\d{1,2})?$/.test(raw)) {
        throw new Error(`Invalid GBP monetary format: '${input}'.`);
    }

    const [poundsStr, penceStr = '0'] = raw.split('.');
    const paddedPence = penceStr.padEnd(2, '0');
    const total = Number(poundsStr) * 100 + Number(paddedPence);

    if (!Number.isSafeInteger(total) || total < 0 || total > MAX_SAFE_PENCE) {
        throw new Error('Monetary value exceeds maximum supported bounds.');
    }

    return total;
}

export function assertSafePence(pence: number): number {
    if (!Number.isInteger(pence) || !Number.isSafeInteger(pence) || pence < 0 || pence > MAX_SAFE_PENCE) {
        throw new Error('Integer-pence value out of bounds.');
    }
    return pence;
}

export function formatPenceToGbp(pence: number): string {
    return `£${(pence / 100).toFixed(2)}`;
}
