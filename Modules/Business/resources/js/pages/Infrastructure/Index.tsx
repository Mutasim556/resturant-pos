import { Head } from '@inertiajs/react';
import { CheckCircle2, Cloud, Database, RefreshCw, Server, XCircle } from 'lucide-react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';

interface InfrastructureIndexProps {
    report: {
        ready: boolean;
        mode: string;
        node_id: string;
        node_name: string;
        app_version: string;
        schema_version: string;
        checks: Record<string, { ok: boolean; message: string }>;
        capabilities: Record<string, { label: string; enabled: boolean; status: string }>;
    };
}

export default function InfrastructureIndex({ report }: InfrastructureIndexProps) {
    const dbOk = report.checks.database?.ok ?? false;

    return (
        <RestaurantLayout breadcrumbs={[{ title: 'Server Infrastructure', href: '/restaurant/infrastructure' }]}>
            <Head title="Server Infrastructure" />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title="Server Infrastructure"
                    description="Manage and monitor restaurant deployment configuration and local server readiness."
                />

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Current Node" value={report.ready ? 1 : 0} subtitle={report.node_name} icon={Server} variant="sage" index={0} />
                    <ColorfulMetricCard title="Database Readiness" value={dbOk ? 1 : 0} subtitle={dbOk ? 'Connected' : 'Unavailable'} icon={Database} variant="emerald" index={1} />
                    <ColorfulMetricCard title="Deployment Mode" value={report.mode === 'cloud' ? 1 : 2} subtitle={report.mode.toUpperCase()} icon={Cloud} variant="blue" index={2} />
                    <ColorfulMetricCard title="Synchronisation" value={0} subtitle="Awaiting Phase 03" icon={RefreshCw} variant="violet" index={3} />
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <h2 className="mb-4 text-sm font-semibold">Readiness Diagnostics</h2>
                        <div className="space-y-3 text-sm">
                            {Object.entries(report.checks).map(([key, check]) => (
                                <div key={key} className="flex items-center justify-between border-b border-border/60 pb-2 last:border-b-0">
                                    <div>
                                        <p className="font-medium capitalize">{key.replace('_', ' ')}</p>
                                        <p className="text-xs text-muted-foreground">{check.message}</p>
                                    </div>
                                    {check.ok ? (
                                        <CheckCircle2 className="h-5 w-5 text-emerald-600" />
                                    ) : (
                                        <XCircle className="h-5 w-5 text-destructive" />
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <h2 className="mb-4 text-sm font-semibold">Node Capabilities</h2>
                        <div className="space-y-3 text-sm">
                            {Object.entries(report.capabilities).map(([key, cap]) => (
                                <div key={key} className="flex items-center justify-between border-b border-border/60 pb-2 last:border-b-0">
                                    <span>{cap.label}</span>
                                    <StatusBadge
                                        label={cap.status.replace('_', ' ')}
                                        variant={cap.enabled ? 'success' : cap.status === 'planned' ? 'info' : 'neutral'}
                                    />
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </RestaurantLayout>
    );
}
