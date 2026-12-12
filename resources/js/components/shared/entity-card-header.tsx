import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { ENTITY_CARD_PALETTES, type EntityCardVariant } from '@/components/shared/animated-entity-card';
import { cn } from '@/lib/utils';

interface EntityCardHeaderProps {
    variant: EntityCardVariant;
    icon: LucideIcon;
    title: string;
    subtitle?: string;
    badge?: ReactNode;
    status?: ReactNode;
}

export function EntityCardHeader({
    variant,
    icon: Icon,
    title,
    subtitle,
    badge,
    status,
}: EntityCardHeaderProps) {
    const palette = ENTITY_CARD_PALETTES[variant];

    return (
        <div
            className={cn(
                'relative overflow-hidden px-5 py-3.5',
                palette.headerGradient,
            )}
        >
            {/* Decorative background shapes */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -right-7 -top-7 h-28 w-28 rounded-full bg-white/15 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:translate-x-1 group-hover:-translate-y-1 dark:bg-white/10"
            />
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -bottom-10 right-8 h-24 w-24 rounded-full bg-white/15 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:-translate-x-1 group-hover:-translate-y-1 dark:bg-white/10"
            />
            <div
                aria-hidden="true"
                className="pointer-events-none absolute right-4 top-4 h-12 w-12 rounded-full border border-white/25 bg-white/10 dark:border-white/10 dark:bg-white/5"
            />

            <div className="relative z-10 flex flex-col gap-2.5">
                <div className="flex items-start justify-between gap-2.5">
                    <div className="flex min-w-0 flex-1 items-center gap-3">
                        <span
                            aria-hidden="true"
                            className={cn(
                                'flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl shadow-sm ring-1 ring-inset ring-white/40 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-105 group-hover:rotate-3 dark:ring-white/15',
                                palette.iconBg,
                                palette.iconFg,
                            )}
                        >
                            <Icon className="h-6 w-6" />
                        </span>

                        <div className="min-w-0 flex-1">
                            <h3
                                title={title}
                                className={cn(
                                    'truncate text-[17px] font-bold leading-snug tracking-tight',
                                    palette.primaryText,
                                )}
                            >
                                {title}
                            </h3>
                            {(subtitle || badge) && (
                                <div className="mt-1 flex flex-wrap items-center gap-2">
                                    {subtitle && (
                                        <p
                                            className={cn(
                                                'text-xs font-medium tracking-wider uppercase',
                                                palette.secondaryText,
                                            )}
                                        >
                                            {subtitle}
                                        </p>
                                    )}
                                    {badge}
                                </div>
                            )}
                        </div>
                    </div>

                    {status && <div className="shrink-0">{status}</div>}
                </div>
            </div>
        </div>
    );
}
