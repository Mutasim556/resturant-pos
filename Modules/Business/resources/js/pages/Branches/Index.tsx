import { Head, Link, router } from '@inertiajs/react';
import { CircleCheck, CirclePause, Clock, LayoutGrid, Plus, Store, Table as TableIcon } from 'lucide-react';
import { AnimatePresence } from 'motion/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { DataTable, type DataTableColumn } from '@/components/data-table/data-table';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { ThemeTabs } from '@/components/theme/ThemeTabs';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { BranchCard } from '../../components/BranchCard';
import { BranchFormWorkspace } from '../../components/BranchFormWorkspace';

interface BranchRow {
    id: string;
    code: string;
    name: string;
    display_name: string;
    description: string | null;
    status: 'active' | 'inactive' | 'archived';
    trading_status: string;
    is_main_branch: boolean;
    email: string | null;
    telephone: string | null;
    secondary_telephone: string | null;
    address_line_1: string | null;
    address_line_2: string | null;
    city: string | null;
    county: string | null;
    postcode: string | null;
    country: string;
    timezone: string;
    version: number;
    operating_hours?: Array<{
        day_of_week: number;
        is_closed: boolean;
        is_24_hours: boolean;
        open_time: string | null;
        close_time: string | null;
        crosses_midnight: boolean;
    }>;
    settings?: Record<string, string>;
}

interface Props {
    branches: BranchRow[];
    filters: { status: string; search: string };
    summary: { total: number; active: number; open: number; inactive: number; archived: number };
    activeBranchId: string | null;
}

