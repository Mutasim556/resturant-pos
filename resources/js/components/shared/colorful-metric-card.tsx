import { motion, useReducedMotion } from 'motion/react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { AnimatedNumber } from '@/components/theme/AnimatedNumber';
import { cn } from '@/lib/utils';

export type ColorfulMetricVariant =
    | 'sage'
    | 'emerald'
    | 'amber'
    | 'coral'
    | 'blue'
    | 'violet'
    | 'cyan'
    | 'rose'
    | 'orange';

interface VariantStyles {
    card: string;
    iconBox: string;
    text: string;
    title: string;
    shadow: string;
    ring: string;
}

const VARIANT_MAP: Record<ColorfulMetricVariant, VariantStyles> = {
    sage: {
        card: 'bg-gradient-to-br from-[#DCECC1] to-[#B8D68D] border-[#B4CE8D] dark:from-[#263D24] dark:to-[#405C32] dark:border-[#3A562E]',
        iconBox: 'bg-[#A5C87B]/90 text-[#203D24] dark:bg-[#4E6E3E]/85 dark:text-[#DCECC1]',
        text: 'text-[#203D24] dark:text-[#DCECC1]',
        title: 'text-[#203D24]/80 dark:text-[#DCECC1]/85',
        shadow: 'shadow-[0_10px_28px_-10px_rgba(101,138,59,0.38)] hover:shadow-[0_18px_36px_-10px_rgba(101,138,59,0.5)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
        ring: 'focus-visible:ring-[#203D24] dark:focus-visible:ring-[#DCECC1]',
    },
    emerald: {
        card: 'bg-gradient-to-br from-[#D1FAE5] to-[#86D7B5] border-[#9DDDC3] dark:from-[#143D32] dark:to-[#205C47] dark:border-[#24664F]',
        iconBox: 'bg-[#6BC9A3]/90 text-[#064E3B] dark:bg-[#297057]/85 dark:text-[#B9F6D9]',
        text: 'text-[#064E3B] dark:text-[#B9F6D9]',
        title: 'text-[#064E3B]/80 dark:text-[#B9F6D9]/85',
        shadow: 'shadow-[0_10px_28px_-10px_rgba(16,185,129,0.34)] hover:shadow-[0_18px_36px_-10px_rgba(16,185,129,0.48)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
        ring: 'focus-visible:ring-[#064E3B] dark:focus-visible:ring-[#B9F6D9]',
    },
    amber: {
        card: 'bg-gradient-to-br from-[#FEF3C7] to-[#F5D477] border-[#E8CD83] dark:from-[#493B18] dark:to-[#675321] dark:border-[#705A24]',
        iconBox: 'bg-[#EFC45B]/90 text-[#713F12] dark:bg-[#7A6228]/85 dark:text-[#FCE7A4]',
        text: 'text-[#713F12] dark:text-[#FCE7A4]',
        title: 'text-[#713F12]/80 dark:text-[#FCE7A4]/85',
        shadow: 'shadow-[0_10px_28px_-10px_rgba(217,119,6,0.32)] hover:shadow-[0_18px_36px_-10px_rgba(217,119,6,0.46)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
        ring: 'focus-visible:ring-[#713F12] dark:focus-visible:ring-[#FCE7A4]',
    },
    coral: {
        card: 'bg-gradient-to-br from-[#FFE4D6] to-[#F2AC96] border-[#EAB5A4] dark:from-[#492D25] dark:to-[#694034] dark:border-[#724639]',
        iconBox: 'bg-[#EBA18B]/90 text-[#7C2D12] dark:bg-[#7D4D3F]/85 dark:text-[#FFD4C2]',
        text: 'text-[#7C2D12] dark:text-[#FFD4C2]',
        title: 'text-[#7C2D12]/80 dark:text-[#FFD4C2]/85',
        shadow: 'shadow-[0_10px_28px_-10px_rgba(234,88,12,0.3)] hover:shadow-[0_18px_36px_-10px_rgba(234,88,12,0.44)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
        ring: 'focus-visible:ring-[#7C2D12] dark:focus-visible:ring-[#FFD4C2]',
    },
    blue: {
        card: 'bg-gradient-to-br from-[#DBEAFE] to-[#93C5FD] border-[#9EC5FA] dark:from-[#172C4B] dark:to-[#1E3F6E] dark:border-[#264D85]',
        iconBox: 'bg-[#7BB3FA]/90 text-[#1E3A8A] dark:bg-[#295491]/85 dark:text-[#DBEAFE]',
        text: 'text-[#1E3A8A] dark:text-[#DBEAFE]',
        title: 'text-[#1E3A8A]/80 dark:text-[#DBEAFE]/85',
        shadow: 'shadow-[0_10px_28px_-10px_rgba(59,130,246,0.32)] hover:shadow-[0_18px_36px_-10px_rgba(59,130,246,0.46)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
        ring: 'focus-visible:ring-[#1E3A8A] dark:focus-visible:ring-[#DBEAFE]',
    },
    violet: {
        card: 'bg-gradient-to-br from-[#EDE9FE] to-[#C4B5FD] border-[#C9BCFA] dark:from-[#2C1F4D] dark:to-[#432E73] dark:border-[#503888]',
        iconBox: 'bg-[#B19DFA]/90 text-[#4C1D95] dark:bg-[#573D93]/85 dark:text-[#EDE9FE]',
        text: 'text-[#4C1D95] dark:text-[#EDE9FE]',
        title: 'text-[#4C1D95]/80 dark:text-[#EDE9FE]/85',
        shadow: 'shadow-[0_10px_28px_-10px_rgba(139,92,246,0.32)] hover:shadow-[0_18px_36px_-10px_rgba(139,92,246,0.46)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
        ring: 'focus-visible:ring-[#4C1D95] dark:focus-visible:ring-[#EDE9FE]',
    },
    cyan: {
        card: 'bg-gradient-to-br from-[#CFFAFE] to-[#7DD3FC] border-[#8AD8F8] dark:from-[#133847] dark:to-[#1C5266] dark:border-[#23637A]',
        iconBox: 'bg-[#67C6EE]/90 text-[#164E63] dark:bg-[#24667E]/85 dark:text-[#CFFAFE]',
        text: 'text-[#164E63] dark:text-[#CFFAFE]',
        title: 'text-[#164E63]/80 dark:text-[#CFFAFE]/85',
        shadow: 'shadow-[0_10px_28px_-10px_rgba(6,182,212,0.32)] hover:shadow-[0_18px_36px_-10px_rgba(6,182,212,0.46)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
        ring: 'focus-visible:ring-[#164E63] dark:focus-visible:ring-[#CFFAFE]',
    },
    rose: {
        card: 'bg-gradient-to-br from-[#FFE4E6] to-[#FDA4AF] border-[#F8A9B4] dark:from-[#4A1D29] dark:to-[#6E2A3C] dark:border-[#803247]',
        iconBox: 'bg-[#F98B9A]/90 text-[#881337] dark:bg-[#87344A]/85 dark:text-[#FFE4E6]',
        text: 'text-[#881337] dark:text-[#FFE4E6]',
        title: 'text-[#881337]/80 dark:text-[#FFE4E6]/85',
        shadow: 'shadow-[0_10px_28px_-10px_rgba(244,63,94,0.32)] hover:shadow-[0_18px_36px_-10px_rgba(244,63,94,0.46)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
        ring: 'focus-visible:ring-[#881337] dark:focus-visible:ring-[#FFE4E6]',
    },
    orange: {
        card: 'bg-gradient-to-br from-[#FFEDD5] to-[#FDBA74] border-[#F7BE84] dark:from-[#4A2B16] dark:to-[#6E4020] dark:border-[#804B26]',
        iconBox: 'bg-[#F8A95C]/90 text-[#7C2D12] dark:bg-[#854E27]/85 dark:text-[#FFEDD5]',
        text: 'text-[#7C2D12] dark:text-[#FFEDD5]',
        title: 'text-[#7C2D12]/80 dark:text-[#FFEDD5]/85',
        shadow: 'shadow-[0_10px_28px_-10px_rgba(249,115,22,0.32)] hover:shadow-[0_18px_36px_-10px_rgba(249,115,22,0.46)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
        ring: 'focus-visible:ring-[#7C2D12] dark:focus-visible:ring-[#FFEDD5]',
    },
};

