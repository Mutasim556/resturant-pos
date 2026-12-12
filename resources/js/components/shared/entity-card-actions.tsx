import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

interface EntityCardActionsProps {
    left: ReactNode;
    right?: ReactNode;
    className?: string;
}

export function EntityCardActions({ left, right, className }: EntityCardActionsProps) {
    return (
        <div
            className={cn(
                'flex flex-wrap items-center justify-between gap-2 border-t border-black/8 px-5 py-3.5 dark:border-white/10',
                className,
            )}
        >
            <div className="flex items-center gap-2">{left}</div>
            {right && <div className="flex items-center gap-2">{right}</div>}
        </div>
    );
}
