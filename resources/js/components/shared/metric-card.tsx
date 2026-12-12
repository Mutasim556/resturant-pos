import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';

export type MetricVariant =
    | 'neutral'
    | 'success'
    | 'warning'
    | 'danger'
    | 'info'
    | 'emerald-teal'
    | 'blue-indigo'
    | 'violet-purple'
    | 'amber-orange'
    | 'pink-rose'
    | 'cyan-blue';

export interface MetricCardProps {
    title: string;
    value?: string | number;
    icon?: LucideIcon;
    description?: string;
    variant?: MetricVariant;
    loading?: boolean;
    unavailable?: boolean;
    action?: ReactNode;
}

const variantClasses: Record<MetricVariant, string> = {
    neutral: 'border-border bg-card',
    success: 'border-emerald-500/30 bg-card',
    warning: 'border-amber-500/30 bg-card',
    danger: 'border-red-500/30 bg-card',
    info: 'border-cyan-500/30 bg-card',
    'emerald-teal': 'border-0 bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md',
    'blue-indigo': 'border-0 bg-gradient-to-br from-blue-500 to-indigo-600 text-white shadow-md',
    'violet-purple': 'border-0 bg-gradient-to-br from-violet-500 to-purple-600 text-white shadow-md',
    'amber-orange': 'border-0 bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-md',
    'pink-rose': 'border-0 bg-gradient-to-br from-pink-500 to-rose-600 text-white shadow-md',
    'cyan-blue': 'border-0 bg-gradient-to-br from-cyan-500 to-blue-600 text-white shadow-md',
};

const isGradient = (v: MetricVariant) =>
    ['emerald-teal', 'blue-indigo', 'violet-purple', 'amber-orange', 'pink-rose', 'cyan-blue'].includes(v);

export function MetricCard({
    title,
    value,
    icon: Icon,
    description,
    variant = 'neutral',
    loading = false,
    unavailable = false,
    action,
}: MetricCardProps) {
    const gradient = isGradient(variant);

    return (
        <Card className={`transition-all duration-200 hover:shadow-lg ${variantClasses[variant]}`}>
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                <CardTitle className={`text-sm font-medium ${gradient ? 'text-white/90' : 'text-muted-foreground'}`}>
                    {title}
                </CardTitle>
                {Icon && (
                    <span className={`inline-flex h-8 w-8 items-center justify-center rounded-lg ${gradient ? 'bg-white/20 text-white' : 'bg-muted text-muted-foreground'}`}>
                        <Icon className="h-4 w-4" aria-hidden="true" />
                    </span>
                )}
            </CardHeader>
            <CardContent>
                {loading ? (
                    <Skeleton className="h-7 w-24" />
                ) : unavailable ? (
                    <div className={`text-sm font-medium ${gradient ? 'text-white/80' : 'text-muted-foreground'}`}>
                        Unavailable
                    </div>
                ) : (
                    <div className="text-2xl font-bold tabular-nums">{value ?? '—'}</div>
                )}
                {description && (
                    <p className={`mt-1 text-xs ${gradient ? 'text-white/80' : 'text-muted-foreground'}`}>
                        {description}
                    </p>
                )}
                {action && <div className="mt-3">{action}</div>}
            </CardContent>
        </Card>
    );
}

export function MetricCardGrid({ children }: { children: ReactNode }) {
    return (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {children}
        </div>
    );
}
