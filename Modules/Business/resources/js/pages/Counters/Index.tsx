import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle2, LayoutGrid, Monitor, MonitorCog, MonitorOff, Plus, Search, Table as TableIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';
import { CounterCard, type CounterRecord } from '../../components/CounterCard';
import { CounterFormWorkspace } from '../../components/CounterFormWorkspace';

interface CountersIndexProps {
    counters: {
        data: CounterRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    metrics: {
        total: number;
        active: number;
        inactive: number;
        configured: number;
    };
    branches: { id: string; name: string; code: string; status: string }[];
    employees: { id: string; first_name: string; last_name: string; employee_code: string; job_title: string }[];
    filters: {
        search: string;
        status: string;
        branch_id: string;
        per_page: number;
    };
    hasBusiness: boolean;
}

const STATUS_TABS = [
    { key: 'all', label: 'All Counters' },
    { key: 'active', label: 'Active' },
    { key: 'inactive', label: 'Inactive' },
    { key: 'archived', label: 'Archived' },
];

export default function CountersIndex({ counters, metrics, branches, employees, filters, hasBusiness }: CountersIndexProps) {
    const [search, setSearch] = useState(filters.search);
    const [viewMode, setViewMode] = useState<'cards' | 'table'>(() => {
        if (typeof window !== 'undefined') {
            return (localStorage.getItem('counters_view_mode') as 'cards' | 'table') || 'cards';
        }
        return 'cards';
    });
    const [workspaceOpen, setWorkspaceOpen] = useState(false);
    const [editingCounter, setEditingCounter] = useState<CounterRecord | null>(null);
    const [viewingCounter, setViewingCounter] = useState<CounterRecord | null>(null);

    useEffect(() => {
        if (typeof window !== 'undefined') {
            localStorage.setItem('counters_view_mode', viewMode);
        }
    }, [viewMode]);

    useEffect(() => {
        const timeout = setTimeout(() => {
            if (search !== filters.search) {
                router.get('/restaurant/counters', { ...filters, search, page: 1 }, { preserveState: true, replace: true });
            }
        }, 300);
        return () => clearTimeout(timeout);
    }, [search]);

    const applyFilter = (patch: Partial<typeof filters>) => {
        router.get('/restaurant/counters', { ...filters, ...patch, page: 1 }, { preserveState: true, replace: true });
    };

    return (
        <RestaurantLayout breadcrumbs={[{ title: 'Billing Counters', href: '/restaurant/counters' }]}>
            <Head title="Billing Counters" />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title="Billing Counters"
                    description="Manage POS billing counters, operational preferences and counter access across your restaurant locations."
                    primaryAction={
                        <button
                            type="button"
                            disabled={!hasBusiness || branches.length === 0}
                            onClick={() => {
                                setEditingCounter(null);
                                setWorkspaceOpen(true);
                            }}
                            className="inline-flex items-center gap-2 rounded-full bg-[#1C452C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#14301E] disabled:opacity-50 dark:bg-[#2E5A3E]"
                        >
                            <Plus className="h-4 w-4" />
                            Add Counter
                        </button>
                    }
                />

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Total Counters" value={metrics.total} icon={Monitor} variant="sage" index={0} />
                    <ColorfulMetricCard title="Active Counters" value={metrics.active} icon={CheckCircle2} variant="emerald" index={1} />
                    <ColorfulMetricCard title="Inactive Counters" value={metrics.inactive} icon={MonitorOff} variant="coral" index={2} />
                    <ColorfulMetricCard title="Configured Counters" value={metrics.configured} icon={MonitorCog} variant="blue" index={3} />
                </div>

                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-sm lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-wrap items-center gap-1.5 rounded-full bg-muted p-1">
                        {STATUS_TABS.map((tab) => (
                            <button
                                key={tab.key}
                                type="button"
                                onClick={() => applyFilter({ status: tab.key })}
                                className={`rounded-full px-3.5 py-1.5 text-xs font-medium transition ${
                                    filters.status === tab.key
                                        ? 'bg-[#1C452C] text-white shadow-sm dark:bg-[#2E5A3E]'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                {tab.label}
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
                                placeholder="Search counter name, code..."
                                className="w-full rounded-full border border-border bg-background py-1.5 pr-3 pl-9 text-sm"
                            />
                        </div>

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

                        <div className="flex items-center rounded-full border border-border bg-muted/40 p-0.5">
                            <button
                                type="button"
                                onClick={() => setViewMode('cards')}
                                className={`rounded-full p-1.5 transition ${
                                    viewMode === 'cards' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground'
                                }`}
                                aria-label="Card view"
                            >
                                <LayoutGrid className="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewMode('table')}
                                className={`rounded-full p-1.5 transition ${
                                    viewMode === 'table' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground'
                                }`}
                                aria-label="Table view"
                            >
                                <TableIcon className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>

                {counters.data.length === 0 ? (
                    <div className="flex flex-col items-center justify-center rounded-3xl border border-dashed border-border bg-card/60 px-6 py-16 text-center">
                        <div className="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-[#DCECC1] text-[#1C452C] dark:bg-[#263D24] dark:text-[#B8D68D]">
                            <Monitor className="h-8 w-8" />
                        </div>
                        <h3 className="text-lg font-semibold">Set up your first billing counter</h3>
                        <p className="mt-1 max-w-md text-sm text-muted-foreground">
                            Create a billing counter to prepare your restaurant for multi-counter POS operations.
                        </p>
                        {hasBusiness && branches.length > 0 && (
                            <button
                                type="button"
                                onClick={() => {
                                    setEditingCounter(null);
                                    setWorkspaceOpen(true);
                                }}
                                className="mt-5 inline-flex items-center gap-2 rounded-full bg-[#1C452C] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#14301E]"
                            >
                                <Plus className="h-4 w-4" />
                                Create First Counter
                            </button>
                        )}
                    </div>
                ) : viewMode === 'cards' ? (
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {counters.data.map((counter, idx) => (
                            <CounterCard
                                key={counter.id}
                                counter={counter}
                                index={idx}
                                onView={(c) => setViewingCounter(c)}
                                onEdit={(c) => {
                                    setEditingCounter(c);
                                    setWorkspaceOpen(true);
                                }}
                                onSetDefault={(c) => router.post(`/restaurant/counters/${c.id}/set-default`, {}, { preserveScroll: true })}
                                onToggleStatus={(c, status) =>
                                    router.patch(`/restaurant/counters/${c.id}/status`, { status }, { preserveScroll: true })
                                }
                                onArchive={(c) => router.post(`/restaurant/counters/${c.id}/archive`, {}, { preserveScroll: true })}
                                onRestore={(c) => router.post(`/restaurant/counters/${c.id}/restore`, {}, { preserveScroll: true })}
                            />
                        ))}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-border bg-card shadow-sm">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Counter</th>
                                    <th className="px-4 py-3">Code</th>
                                    <th className="px-4 py-3">Branch</th>
                                    <th className="px-4 py-3">Type</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {counters.data.map((c) => (
                                    <tr key={c.id} className="hover:bg-muted/20">
                                        <td className="px-4 py-3 font-medium">{c.name}</td>
                                        <td className="px-4 py-3 font-mono text-xs">{c.code}</td>
                                        <td className="px-4 py-3">{c.branch?.name ?? '—'}</td>
                                        <td className="px-4 py-3 capitalize">{c.counter_type.replace('_', ' ')}</td>
                                        <td className="px-4 py-3">
                                            <StatusBadge label={c.status} variant={c.status === 'active' ? 'success' : 'warning'} />
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={`/restaurant/counters/${c.id}`}
                                                className="text-xs font-medium text-[#1C452C] hover:underline dark:text-[#86D7B5]"
                                            >
                                                Details
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <CounterFormWorkspace
                open={workspaceOpen}
                onClose={() => setWorkspaceOpen(false)}
                counter={editingCounter}
                branches={branches}
                employees={employees}
            />

            {viewingCounter && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
                    <div className="w-full max-w-2xl overflow-hidden rounded-[22px] border border-border bg-background shadow-2xl">
                        <div className="bg-gradient-to-br from-[#D1FAE5] to-[#86D7B5] px-6 py-5 dark:from-[#143D32] dark:to-[#205C47]">
                            <div className="flex items-start justify-between gap-4">
                                <div className="flex items-center gap-4">
                                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/80 text-[#064E3B] shadow-sm dark:bg-white/15 dark:text-white">
                                        <Monitor className="h-6 w-6" />
                                    </div>
                                    <div>
                                        <h3 className="text-xl font-bold text-[#064E3B] dark:text-white">
                                            {viewingCounter.display_name || viewingCounter.name}
                                        </h3>
                                        <p className="text-xs font-medium text-[#064E3B]/80 dark:text-white/80">
                                            {viewingCounter.code} · {viewingCounter.counter_type.replace('_', ' ')}
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setViewingCounter(null)}
                                    className="rounded-full bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-[#064E3B] hover:bg-white dark:bg-black/30 dark:text-white"
                                >
                                    Close
                                </button>
                            </div>
                        </div>
                        <div className="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
                            <div className="rounded-2xl border border-border bg-muted/20 p-4 space-y-2 text-sm">
                                <p className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Location & Status</p>
                                <p><span className="text-muted-foreground">Branch:</span> <strong>{viewingCounter.branch ? `${viewingCounter.branch.name} (${viewingCounter.branch.code})` : '—'}</strong></p>
                                <p><span className="text-muted-foreground">Location:</span> <strong>{viewingCounter.location_description || '—'}</strong></p>
                                <p><span className="text-muted-foreground">Status:</span> <strong className="capitalize">{viewingCounter.status}</strong></p>
                            </div>
                            <div className="rounded-2xl border border-border bg-muted/20 p-4 space-y-2 text-sm">
                                <p className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Configuration</p>
                                <p><span className="text-muted-foreground">Default Counter:</span> <strong>{viewingCounter.is_default ? 'Yes' : 'No'}</strong></p>
                                <p><span className="text-muted-foreground">Assigned Employees:</span> <strong>{viewingCounter.employee_assignments_count ?? 0}</strong></p>
                                <p><span className="text-muted-foreground">Version:</span> <strong>v{viewingCounter.version}</strong></p>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </RestaurantLayout>
    );
}
