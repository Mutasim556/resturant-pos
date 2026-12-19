import { Head, router } from '@inertiajs/react';
import { motion } from 'motion/react';
import { CalendarClock, CheckCircle2, Plus, RotateCcw, Search, XCircle } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

interface AvailabilityTarget {
    target_type: 'product' | 'variant' | 'modifier_option' | 'combo';
    target_id: string;
    name: string;
    code: string;
    available: boolean;
    reason_code: string;
    reason_label: string;
}

interface BranchOption {
    id: string;
    name: string;
    code: string;
}

interface Props {
    targets: AvailabilityTarget[];
    branches: BranchOption[];
    selectedBranchId: string | null;
    metrics: {
        total_targets: number;
        available_count: number;
        sold_out_count: number;
        scheduled_rules: number;
    };
}

export default function AvailabilityIndex({ targets, branches, selectedBranchId, metrics }: Props) {
    const [search, setSearch] = useState('');
    const [typeFilter, setTypeFilter] = useState<string>('all');
    const [statusFilter, setStatusFilter] = useState<'all' | 'available' | 'sold_out'>('all');
    const [viewMode, setViewMode] = useState<'cards' | 'table'>('cards');

    const [soldOutTarget, setSoldOutTarget] = useState<AvailabilityTarget | null>(null);
    const [soldOutReason, setSoldOutReason] = useState('Out of stock');

    const [scheduleOpen, setScheduleOpen] = useState(false);
    const [schedTargetIdx, setSchedTargetIdx] = useState(0);
    const [schedStart, setSchedStart] = useState('12:00');
    const [schedEnd, setSchedEnd] = useState('15:00');

    const filtered = targets.filter((t) => {
        if (typeFilter !== 'all' && t.target_type !== typeFilter) return false;
        if (statusFilter === 'available' && !t.available) return false;
        if (statusFilter === 'sold_out' && t.available) return false;
        if (search) {
            const q = search.toLowerCase();
            if (!t.name.toLowerCase().includes(q) && !t.code.toLowerCase().includes(q)) return false;
        }
        return true;
    });

    const confirmSoldOut = () => {
        if (!soldOutTarget) return;
        router.post(
            '/restaurant/availability/sold-out',
            {
                target_type: soldOutTarget.target_type,
                target_id: soldOutTarget.target_id,
                branch_id: selectedBranchId,
                reason: soldOutReason,
            },
            { onFinish: () => setSoldOutTarget(null) },
        );
    };

    const restoreItem = (t: AvailabilityTarget) => {
        router.post('/restaurant/availability/restore', {
            target_type: t.target_type,
            target_id: t.target_id,
            branch_id: selectedBranchId,
        });
    };

    const saveSchedule = () => {
        const target = targets[schedTargetIdx];
        if (!target) return;
        router.post(
            '/restaurant/availability/rules',
            {
                target_type: target.target_type,
                target_id: target.target_id,
                branch_id: selectedBranchId,
                start_time: schedStart,
                end_time: schedEnd,
                is_available: true,
                status: 'published',
            },
            { onSuccess: () => setScheduleOpen(false) },
        );
    };

    return (
        <>
            <Head title="Availability" />
            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Availability & Sold-Out Control</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage operational sold-out toggles, branch/channel restrictions, and selling schedules.
                        </p>
                    </div>
                    <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => setScheduleOpen(true)}>
                        <Plus className="mr-1.5 h-4 w-4" /> Add Schedule
                    </Button>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Total Targets" value={metrics.total_targets} icon={CalendarClock} variant="blue" />
                    <ColorfulMetricCard title="Currently Available" value={metrics.available_count} icon={CheckCircle2} variant="sage" />
                    <ColorfulMetricCard title="Sold Out" value={metrics.sold_out_count} icon={XCircle} variant="coral" />
                    <ColorfulMetricCard title="Scheduled Rules" value={metrics.scheduled_rules} icon={CalendarClock} variant="violet" />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card p-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative">
                            <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input className="w-56 rounded-full pl-9" placeholder="Search items..." value={search} onChange={(e) => setSearch(e.target.value)} />
                        </div>
                        <select
                            value={selectedBranchId ?? ''}
                            onChange={(e) => router.get('/restaurant/availability', e.target.value ? { branch_id: e.target.value } : {}, { preserveState: true })}
                            className="rounded-full border bg-background px-3 py-1.5 text-xs"
                        >
                            <option value="">All Branches</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>{b.name}</option>
                            ))}
                        </select>
                        <select value={typeFilter} onChange={(e) => setTypeFilter(e.target.value)} className="rounded-full border bg-background px-3 py-1.5 text-xs">
                            <option value="all">All Types</option>
                            <option value="product">Products</option>
                            <option value="variant">Variants</option>
                            <option value="combo">Combos</option>
                            <option value="modifier_option">Modifier Options</option>
                        </select>
                        {(['all', 'available', 'sold_out'] as const).map((st) => (
                            <button
                                key={st}
                                type="button"
                                onClick={() => setStatusFilter(st)}
                                className={`rounded-full px-3 py-1.5 text-xs font-medium capitalize ${
                                    statusFilter === st ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'text-muted-foreground hover:bg-muted'
                                }`}
                            >
                                {st.replace('_', ' ')}
                            </button>
                        ))}
                    </div>
                    <div className="flex items-center gap-1 rounded-full border p-1">
                        {(['cards', 'table'] as const).map((m) => (
                            <button
                                key={m}
                                type="button"
                                onClick={() => setViewMode(m)}
                                className={`rounded-full px-3 py-1 text-xs font-medium capitalize ${
                                    viewMode === m ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'text-muted-foreground'
                                }`}
                            >
                                {m}
                            </button>
                        ))}
                    </div>
                </div>

                {viewMode === 'cards' ? (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {filtered.map((item) => (
                            <motion.div key={`${item.target_type}:${item.target_id}`} whileHover={{ y: -2 }} className="flex flex-col overflow-hidden rounded-2xl border bg-card shadow-sm">
                                <div
                                    className={`flex h-20 items-center justify-between px-5 ${
                                        item.available
                                            ? 'bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]'
                                            : 'bg-gradient-to-br from-[#FFE4D6] to-[#F2AC96] text-[#6B2D1B] dark:from-[#492D25] dark:to-[#694034] dark:text-[#FFE4D6]'
                                    }`}
                                >
                                    <div className="min-w-0 pr-2">
                                        <div className="text-[11px] uppercase opacity-80">{item.target_type.replace('_', ' ')} · {item.code}</div>
                                        <div className="truncate text-base font-bold">{item.name}</div>
                                    </div>
                                    <span className="shrink-0 rounded-full bg-white/70 px-2.5 py-0.5 text-xs font-semibold dark:bg-black/25">
                                        {item.available ? 'Available' : 'Unavailable'}
                                    </span>
                                </div>
                                <div className="flex flex-1 flex-col justify-between space-y-3 p-4 text-xs">
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Status</span>
                                        <span className="font-medium">{item.reason_label}</span>
                                    </div>
                                    <div className="flex items-center gap-2 border-t pt-3">
                                        {item.available ? (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                className="flex-1 rounded-xl border-destructive/40 text-destructive"
                                                onClick={() => {
                                                    setSoldOutReason('Out of stock');
                                                    setSoldOutTarget(item);
                                                }}
                                            >
                                                <XCircle className="mr-1.5 h-3.5 w-3.5" /> Mark Sold Out
                                            </Button>
                                        ) : (
                                            <Button
                                                size="sm"
                                                className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                                                onClick={() => restoreItem(item)}
                                            >
                                                <RotateCcw className="mr-1.5 h-3.5 w-3.5" /> Restore Availability
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            </motion.div>
                        ))}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border bg-card">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b bg-muted/30 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Item</th>
                                    <th className="px-4 py-3">Type</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {filtered.map((item) => (
                                    <tr key={`${item.target_type}:${item.target_id}`}>
                                        <td className="px-4 py-3 font-medium">{item.name}</td>
                                        <td className="px-4 py-3 capitalize text-muted-foreground">{item.target_type.replace('_', ' ')}</td>
                                        <td className="px-4 py-3">{item.reason_label}</td>
                                        <td className="px-4 py-3 text-right">
                                            {item.available ? (
                                                <Button variant="ghost" size="sm" className="text-destructive" onClick={() => setSoldOutTarget(item)}>Mark Sold Out</Button>
                                            ) : (
                                                <Button variant="ghost" size="sm" onClick={() => restoreItem(item)}>Restore</Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {/* Quick Sold-Out Dialog */}
            <Dialog open={!!soldOutTarget} onOpenChange={(open) => !open && setSoldOutTarget(null)}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Mark Sold Out — {soldOutTarget?.name}</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-4 text-sm">
                        <div>
                            <label className="font-medium">Reason</label>
                            <Input className="mt-1 rounded-full" value={soldOutReason} onChange={(e) => setSoldOutReason(e.target.value)} />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button variant="outline" className="rounded-full" onClick={() => setSoldOutTarget(null)}>Cancel</Button>
                            <Button variant="destructive" className="rounded-full" onClick={confirmSoldOut}>Confirm Sold Out</Button>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>

            {/* Add Schedule Dialog */}
            <Dialog open={scheduleOpen} onOpenChange={setScheduleOpen}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Add Selling Schedule</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-4 text-sm">
                        <div>
                            <label className="font-medium">Target Item</label>
                            <select value={schedTargetIdx} onChange={(e) => setSchedTargetIdx(Number(e.target.value))} className="mt-1 w-full rounded-full border bg-background px-3 py-2">
                                {targets.map((t, i) => (
                                    <option key={`${t.target_type}:${t.target_id}`} value={i}>{t.name}</option>
                                ))}
                            </select>
                        </div>
                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label className="font-medium">Start Time</label>
                                <Input type="time" className="mt-1 rounded-full" value={schedStart} onChange={(e) => setSchedStart(e.target.value)} />
                            </div>
                            <div>
                                <label className="font-medium">End Time</label>
                                <Input type="time" className="mt-1 rounded-full" value={schedEnd} onChange={(e) => setSchedEnd(e.target.value)} />
                            </div>
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button variant="outline" className="rounded-full" onClick={() => setScheduleOpen(false)}>Cancel</Button>
                            <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={saveSchedule}>Save Schedule</Button>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
