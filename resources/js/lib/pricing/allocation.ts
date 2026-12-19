export interface AllocationComponent {
    id: string;
    weight_pence: number;
    eligible?: boolean;
}

export function allocateLargestRemainder(totalDiscountPence: number, components: AllocationComponent[]): Record<string, number> {
    if (totalDiscountPence < 0) {
        throw new Error('Discount cannot be negative.');
    }

    const eligible = components
        .filter((c) => (c.eligible ?? true) && c.weight_pence > 0)
        .sort((a, b) => (a.id < b.id ? -1 : a.id > b.id ? 1 : 0));

    const totalWeight = eligible.reduce((sum, c) => sum + c.weight_pence, 0);
    const allocations: Record<string, number> = {};
    for (const c of components) {
        allocations[c.id] = 0;
    }

    if (totalDiscountPence === 0 || totalWeight === 0) {
        return allocations;
    }
    if (totalDiscountPence > totalWeight) {
        throw new Error('INSUFFICIENT_ELIGIBLE_WEIGHT: Discount exceeds total eligible weight.');
    }

    let allocatedSum = 0;
    const remainders = eligible.map((c) => {
        const numerator = totalDiscountPence * c.weight_pence;
        const initial = Math.floor(numerator / totalWeight);
        allocations[c.id] = initial;
        allocatedSum += initial;
        return {
            id: c.id,
            remainder: numerator % totalWeight,
            capacity: c.weight_pence - initial,
        };
    });

    let remainingPennies = totalDiscountPence - allocatedSum;
    remainders.sort((a, b) => {
        if (b.remainder !== a.remainder) return b.remainder - a.remainder;
        return a.id < b.id ? -1 : a.id > b.id ? 1 : 0;
    });

    for (const r of remainders) {
        if (remainingPennies <= 0) break;
        if (r.capacity > 0) {
            allocations[r.id] += 1;
            remainingPennies -= 1;
        }
    }

    return allocations;
}

export function partitionUnits(finalGrossPence: number, quantity: number): number[] {
    if (quantity <= 0) return [];
    const base = Math.floor(finalGrossPence / quantity);
    const rem = finalGrossPence % quantity;
    const lowerUnits = quantity - rem;
    const units: number[] = [];
    for (let i = 0; i < quantity; i++) {
        units.push(i < lowerUnits ? base : base + 1);
    }
    return units;
}
