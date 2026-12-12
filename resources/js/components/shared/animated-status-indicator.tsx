import { cn } from '@/lib/utils';

export type TradingStatusTone = 'OPEN' | 'CLOSED' | 'OPENS_LATER' | 'TEMPORARILY_CLOSED' | 'NOT_CONFIGURED';

const STATUS_STYLES: Record<TradingStatusTone, { pill: string; dot: string; label: string }> = {
    OPEN: {
        pill: 'bg-[#D1FAE5] text-[#065F46] dark:bg-[#164E3B] dark:text-[#A7F3D0]',
        dot: 'bg-[#10B981] dark:bg-[#34D399]',
        label: 'Open',
    },
    CLOSED: {
        pill: 'bg-[#F1F0E9] text-[#686D62] dark:bg-[#30372E] dark:text-[#B1B8AC]',
        dot: 'bg-[#9CA3AF] dark:bg-[#9CA3AF]',
        label: 'Closed',
    },
    OPENS_LATER: {
        pill: 'bg-[#FEF3C7] text-[#92400E] dark:bg-[#493B18] dark:text-[#FDE68A]',
        dot: 'bg-[#F59E0B] dark:bg-[#FBBF24]',
        label: 'Opens Later',
    },
    TEMPORARILY_CLOSED: {
        pill: 'bg-[#FCEDE8] text-[#9A3412] dark:bg-[#493126] dark:text-[#FED7AA]',
        dot: 'bg-[#EA580C] dark:bg-[#FB923C]',
        label: 'Temporarily Closed',
    },
    NOT_CONFIGURED: {
        pill: 'bg-[#F1F0E9] text-[#686D62] dark:bg-[#30372E] dark:text-[#B1B8AC]',
        dot: 'bg-[#9CA3AF]',
        label: 'Schedule Not Configured',
    },
};

export function normalizeTradingStatus(raw: string): TradingStatusTone {
    const upper = raw.trim().toUpperCase().replace(/\s+/g, '_');
    if (upper === 'OPEN') return 'OPEN';
    if (upper === 'OPENS_LATER') return 'OPENS_LATER';
    if (upper === 'TEMPORARILY_CLOSED') return 'TEMPORARILY_CLOSED';
    if (upper === 'SCHEDULE_NOT_CONFIGURED' || upper === 'NOT_CONFIGURED') return 'NOT_CONFIGURED';
    return 'CLOSED';
}

interface AnimatedStatusIndicatorProps {
    status: string;
    className?: string;
}

export function AnimatedStatusIndicator({ status, className }: AnimatedStatusIndicatorProps) {
    const tone = normalizeTradingStatus(status);
    const style = STATUS_STYLES[tone];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold tracking-wide transition-colors duration-250',
                style.pill,
                className,
            )}
        >
            <span
                className={cn(
                    'h-2 w-2 rounded-full',
                    style.dot,
                    (tone === 'OPEN' || tone === 'TEMPORARILY_CLOSED') &&
                        'animate-[pulse_2.4s_ease-in-out_infinite] motion-reduce:animate-none',
                )}
                aria-hidden="true"
            />
            <span>{style.label}</span>
        </span>
    );
}
