import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle2, Clock, Copy, KeyRound, LayoutGrid, MonitorSmartphone, Plus, Search, ShieldOff, Table as TableIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';
import { DeviceCard, type DeviceRecord } from '../../components/DeviceCard';
import { DeviceFormWorkspace } from '../../components/DeviceFormWorkspace';

interface DevicesIndexProps {
    devices: {
        data: DeviceRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    metrics: {
        total: number;
        registered: number;
        pending: number;
        revoked: number;
    };
    branches: { id: string; name: string; code: string }[];
    counters: { id: string; branch_id: string; name: string; code: string }[];
    filters: {
        search: string;
        status: string;
        branch_id: string;
        per_page: number;
    };
    hasBusiness: boolean;
    generatedPairingCode?: string | null;
    pairedDeviceName?: string | null;
}

const STATUS_TABS = [
    { key: 'all', label: 'All Devices' },
    { key: 'registered', label: 'Registered' },
    { key: 'pending', label: 'Pending' },
    { key: 'suspended', label: 'Suspended' },
    { key: 'revoked', label: 'Revoked' },
    { key: 'archived', label: 'Archived' },
];

export default function DevicesIndex({
    devices,
    metrics,
    branches,
    counters,
    filters,
    hasBusiness,
    generatedPairingCode,
    pairedDeviceName,
}: DevicesIndexProps) {
    const [search, setSearch] = useState(filters.search);
    const [viewMode, setViewMode] = useState<'cards' | 'table'>(() => {
        if (typeof window !== 'undefined') {
            return (localStorage.getItem('devices_view_mode') as 'cards' | 'table') || 'cards';
        }
        return 'cards';
    });
    const [workspaceOpen, setWorkspaceOpen] = useState(false);
    const [viewingDevice, setViewingDevice] = useState<DeviceRecord | null>(null);

    useEffect(() => {
        if (typeof window !== 'undefined') {
            localStorage.setItem('devices_view_mode', viewMode);
        }
    }, [viewMode]);

    useEffect(() => {
        const timeout = setTimeout(() => {
            if (search !== filters.search) {
                router.get('/restaurant/devices', { ...filters, search, page: 1 }, { preserveState: true, replace: true });
            }
        }, 300);
        return () => clearTimeout(timeout);
    }, [search]);

    const applyFilter = (patch: Partial<typeof filters>) => {
        router.get('/restaurant/devices', { ...filters, ...patch, page: 1 }, { preserveState: true, replace: true });
    };

    return (
        <RestaurantLayout breadcrumbs={[{ title: 'Devices', href: '/restaurant/devices' }]}>
            <Head title="Devices" />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title="Devices"
                    description="Manage registered POS terminals, trusted restaurant devices and secure device access."
                    primaryAction={
                        <button
                            type="button"
                            disabled={!hasBusiness || branches.length === 0}
                            onClick={() => setWorkspaceOpen(true)}
                            className="inline-flex items-center gap-2 rounded-full bg-[#1C452C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#14301E] disabled:opacity-50 dark:bg-[#2E5A3E]"
                        >
                            <Plus className="h-4 w-4" />
                            Register Device
                        </button>
                    }
                />

                {generatedPairingCode && (
                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-emerald-500/40 bg-emerald-500/10 p-4">
                        <div className="flex items-center gap-3">
                            <KeyRound className="h-5 w-5 text-emerald-700 dark:text-emerald-300" />
                            <div>
                                <p className="text-sm font-semibold">Pairing Code for {pairedDeviceName}</p>
                                <p className="text-xs text-muted-foreground">
                                    Valid for 5 minutes (single-use). Enter at <span className="font-mono">/device/register</span>.
                                </p>
                            </div>
                        </div>
                        <div className="flex items-center gap-2">
                            <span className="rounded-xl bg-background px-4 py-2 font-mono text-lg font-bold tracking-widest">
                                {generatedPairingCode}
                            </span>
                            <button
                                type="button"
                                onClick={() => navigator.clipboard?.writeText(generatedPairingCode)}
                                className="rounded-full border border-border bg-background p-2 hover:bg-muted"
                                title="Copy code"
                            >
                                <Copy className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                )}

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Total Devices" value={metrics.total} icon={MonitorSmartphone} variant="sage" index={0} />
                    <ColorfulMetricCard title="Registered Devices" value={metrics.registered} icon={CheckCircle2} variant="emerald" index={1} />
                    <ColorfulMetricCard title="Pending Approval" value={metrics.pending} icon={Clock} variant="amber" index={2} />
                    <ColorfulMetricCard title="Revoked Devices" value={metrics.revoked} icon={ShieldOff} variant="coral" index={3} />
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
                                placeholder="Search device name, code..."
                                className="w-full rounded-full border border-border bg-background py-1.5 pr-3 pl-9 text-sm"
                            />
                        </div>

                        <div className="flex items-center rounded-full border border-border bg-muted/40 p-0.5">
                            <button
                                type="button"
                                onClick={() => setViewMode('cards')}
                                className={`rounded-full p-1.5 transition ${
                                    viewMode === 'cards' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground'
                                }`}
                            >
                                <LayoutGrid className="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewMode('table')}
                                className={`rounded-full p-1.5 transition ${
                                    viewMode === 'table' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground'
                                }`}
                            >
                                <TableIcon className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>

                {devices.data.length === 0 ? (
                    <div className="flex flex-col items-center justify-center rounded-3xl border border-dashed border-border bg-card/60 px-6 py-16 text-center">
                        <div className="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-[#DCECC1] text-[#1C452C] dark:bg-[#263D24] dark:text-[#B8D68D]">
                            <MonitorSmartphone className="h-8 w-8" />
                        </div>
                        <h3 className="text-lg font-semibold">Register Your First Device</h3>
                        <p className="mt-1 max-w-md text-sm text-muted-foreground">
                            Create a secure device registration and pair your POS terminal or kitchen display.
                        </p>
                        {hasBusiness && branches.length > 0 && (
                            <button
                                type="button"
                                onClick={() => setWorkspaceOpen(true)}
                                className="mt-5 inline-flex items-center gap-2 rounded-full bg-[#1C452C] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#14301E]"
                            >
                                <Plus className="h-4 w-4" />
                                Register Device
                            </button>
                        )}
                    </div>
                ) : viewMode === 'cards' ? (
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {devices.data.map((device, idx) => (
                            <DeviceCard
                                key={device.id}
                                device={device}
                                index={idx}
                                onView={(d) => setViewingDevice(d)}
                                onApprove={(d) => router.post(`/restaurant/devices/${d.id}/approve`, {}, { preserveScroll: true })}
                                onReject={(d) => router.post(`/restaurant/devices/${d.id}/reject`, {}, { preserveScroll: true })}
                            />
                        ))}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-border bg-card shadow-sm">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Device</th>
                                    <th className="px-4 py-3">Code</th>
                                    <th className="px-4 py-3">Branch</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {devices.data.map((d) => (
                                    <tr key={d.id} className="hover:bg-muted/20">
                                        <td className="px-4 py-3 font-medium">{d.name}</td>
                                        <td className="px-4 py-3 font-mono text-xs">{d.code}</td>
                                        <td className="px-4 py-3">{d.branch?.name ?? '—'}</td>
                                        <td className="px-4 py-3">
                                            <StatusBadge label={d.status.replace('_', ' ')} variant={d.status === 'registered' ? 'success' : 'warning'} />
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link href={`/restaurant/devices/${d.id}`} className="text-xs font-medium text-[#1C452C] hover:underline">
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

            <DeviceFormWorkspace open={workspaceOpen} onClose={() => setWorkspaceOpen(false)} branches={branches} counters={counters} />

            {viewingDevice && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
                    <div className="w-full max-w-2xl overflow-hidden rounded-[22px] border border-border bg-background shadow-2xl">
                        <div className="bg-gradient-to-br from-[#DBEAFE] to-[#93C5FD] px-6 py-5 dark:from-[#1D3557] dark:to-[#294D78]">
                            <div className="flex items-start justify-between gap-4">
                                <div className="flex items-center gap-4">
                                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/80 text-[#1E3A8A] shadow-sm dark:bg-white/15 dark:text-white">
                                        <MonitorSmartphone className="h-6 w-6" />
                                    </div>
                                    <div>
                                        <h3 className="text-xl font-bold text-[#1E3A8A] dark:text-white">{viewingDevice.name}</h3>
                                        <p className="text-xs font-medium text-[#1E3A8A]/80 dark:text-white/80">
                                            {viewingDevice.code} · {viewingDevice.device_type.replace('_', ' ')}
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setViewingDevice(null)}
                                    className="rounded-full bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-[#1E3A8A] hover:bg-white dark:bg-black/30 dark:text-white"
                                >
                                    Close
                                </button>
                            </div>
                        </div>
                        <div className="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
                            <div className="rounded-2xl border border-border bg-muted/20 p-4 space-y-2 text-sm">
                                <p className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Assignment</p>
                                <p><span className="text-muted-foreground">Branch:</span> <strong>{viewingDevice.branch ? `${viewingDevice.branch.name} (${viewingDevice.branch.code})` : '—'}</strong></p>
                                <p><span className="text-muted-foreground">Counter:</span> <strong>{viewingDevice.counter ? `${viewingDevice.counter.name} (${viewingDevice.counter.code})` : 'None'}</strong></p>
                            </div>
                            <div className="rounded-2xl border border-border bg-muted/20 p-4 space-y-2 text-sm">
                                <p className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Security & Telemetry</p>
                                <p><span className="text-muted-foreground">Status:</span> <strong className="capitalize">{viewingDevice.status.replace('_', ' ')}</strong></p>
                                <p><span className="text-muted-foreground">Platform:</span> <strong>{viewingDevice.platform || 'Not reported'}</strong></p>
                                <p><span className="text-muted-foreground">Last Contact:</span> <strong>{viewingDevice.last_seen_at || 'Connectivity Not Measured'}</strong></p>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </RestaurantLayout>
    );
}
