import { AlertTriangle, Inbox, ShieldAlert, WifiOff } from 'lucide-react';
import type { ReactNode } from 'react';
import { Skeleton } from '@/components/ui/skeleton';

export function LoadingSkeleton({ rows = 4 }: { rows?: number }) {
    return (
        <div className="space-y-3" role="status" aria-label="Loading">
            {Array.from({ length: rows }).map((_, i) => (
                <Skeleton key={i} className="h-10 w-full" />
            ))}
        </div>
    );
}

export function EmptyState({
    title,
    description,
    action,
}: {
    title: string;
    description?: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center justify-center rounded-xl border border-dashed p-8 text-center">
            <Inbox className="mb-3 h-8 w-8 text-muted-foreground" aria-hidden="true" />
            <h3 className="text-sm font-semibold">{title}</h3>
            {description && <p className="mt-1 max-w-sm text-xs text-muted-foreground">{description}</p>}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}

export function ErrorState({
    title = 'Unable to load data',
    description,
    action,
}: {
    title?: string;
    description?: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center justify-center rounded-xl border border-red-200 bg-red-50/50 p-8 text-center dark:border-red-900 dark:bg-red-950/20">
            <AlertTriangle className="mb-3 h-8 w-8 text-red-600 dark:text-red-400" aria-hidden="true" />
            <h3 className="text-sm font-semibold text-red-900 dark:text-red-200">{title}</h3>
            {description && <p className="mt-1 max-w-sm text-xs text-red-700 dark:text-red-300">{description}</p>}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}

export function PermissionDenied({
    description = 'You do not have permission to view or perform this action.',
}: {
    description?: string;
}) {
    return (
        <div className="flex flex-col items-center justify-center rounded-xl border p-8 text-center">
            <ShieldAlert className="mb-3 h-8 w-8 text-amber-600" aria-hidden="true" />
            <h3 className="text-sm font-semibold">Access Denied</h3>
            <p className="mt-1 max-w-sm text-xs text-muted-foreground">{description}</p>
        </div>
    );
}

export function OfflineState({
    description = 'This feature requires an active connection to the branch or cloud server.',
}: {
    description?: string;
}) {
    return (
        <div className="flex flex-col items-center justify-center rounded-xl border border-dashed p-8 text-center">
            <WifiOff className="mb-3 h-8 w-8 text-muted-foreground" aria-hidden="true" />
            <h3 className="text-sm font-semibold">Unavailable Offline</h3>
            <p className="mt-1 max-w-sm text-xs text-muted-foreground">{description}</p>
        </div>
    );
}
