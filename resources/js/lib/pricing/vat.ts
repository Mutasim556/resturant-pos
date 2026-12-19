import { assertSafePence } from './money';

export function roundHalfUpDiv(numerator: number, denominator: number): number {
    if (denominator <= 0) {
        throw new Error('Denominator must be positive.');
    }
    return Math.floor((numerator * 2 + denominator) / (denominator * 2));
}

export function calculateInclusiveLine(grossPence: number, rateBps: number, treatment: string) {
    assertSafePence(grossPence);
    if (treatment === 'unknown') {
        throw new Error('UNRESOLVED_TAX_TREATMENT: Cannot calculate VAT for unknown treatment.');
    }
    if (['zero_rated', 'exempt', 'outside_scope', 'non_registered'].includes(treatment) || rateBps === 0) {
        return { gross_pence: grossPence, net_pence: grossPence, vat_pence: 0, rate_bps: 0, treatment };
    }
    const vatPence = roundHalfUpDiv(grossPence * rateBps, 10000 + rateBps);
    const netPence = grossPence - vatPence;
    return { gross_pence: grossPence, net_pence: netPence, vat_pence: vatPence, rate_bps: rateBps, treatment };
}

export function allocateMixedSupplies(
    totalGrossPence: number,
    supplies: Array<{ id: string; weight: number; rate_bps: number; treatment: string }>
) {
    assertSafePence(totalGrossPence);
    const totalWeight = supplies.reduce((acc, s) => acc + s.weight, 0);
    if (totalWeight <= 0) {
        throw new Error('MISSING_ALLOCATION_BASIS: Total weight must be positive.');
    }

    const floors = supplies.map((s) => Math.floor((totalGrossPence * s.weight) / totalWeight));
    const remainders = supplies.map((s, idx) => ({
        idx,
        rem: (totalGrossPence * s.weight) % totalWeight,
        id: s.id,
    }));

    const leftover = totalGrossPence - floors.reduce((a, b) => a + b, 0);
    remainders.sort((a, b) => (b.rem !== a.rem ? b.rem - a.rem : a.id.localeCompare(b.id)));
    for (let i = 0; i < leftover; i++) {
        floors[remainders[i].idx]++;
    }

    let totalNet = 0;
    let totalVat = 0;
    const results = supplies.map((s, idx) => {
        const calc = calculateInclusiveLine(floors[idx], s.rate_bps, s.treatment);
        totalNet += calc.net_pence;
        totalVat += calc.vat_pence;
        return { ...calc, id: s.id };
    });

    return { gross_pence: totalGrossPence, net_pence: totalNet, vat_pence: totalVat, supplies: results };
}
