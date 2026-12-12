import { AlertCircle, CheckCircle2, Clock, WifiOff } from 'lucide-react';
import { Badge } from '@/components/ui/badge';

export type StatusTone = 'neutral' | 'success' | 'warning' | 'danger' | 'info' | 'offline';

const toneStyles: Record<StatusTone, string> = {
    neutral: 'bg-secondary text-secondary-foreground',
    success: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
    warning: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    danger: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300',
    info: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-950 dark:text-cyan-300',
    offline: 'bg-slate-200 text-slate-800 dark:bg-slate-800 dark:text-slate-200',
};

const toneIcons: Record<StatusTone, typeof CheckCircle2> = {
    neutral: Clock,
    success: CheckCircle2,
    warning: AlertCircle,
    danger: AlertCircle,
    info: Clock,
    offline: WifiOff,
};

export function StatusBadge({ label, tone = 'neutral' }: { label: string; tone?: StatusTone }) {
    const Icon = toneIcons[tone];
    return (
        <Badge variant="outline" className={`gap-1.5 border-transparent ${toneStyles[tone]}`}>
            <Icon className="h-3.5 w-3.5" aria-hidden="true" />
            <span>{label}</span>
        </Badge>
    );
}
