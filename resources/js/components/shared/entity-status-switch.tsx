import { cn } from '@/lib/utils';

interface EntityStatusSwitchProps {
    checked: boolean;
    onToggle: () => void;
    disabled?: boolean;
    processing?: boolean;
    label?: string;
    ariaLabel: string;
}

export function EntityStatusSwitch({
    checked,
    onToggle,
    disabled = false,
    processing = false,
    label,
    ariaLabel,
}: EntityStatusSwitchProps) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={checked}
            aria-label={ariaLabel}
            disabled={disabled || processing}
            onClick={onToggle}
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border border-[#E8E4DA] bg-white/90 px-2 py-0.5 text-[11px] font-medium transition-colors duration-200 hover:bg-[#F1EEE5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#24432B] dark:border-[#34452D] dark:bg-[#19271C]/90 dark:hover:bg-[#293326] dark:focus-visible:ring-[#CADFA4]',
                (disabled || processing) && 'cursor-not-allowed opacity-60',
            )}
        >
            <span
                className={cn(
                    'relative inline-flex h-4 w-7 shrink-0 items-center rounded-full transition-colors duration-250 ease-[cubic-bezier(0.22,1,0.36,1)]',
                    checked
                        ? 'bg-[#24432B] dark:bg-[#CADFA4]'
                        : 'bg-[#D6D1C4] dark:bg-[#34452D]',
                )}
            >
                <span
                    className={cn(
                        'inline-block h-3 w-3 transform rounded-full bg-white shadow-sm transition-transform duration-250 ease-[cubic-bezier(0.22,1,0.36,1)] dark:bg-[#19271C]',
                        checked ? 'translate-x-3.5' : 'translate-x-0.5',
                    )}
                />
            </span>
            {label && (
                <span className="capitalize text-[#203324] dark:text-[#EFF3E9]">
                    {processing ? 'Updating…' : label}
                </span>
            )}
        </button>
    );
}
