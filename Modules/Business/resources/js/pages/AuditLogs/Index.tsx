import { Head, router } from '@inertiajs/react';
import { Activity, ClipboardList, Download, Search, ShieldAlert, ShieldOff } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';

interface AuditEventRecord {
    id: string;
    module: string;
    event_type: string;
    action: string;
    event_status: string;
    severity: string;
    description: string;
    previous_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    occurred_at: string;
    actor?: { id: number; name: string; email: string } | null;
    branch?: { id: string; name: string; code: string } | null;
}

interface AuditLogsIndexProps {
    events: {
        data: AuditEventRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    metrics: {
        total: number;
        today: number;
        security: number;
        denied: number;
    };
    branches: { id: string; name: string; code: string }[];
    filters: {
        search: string;
        tab: string;
        severity: string;
        branch_id: string;
        per_page: number;
    };
}

const TABS = [
    { key: 'all', label: 'All Activity' },
    { key: 'security', label: 'Security Events' },
    { key: 'config', label: 'Configuration Changes' },
    { key: 'auth', label: 'Authentication' },
];

export default function AuditLogsIndex({ events, metrics, branches, filters }: AuditLogsIndexProps) {
    const [search, setSearch] = useState(filters.search);
    const [selectedEvent, setSelectedEvent] = useState<AuditEventRecord | null>(null);

    useEffect(() => {
        const timeout = setTimeout(() => {
            if (search !== filters.search) {
                router.get('/restaurant/audit-logs', { ...filters, search, page: 1 }, { preserveState: true, replace: true });
            }
        }, 300);
        return () => clearTimeout(timeout);
    }, [search]);

    const applyFilter = (patch: Partial<typeof filters>) => {
        router.get('/restaurant/audit-logs', { ...filters, ...patch, page: 1 }, { preserveState: true, replace: true });
    };

    return (
        <RestaurantLayout breadcrumbs={[{ title: 'Audit Logs', href: '/restaurant/audit-logs' }]}>
            <Head title="Audit & Activity Centre" />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title="Audit & Activity Centre"
                    description="Monitor restaurant activity, configuration changes and security events across authorised locations."
                    primaryAction={
                        <a
                            href="/restaurant/audit-logs/export"
                            className="inline-flex items-center gap-2 rounded-full bg-[#1C452C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#14301E] dark:bg-[#2E5A3E]"
                        >
                            <Download className="h-4 w-4" />
                            Export CSV
                        </a>
                    }
                />

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Total Events" value={metrics.total} icon={ClipboardList} variant="sage" index={0} />
                    <ColorfulMetricCard title="Today's Activity" value={metrics.today} icon={Activity} variant="blue" index={1} />
                    <ColorfulMetricCard title="Security Events" value={metrics.security} icon={ShieldAlert} variant="amber" index={2} />
                    <ColorfulMetricCard title="Access Denied" value={metrics.denied} icon={ShieldOff} variant="coral" index={3} />
                </div>

                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-sm lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-wrap items-center gap-1.5 rounded-full bg-muted p-1">
                        {TABS.map((t) => (
                            <button
                                key={t.key}
                                type="button"
                                onClick={() => applyFilter({ tab: t.key })}
                                className={`rounded-full px-3.5 py-1.5 text-xs font-medium transition ${
                                    filters.tab === t.key ? 'bg-[#1C452C] text-white shadow-sm' : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                {t.label}
                            </button>
                        ))}
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative min-w-[220px]">
                            <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search events..."
                                className="w-full rounded-full border border-border bg-background py-1.5 pr-3 pl-9 text-sm"
                            />
                        </div>

                        <select
                            value={filters.severity}
                            onChange={(e) => applyFilter({ severity: e.target.value })}
                            className="rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium"
                        >
                            <option value="">All Severities</option>
                            <option value="information">Information</option>
                            <option value="notice">Notice</option>
                            <option value="warning">Warning</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                        </select>

                        {branches.length > 0 && (
                            <select
                                value={filters.branch_id}
                                onChange={(e) => applyFilter({ branch_id: e.target.value })}
                                className="rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium"
                            >
                                <option value="">All Branches</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {b.name}
                                    </option>
                                ))}
                            </select>
                        )}
                    </div>
                </div>

                {events.data.length === 0 ? (
                    <div className="flex flex-col items-center justify-center rounded-3xl border border-dashed border-border bg-card/60 px-6 py-16 text-center">
                        <div className="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-[#DCECC1] text-[#1C452C]">
                            <ClipboardList className="h-8 w-8" />
                        </div>
                        <h3 className="text-lg font-semibold">No Activity Recorded Yet</h3>
                        <p className="mt-1 max-w-md text-sm text-muted-foreground">
                            Audit events will appear here as administrators and staff perform actions.
                        </p>
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-border bg-card shadow-sm">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Event</th>
                                    <th className="px-4 py-3">Module</th>
                                    <th className="px-4 py-3">Actor</th>
                                    <th className="px-4 py-3">Severity</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Occurred At</th>
                                    <th className="px-4 py-3 text-right">Details</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {events.data.map((ev) => (
                                    <tr key={ev.id} className="hover:bg-muted/20">
                                        <td className="px-4 py-3 font-medium">{ev.description}</td>
                                        <td className="px-4 py-3 capitalize text-xs">{ev.module}</td>
                                        <td className="px-4 py-3 text-xs">{ev.actor?.email ?? 'System'}</td>
                                        <td className="px-4 py-3">
                                            <StatusBadge label={ev.severity} variant={ev.severity === 'high' || ev.severity === 'critical' ? 'warning' : 'neutral'} />
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge label={ev.event_status} variant={ev.event_status === 'success' ? 'success' : 'warning'} />
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">{ev.occurred_at}</td>
                                        <td className="px-4 py-3 text-right">
                                            <button
                                                type="button"
                                                onClick={() => setSelectedEvent(ev)}
                                                className="rounded-full bg-[#1C452C] px-3 py-1 text-xs font-medium text-white hover:bg-[#14301E]"
                                            >
                                                View
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {selectedEvent && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
                    <div className="w-full max-w-2xl overflow-hidden rounded-[22px] border border-border bg-background shadow-2xl">
                        <div className="bg-gradient-to-br from-[#DCECC1] to-[#B8D68D] px-6 py-5 dark:from-[#263D24] dark:to-[#405C32]">
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <h3 className="text-lg font-bold text-[#14301E] dark:text-white">{selectedEvent.description}</h3>
                                    <p className="font-mono text-xs text-[#14301E]/80 dark:text-white/80">{selectedEvent.event_type}</p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setSelectedEvent(null)}
                                    className="rounded-full bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-[#14301E] hover:bg-white dark:bg-black/30 dark:text-white"
                                >
                                    Close
                                </button>
                            </div>
                        </div>
                        <div className="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2 text-xs">
                            <div className="rounded-2xl border border-border bg-muted/20 p-4">
                                <p className="mb-2 font-semibold uppercase text-muted-foreground">Previous Values</p>
                                <pre className="overflow-x-auto whitespace-pre-wrap font-mono">
                                    {selectedEvent.previous_values ? JSON.stringify(selectedEvent.previous_values, null, 2) : 'None'}
                                </pre>
                            </div>
                            <div className="rounded-2xl border border-border bg-muted/20 p-4">
                                <p className="mb-2 font-semibold uppercase text-muted-foreground">New Values</p>
                                <pre className="overflow-x-auto whitespace-pre-wrap font-mono">
                                    {selectedEvent.new_values ? JSON.stringify(selectedEvent.new_values, null, 2) : 'None'}
                                </pre>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </RestaurantLayout>
    );
}
