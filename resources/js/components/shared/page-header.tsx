import type { ReactNode } from 'react';

export interface PageHeaderProps {
    title: string;
    description?: string;
    status?: ReactNode;
    primaryAction?: ReactNode;
    secondaryActions?: ReactNode;
}

export function PageHeader({
    title,
    description,
    status,
    primaryAction,
    secondaryActions,
}: PageHeaderProps) {
    return (
        <div className="flex flex-col gap-3 border-b pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="space-y-1">
                <div className="flex flex-wrap items-center gap-2.5">
                    <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                    {status}
                </div>
                {description && (
                    <p className="text-sm text-muted-foreground">{description}</p>
                )}
            </div>
            {(secondaryActions || primaryAction) && (
                <div className="flex flex-wrap items-center gap-2">
                    {secondaryActions}
                    {primaryAction}
                </div>
            )}
        </div>
    );
}