export interface ColorfulMetricCardProps {
    title: string;
    value: number;
    icon: LucideIcon;
    variant: ColorfulMetricVariant;
    description?: ReactNode;
    animated?: boolean;
    loading?: boolean;
    disabled?: boolean;
    onClick?: () => void;
    index?: number;
    className?: string;
}

export function ColorfulMetricCard({
    title,
    value,
    icon: Icon,
    variant,
    description,
    animated = true,
    loading = false,
    disabled = false,
    onClick,
    index = 0,
    className,
}: ColorfulMetricCardProps) {
    const prefersReducedMotion = useReducedMotion();
    const styles = VARIANT_MAP[variant];
    const isInteractive = Boolean(onClick) && !disabled;

    return (
        <motion.div
            initial={
                prefersReducedMotion || !animated
                    ? false
                    : { opacity: 0, y: 15, scale: 0.97 }
            }
            animate={{ opacity: 1, y: 0, scale: 1 }}
            transition={{
                duration: prefersReducedMotion ? 0 : 0.4,
                delay: prefersReducedMotion ? 0 : index * 0.08,
                ease: [0.22, 1, 0.36, 1],
            }}
            whileHover={
                prefersReducedMotion || disabled
                    ? undefined
                    : { y: -4, scale: 1.015 }
            }
            onClick={isInteractive ? onClick : undefined}
            role={isInteractive ? 'button' : undefined}
            tabIndex={isInteractive ? 0 : undefined}
            onKeyDown={
                isInteractive
                    ? (e) => {
                          if (e.key === 'Enter' || e.key === ' ') {
                              e.preventDefault();
                              onClick?.();
                          }
                      }
                    : undefined
            }
            aria-disabled={disabled || undefined}
            className={cn(
                'group relative flex min-h-[150px] flex-col justify-between overflow-hidden rounded-[20px] border p-6 transition-[box-shadow,background-position] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]',
                styles.card,
                styles.shadow,
                isInteractive && [
                    'cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2',
                    styles.ring,
                ],
                disabled && 'pointer-events-none opacity-60',
                className,
            )}
        >
            {/* Decorative background shapes */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/15 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:translate-x-1 group-hover:-translate-y-1 dark:bg-white/10"
            />
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -bottom-10 right-6 h-28 w-28 rounded-full bg-white/20 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:-translate-x-1.5 group-hover:-translate-y-1 dark:bg-white/10"
            />
            <div
                aria-hidden="true"
                className="pointer-events-none absolute bottom-3 right-3 h-14 w-14 rounded-full border border-white/25 bg-white/10 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-110 dark:border-white/10 dark:bg-white/5"
            />

            {/* Header: Title + Upper-right icon container */}
            <div className="relative z-10 flex items-start justify-between gap-3">
                <span
                    className={cn(
                        'text-[13px] font-semibold uppercase tracking-wider',
                        styles.title,
                    )}
                >
                    {title}
                </span>
                <span
                    aria-hidden="true"
                    className={cn(
                        'flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl shadow-sm ring-1 ring-inset ring-white/40 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-105 group-hover:rotate-3 dark:ring-white/15',
                        styles.iconBox,
                    )}
                >
                    <Icon className="h-6 w-6" />
                </span>
            </div>

            {/* Value & optional description */}
            <div className="relative z-10 mt-3">
                {loading ? (
                    <div className="h-11 w-20 animate-pulse rounded-lg bg-white/30 dark:bg-white/15" />
                ) : (
                    <div
                        className={cn(
                            'text-[40px] font-bold leading-none tabular-nums tracking-tight',
                            styles.text,
                        )}
                    >
                        {animated ? (
                            <AnimatedNumber value={value} duration={680} />
                        ) : (
                            value
                        )}
                    </div>
                )}
                {description && (
                    <p className={cn('mt-2 text-xs font-medium', styles.title)}>
                        {description}
                    </p>
                )}
            </div>
        </motion.div>
    );
}
