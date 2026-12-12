import { Input } from '@/components/ui/input';

export function formatGbpPence(pence: number): string {
    return new Intl.NumberFormat('en-GB', {
        style: 'currency',
        currency: 'GBP',
    }).format(pence / 100);
}

export interface MonetaryInputProps {
    id?: string;
    valuePence: number | null;
    onChangePence: (pence: number | null) => void;
    disabled?: boolean;
    placeholder?: string;
}

export function MonetaryInput({
    id,
    valuePence,
    onChangePence,
    disabled = false,
    placeholder = '0.00',
}: MonetaryInputProps) {
    const displayValue = valuePence === null ? '' : (valuePence / 100).toFixed(2);

    return (
        <div className="relative">
            <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground">
                £
            </span>
            <Input
                id={id}
                type="number"
                step="0.01"
                min="0"
                disabled={disabled}
                placeholder={placeholder}
                value={displayValue}
                onChange={(e) => {
                    const raw = e.target.value;
                    if (raw === '') {
                        onChangePence(null);
                        return;
                    }
                    const parsed = Number.parseFloat(raw);
                    if (!Number.isNaN(parsed)) {
                        onChangePence(Math.round(parsed * 100));
                    }
                }}
                className="pl-7 tabular-nums"
            />
        </div>
    );
}