export default function BranchesIndex({ branches, filters, summary, activeBranchId }: Props) {
    const [viewMode, setViewMode] = useState<'cards' | 'table'>('cards');
    const [createOpen, setCreateOpen] = useState(false);
    const [editingBranch, setEditingBranch] = useState<BranchRow | null>(null);
    const [detailsBranch, setDetailsBranch] = useState<BranchRow | null>(null);

    const handleFilter = (nextStatus: string, nextSearch: string) => {
        router.get(
            '/restaurant/branches',
            { status: nextStatus, search: nextSearch },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const columns: DataTableColumn<BranchRow>[] = [
        {
            key: 'name',
            header: 'Branch',
            render: (b) => (
                <div>
                    <Link href={`/restaurant/branches/${b.id}`} className="font-semibold hover:underline">
                        {b.display_name}
                    </Link>
                    <div className="text-xs text-muted-foreground">{b.code}</div>
                </div>
            ),
        },
        {
            key: 'address',
            header: 'Address',
            render: (b) => (
                <span className="text-xs text-muted-foreground">
                    {[b.address_line_1, b.city, b.postcode].filter(Boolean).join(', ') || '—'}
                </span>
            ),
        },
        {
            key: 'trading_status',
            header: 'Trading',
            render: (b) => (
                <StatusBadge
                    label={b.trading_status}
                    tone={b.trading_status === 'OPEN' ? 'success' : 'neutral'}
                />
            ),
        },
        {
            key: 'status',
            header: 'Lifecycle',
            render: (b) => (
                <div className="flex items-center gap-2">
                    {b.status === 'archived' ? (
                        <StatusBadge label="archived" tone="neutral" />
                    ) : (
                        <button
                            type="button"
                            role="switch"
                            aria-checked={b.status === 'active'}
                            aria-label={`Toggle ${b.display_name} active status`}
                            onClick={() => {
                                const nextStatus = b.status === 'active' ? 'inactive' : 'active';
                                router.patch(
                                    `/restaurant/branches/${b.id}/status`,
                                    { status: nextStatus },
                                    {
                                        preserveScroll: true,
                                        onSuccess: () =>
                                            toast.success(
                                                `${b.display_name} marked ${nextStatus}.`,
                                            ),
                                    },
                                );
                            }}
                            className="inline-flex items-center gap-2 rounded-full border border-[#E8E4DA] bg-white px-2.5 py-1 text-xs font-medium transition-colors hover:bg-[#F1EEE5] dark:border-[#293326] dark:bg-[#192218]"
                        >
                            <span
                                className={`relative inline-flex h-4 w-7 shrink-0 items-center rounded-full transition-colors ${
                                    b.status === 'active'
                                        ? 'bg-[#1D3C26] dark:bg-emerald-600'
                                        : 'bg-[#D6D1C4] dark:bg-[#2F3B2C]'
                                }`}
                            >
                                <span
                                    className={`inline-block h-3 w-3 transform rounded-full bg-white shadow transition-transform ${
                                        b.status === 'active' ? 'translate-x-3.5' : 'translate-x-0.5'
                                    }`}
                                />
                            </span>
                            <span className="capitalize">
                                {b.status}
                            </span>
                        </button>
                    )}
                </div>
            ),
        },
        {
            key: 'actions',
            header: 'Actions',
            render: (b) => (
                <div className="flex items-center gap-2">
                    <Link
                        href={`/restaurant/branches/${b.id}`}
                        className="rounded-full border px-3 py-1 text-xs font-medium hover:bg-muted"
                    >
                        View
                    </Link>
                    {b.status !== 'archived' && (
                        <button
                            type="button"
                            onClick={() =>
                                router.post(
                                    '/restaurant/context/branch',
                                    { branch_id: b.id },
                                    {
                                        onSuccess: () => toast.success(`Switched active branch to ${b.display_name}`),
                                        onError: () => toast.error('Failed to switch branch context'),
                                    },
                                )
                            }
                            className="rounded-full bg-[#24432B] px-3 py-1 text-xs font-medium text-[#F8F5EB] dark:bg-[#CADFA4] dark:text-[#20301D]"
                        >
                            {activeBranchId === b.id ? 'Active Context' : 'Switch'}
                        </button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Branches" />
            <div className="flex flex-1 flex-col gap-5 bg-[#FAF8F3] p-6 text-[#20251F] dark:bg-[#0D120E] dark:text-[#EFF3E9]">
                <PageHeader
                    title="Branches"
                    description="Manage your restaurant locations, opening hours, and operational settings."
                    primaryAction={
                        <Button
                            type="button"
                            onClick={() => setCreateOpen(true)}
                            className="gap-1.5 rounded-full bg-[#24432B] text-[#F8F5EB] hover:bg-[#305638] dark:bg-[#CADFA4] dark:text-[#20301D]"
                        >
                            <Plus className="h-4 w-4" />
                            Add Branch
                        </Button>
                    }
                    secondaryActions={
                        <div className="flex rounded-full border border-[#E8E4DA] bg-[#F1EEE5] p-1 dark:border-[#293326] dark:bg-[#20291D]">
                            <button
                                type="button"
                                onClick={() => setViewMode('cards')}
                                className={`rounded-full p-1.5 ${viewMode === 'cards' ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#20301D]' : ''}`}
                                aria-label="Card view"
                            >
                                <LayoutGrid className="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewMode('table')}
                                className={`rounded-full p-1.5 ${viewMode === 'table' ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#20301D]' : ''}`}
                                aria-label="Table view"
                            >
                                <TableIcon className="h-4 w-4" />
                            </button>
                        </div>
                    }
                />

                {/* 4 Summary Cards */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <ColorfulMetricCard
                        title="Total Branches"
                        value={summary.total}
                        icon={Store}
                        variant="sage"
                        index={0}
                    />
                    <ColorfulMetricCard
                        title="Active"
                        value={summary.active}
                        icon={CircleCheck}
                        variant="emerald"
                        index={1}
                    />
                    <ColorfulMetricCard
                        title="Currently Open"
                        value={summary.open}
                        icon={Clock}
                        variant="amber"
                        index={2}
                    />
                    <ColorfulMetricCard
                        title="Inactive"
                        value={summary.inactive}
                        icon={CirclePause}
                        variant="coral"
                        index={3}
                    />
                </div>

                {/* Filter Tabs & Search */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <ThemeTabs
                        items={[
                            { id: 'all', label: 'All Branches', count: summary.total },
                            { id: 'active', label: 'Active', count: summary.active },
                            { id: 'inactive', label: 'Inactive', count: summary.inactive },
                            { id: 'archived', label: 'Archived', count: summary.archived },
                        ]}
                        activeId={filters.status}
                        onChange={(id) => handleFilter(id, filters.search)}
                    />
                    <Input
                        value={filters.search}
                        onChange={(e) => handleFilter(filters.status, e.target.value)}
                        placeholder="Search name, code, city, postcode..."
                        className="max-w-xs rounded-full bg-[#F8F5F0] dark:bg-[#171F16]"
                    />
                </div>

                {/* Empty State or Card/Table View */}
                {summary.total === 0 && summary.archived === 0 ? (
                    <div className="flex flex-col items-center justify-center rounded-[22px] border border-dashed border-[#E8E4DA] bg-[#F8F5F0] px-6 py-14 text-center dark:border-[#293326] dark:bg-[#171F16]">
                        <svg viewBox="0 0 120 100" className="mb-4 h-24 w-28" aria-hidden="true">
                            <circle cx="60" cy="50" r="42" fill="#C5D9A5" opacity="0.35" />
                            <rect x="26" y="38" width="68" height="46" rx="6" fill="#FAF8F3" stroke="#24432B" strokeWidth="2.5" />
                            <path d="M22 38 L30 22 H90 L98 38 Z" fill="#24432B" />
                            <rect x="66" y="54" width="16" height="30" rx="2" fill="#C5D9A5" stroke="#24432B" strokeWidth="2" />
                            <rect x="36" y="52" width="20" height="16" rx="2" fill="#D1E2E9" stroke="#24432B" strokeWidth="2" />
                        </svg>
                        <h2 className="text-xl font-semibold">Create your first branch</h2>
                        <p className="mt-1.5 max-w-md text-xs text-[#73776C] dark:text-[#9FA99B]">
                            Add your restaurant location to start managing counters, employees, opening hours and daily operations.
                        </p>
                        <Button
                            type="button"
                            onClick={() => setCreateOpen(true)}
                            className="mt-5 gap-1.5 rounded-full bg-[#24432B] px-6 text-[#F8F5EB] hover:bg-[#305638] dark:bg-[#CADFA4] dark:text-[#20301D]"
                        >
                            <Plus className="h-4 w-4" />
                            Create First Branch
                        </Button>
                        <p className="mt-3 text-[11px] text-[#73776C]">You can add more locations at any time.</p>
                    </div>
                ) : viewMode === 'table' ? (
                    <DataTable columns={columns} data={branches} emptyTitle="No branches match your filter" />
                ) : (
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        <AnimatePresence mode="popLayout">
                            {branches.map((b, idx) => (
                                <BranchCard
                                    key={b.id}
                                    branch={b}
                                    isSelected={activeBranchId === b.id}
                                    index={idx}
                                    onDetails={(branch) => setDetailsBranch(branch as BranchRow)}
                                    onEdit={(branch) => setEditingBranch(branch as BranchRow)}
                                />
                            ))}
                        </AnimatePresence>
                    </div>
                )}
            </div>

            <BranchFormWorkspace
                key={editingBranch?.id ?? 'create'}
                open={createOpen || Boolean(editingBranch)}
                onOpenChange={(open) => {
                    if (!open) {
                        setCreateOpen(false);
                        setEditingBranch(null);
                    }
                }}
                branch={editingBranch}
            />

            <Dialog open={Boolean(detailsBranch)} onOpenChange={(open) => !open && setDetailsBranch(null)}>
                <DialogContent className="max-h-[85dvh] sm:max-w-[760px] overflow-y-auto rounded-[22px] border-[#E8E4DA] bg-[#FAF8F3] dark:border-[#293326] dark:bg-[#0D120E]">
                    <DialogHeader>
                        <DialogTitle className="flex flex-wrap items-center gap-2">
                            <span>{detailsBranch?.display_name}</span>
                            {detailsBranch?.is_main_branch && <StatusBadge label="Main Branch" tone="info" />}
                            {detailsBranch && (
                                <StatusBadge
                                    label={detailsBranch.trading_status}
                                    tone={detailsBranch.trading_status === 'OPEN' ? 'success' : 'neutral'}
                                />
                            )}
                        </DialogTitle>
                    </DialogHeader>
                    {detailsBranch && (
                        <div className="space-y-4 text-sm">
                            <div className="grid grid-cols-2 gap-3 rounded-xl border border-[#E8E4DA] bg-[#F8F5F0] p-4 dark:border-[#293326] dark:bg-[#171F16]">
                                <div>
                                    <div className="text-xs text-[#73776C]">Code</div>
                                    <div className="font-semibold">{detailsBranch.code}</div>
                                </div>
                                <div>
                                    <div className="text-xs text-[#73776C]">Lifecycle &amp; Timezone</div>
                                    <div className="mt-0.5 flex items-center justify-between gap-2">
                                        <div className="font-semibold capitalize">{detailsBranch.status} · {detailsBranch.timezone}</div>
                                        {detailsBranch.status !== 'archived' && (
                                            <button
                                                type="button"
                                                role="switch"
                                                aria-checked={detailsBranch.status === 'active'}
                                                aria-label={`Toggle ${detailsBranch.display_name} active status`}
                                                onClick={() => {
                                                    const nextStatus = detailsBranch.status === 'active' ? 'inactive' : 'active';
                                                    router.patch(
                                                        `/restaurant/branches/${detailsBranch.id}/status`,
                                                        { status: nextStatus },
                                                        {
                                                            preserveScroll: true,
                                                            onSuccess: () => {
                                                                setDetailsBranch({ ...detailsBranch, status: nextStatus });
                                                                toast.success(`${detailsBranch.display_name} marked ${nextStatus}.`);
                                                            },
                                                        },
                                                    );
                                                }}
                                                className="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-[#E8E4DA] bg-white px-2.5 py-1 text-xs font-medium transition-colors hover:bg-[#F1EEE5] dark:border-[#293326] dark:bg-[#192218]"
                                            >
                                                <span
                                                    className={`relative inline-flex h-4 w-7 shrink-0 items-center rounded-full transition-colors ${
                                                        detailsBranch.status === 'active'
                                                            ? 'bg-[#1D3C26] dark:bg-emerald-600'
                                                            : 'bg-[#D6D1C4] dark:bg-[#2F3B2C]'
                                                    }`}
                                                >
                                                    <span
                                                        className={`inline-block h-3 w-3 transform rounded-full bg-white shadow transition-transform ${
                                                            detailsBranch.status === 'active' ? 'translate-x-3.5' : 'translate-x-0.5'
                                                        }`}
                                                    />
                                                </span>
                                                <span className="capitalize">{detailsBranch.status}</span>
                                            </button>
                                        )}
                                    </div>
                                </div>
                                <div className="col-span-2">
                                    <div className="text-xs text-[#73776C]">Description</div>
                                    <div>{detailsBranch.description || '—'}</div>
                                </div>
                                <div>
                                    <div className="text-xs text-[#73776C]">Address</div>
                                    <div className="font-medium">
                                        {[detailsBranch.address_line_1, detailsBranch.address_line_2, detailsBranch.city, detailsBranch.county, detailsBranch.postcode, detailsBranch.country]
                                            .filter(Boolean)
                                            .join(', ') || '—'}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-xs text-[#73776C]">Contact</div>
                                    <div className="font-medium">
                                        {[detailsBranch.telephone, detailsBranch.secondary_telephone, detailsBranch.email].filter(Boolean).join(' · ') || '—'}
                                    </div>
                                </div>
                            </div>

                            {detailsBranch.operating_hours && detailsBranch.operating_hours.length > 0 && (
                                <div className="rounded-xl border border-[#E8E4DA] bg-[#F8F5F0] p-4 dark:border-[#293326] dark:bg-[#171F16]">
                                    <div className="mb-2 text-xs font-semibold uppercase tracking-wider text-[#73776C]">Weekly Opening Hours</div>
                                    <div className="grid gap-1.5 text-xs sm:grid-cols-2">
                                        {detailsBranch.operating_hours.map((h) => (
                                            <div key={h.day_of_week} className="flex justify-between rounded-lg bg-[#F1EEE5] px-2.5 py-1.5 dark:bg-[#20291D]">
                                                <span className="font-medium">{['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][h.day_of_week]}</span>
                                                <span>{h.is_closed ? 'Closed' : h.is_24_hours ? '24 Hours' : `${h.open_time?.slice(0, 5)} – ${h.close_time?.slice(0, 5)}${h.crosses_midnight ? ' (+1d)' : ''}`}</span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            <div className="flex justify-end gap-2 pt-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="rounded-full"
                                    onClick={() => {
                                        const b = detailsBranch;
                                        setDetailsBranch(null);
                                        setEditingBranch(b);
                                    }}
                                >
                                    Edit Branch
                                </Button>
                                <Button type="button" className="rounded-full" onClick={() => setDetailsBranch(null)}>
                                    Close
                                </Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
