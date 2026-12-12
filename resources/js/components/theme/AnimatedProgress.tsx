interface AnimatedProgressProps {
    value: number;
    max?: number;
    label?: string;
    className?: string;
}

export function AnimatedProgress({
    value,
    max = 100,
    label,
    className = '',
}: AnimatedProgressProps) {
    const pct = Math.max(0, Math.min(100, max > 0 ? (value / max) * 100 : 0));

    return (
        <div className={`space-y-1.5 ${className}`}>
            {label && (
                <div className="flex justify-between text-xs text-[#73776C] dark:text-[#9FA99B]">
                    <span>{label}</span>
                    <span className="tabular-nums font-medium">{Math.round(pct)}%</span>
                </div>
            )}
            <div
                role="progressbar"
                aria-valuenow={Math.round(pct)}
                aria-valuemin={0}
                aria-valuemax={100}
                className="h-2 w-full overflow-hidden rounded-full bg-[#E8E5DA] dark:bg-[#30392B]"
            >
                <div
                    className="h-full rounded-full bg-[#536B43] transition-all duration-500 ease-out dark:bg-[#BDD594]"
                    style={{ width: `${pct}%` }}
                />
            </div>
        </div>
    );
}
