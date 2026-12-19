import { Head, router } from '@inertiajs/react';
import { motion } from 'motion/react';
import { Calculator, Eye, Pencil, Plus, Search, Tags, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

import { PriceFormWorkspace, type PriceEntryItem } from '../../components/PriceFormWorkspace';
import { PriceDetailsDialog } from '../../components/PriceDetailsDialog';

interface BranchOption {
    id: string;
    name: string;
    code: string;
}

interface ProductOption {
    id: string;
    name: string;
    sku: string;
    pricing_mode: string;
    base_price_pence: number | null;
    variants: Array<{ id: string; name: string; sku: string; price_pence: number }>;
}

interface ComboOption {
    id: string;
    name: string;
    code: string;
    price_pence: number;
}

interface ModifierOptionItem {
    id: string;
    name: string;
    code: string;
    price_pence: number;
}

interface Props {
    entries: PriceEntryItem[];
    branches: BranchOption[];
    products: ProductOption[];
    combos: ComboOption[];
    options: ModifierOptionItem[];
    metrics: {
        total_entries: number;
        branch_overrides: number;
        channel_overrides: number;
        scheduled_entries: number;
    };
}

export default function BranchPricingIndex({ entries, branches, products, combos, options, metrics }: Props) {
    const [search, setSearch] = useState('');
    const [branchFilter, setBranchFilter] = useState('');
    const [statusFilter, setStatusFilter] = useState<'all' | 'published' | 'draft' | 'withdrawn'>('all');
    const [viewMode, setViewMode] = useState<'cards' | 'table'>('cards');

    const [formOpen, setFormOpen] = useState(false);
    const [editingEntry, setEditingEntry] = useState<PriceEntryItem | null>(null);
    const [viewingEntry, setViewingEntry] = useState<PriceEntryItem | null>(null);
    const [simOpen, setSimOpen] = useState(false);

    // Form state
    const [targetType, setTargetType] = useState<'product' | 'variant' | 'modifier_option' | 'combo'>('product');
    const [targetId, setTargetId] = useState(products[0]?.id ?? '');
    const [branchId, setBranchId] = useState('');
    const [orderOrigin, setOrderOrigin] = useState('');
    const [fulfilmentMethod, setFulfilmentMethod] = useState('');
    const [pricePounds, setPricePounds] = useState('0.00');
    const [effectiveFrom, setEffectiveFrom] = useState('');
    const [effectiveUntil, setEffectiveUntil] = useState('');
    const [reason, setReason] = useState('');
    const [submitting, setSubmitting] = useState(false);

    // Simulator state
    const [simTargetType, setSimTargetType] = useState<'product' | 'variant' | 'modifier_option' | 'combo'>('product');
    const [simTargetId, setSimTargetId] = useState(products[0]?.id ?? '');
    const [simBranchId, setSimBranchId] = useState('');
    const [simOrigin, setSimOrigin] = useState('');
    const [simFulfilment, setSimFulfilment] = useState('');
    const [simResult, setSimResult] = useState<{ amount_pence: number; scope: string; source: string; fallback_path: string[] } | null>(null);

    const openCreate = () => {
        setEditingEntry(null);
        setTargetType('product');
        setTargetId(products[0]?.id ?? '');
        setBranchId('');
        setOrderOrigin('');
        setFulfilmentMethod('');
        setPricePounds('0.00');
        setEffectiveFrom('');
        setEffectiveUntil('');
        setReason('');
        setFormOpen(true);
    };

    const openEdit = (entry: PriceEntryItem) => {
        setEditingEntry(entry);
        setTargetType(entry.target_type === 'serving_size' ? 'combo' : entry.target_type);
        setTargetId(entry.target_id);
        setBranchId(entry.branch_id ?? '');
        setOrderOrigin(entry.order_origin ?? '');
        setFulfilmentMethod(entry.fulfilment_method ?? '');
        setPricePounds((entry.price_pence / 100).toFixed(2));
        setEffectiveFrom(entry.effective_from ? entry.effective_from.slice(0, 16) : '');
        setEffectiveUntil(entry.effective_until ? entry.effective_until.slice(0, 16) : '');
        setReason(entry.reason ?? '');
        setFormOpen(true);
    };

    const submitForm = (status: 'draft' | 'published') => {
        setSubmitting(true);
        const payload = {
            target_type: targetType,
            target_id: targetId,
            branch_id: branchId || null,
            order_origin: orderOrigin || null,
            fulfilment_method: fulfilmentMethod || null,
            price_pence: Math.max(0, Math.round((parseFloat(pricePounds) || 0) * 100)),
            effective_from: effectiveFrom || null,
            effective_until: effectiveUntil || null,
            reason: reason || null,
            status,
            version: editingEntry?.version ?? 1,
        };

        if (editingEntry) {
            router.patch(`/restaurant/branch-pricing/${editingEntry.id}`, payload, {
                onSuccess: () => setFormOpen(false),
                onFinish: () => setSubmitting(false),
            });
        } else {
            router.post('/restaurant/branch-pricing', payload, {
                onSuccess: () => setFormOpen(false),
                onFinish: () => setSubmitting(false),
            });
        }
    };

    const runSimulation = async () => {
        const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? '';
        const res = await fetch('/restaurant/branch-pricing/simulate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({
                target_type: simTargetType,
                target_id: simTargetId,
                branch_id: simBranchId || null,
                order_origin: simOrigin || null,
                fulfilment_method: simFulfilment || null,
            }),
        });
        if (res.ok) {
            setSimResult(await res.json());
        }
    };

    const getTargetsForType = (type: string) => {
        if (type === 'product') return products.map((p) => ({ id: p.id, label: `${p.name} (${p.sku})` }));
        if (type === 'variant') {
            return products.flatMap((p) => p.variants.map((v) => ({ id: v.id, label: `${p.name} — ${v.name} (${v.sku})` })));
        }
        if (type === 'combo') return combos.map((c) => ({ id: c.id, label: `${c.name} (${c.code})` }));
        return options.map((o) => ({ id: o.id, label: `${o.name} (${o.code})` }));
    };

    const filtered = entries.filter((e) => {
        if (statusFilter !== 'all' && e.status !== statusFilter) return false;
        if (branchFilter && e.branch_id !== branchFilter) return false;
        if (search) {
            const q = search.toLowerCase();
            if (!e.target_name.toLowerCase().includes(q) && !e.branch_name.toLowerCase().includes(q)) return false;
        }
        return true;
    });

    return (
        <>
            <Head title="Branch Pricing" />
            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Branch & Channel Pricing</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage branch overrides, channel pricing, effective date schedules, and immutable price versions.
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button variant="outline" className="rounded-full" onClick={() => setSimOpen(true)}>
                            <Calculator className="mr-1.5 h-4 w-4" /> Price Simulator
                        </Button>
                        <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={openCreate}>
                            <Plus className="mr-1.5 h-4 w-4" /> Add Price Override
                        </Button>
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Published Overrides" value={metrics.total_entries} icon={Tags} variant="sage" />
                    <ColorfulMetricCard title="Branch Overrides" value={metrics.branch_overrides} icon={Tags} variant="blue" />
                    <ColorfulMetricCard title="Channel Overrides" value={metrics.channel_overrides} icon={Tags} variant="violet" />
                    <ColorfulMetricCard title="Scheduled Prices" value={metrics.scheduled_entries} icon={Tags} variant="amber" />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card p-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative">
                            <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input className="w-56 rounded-full pl-9" placeholder="Search target or branch..." value={search} onChange={(e) => setSearch(e.target.value)} />
                        </div>
                        <select value={branchFilter} onChange={(e) => setBranchFilter(e.target.value)} className="rounded-full border bg-background px-3 py-1.5 text-xs">
                            <option value="">All Branches</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>{b.name}</option>
                            ))}
                        </select>
                        {(['all', 'published', 'draft', 'withdrawn'] as const).map((st) => (
                            <button
                                key={st}
                                type="button"
                                onClick={() => setStatusFilter(st)}
                                className={`rounded-full px-3 py-1.5 text-xs font-medium capitalize ${
                                    statusFilter === st ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'text-muted-foreground hover:bg-muted'
                                }`}
                            >
                                {st}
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
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {filtered.map((entry) => (
                            <motion.div key={entry.id} whileHover={{ y: -2 }} className="flex flex-col overflow-hidden rounded-2xl border bg-card shadow-sm">
                                <div className="relative flex h-24 items-center justify-between bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] px-5 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                    <div className="min-w-0 pr-2">
                                        <div className="text-[11px] uppercase opacity-80">{entry.target_type.replace('_', ' ')} · v{entry.version}</div>
                                        <div className="truncate text-base font-bold">{entry.target_name}</div>
                                    </div>
                                    <div className="shrink-0 rounded-2xl bg-white/60 px-3 py-1.5 text-sm font-bold dark:bg-black/25">
                                        £{(entry.price_pence / 100).toFixed(2)}
                                    </div>
                                </div>
                                <div className="flex-1 space-y-2 p-4 text-xs">
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Branch</span>
                                        <span className="font-semibold">{entry.branch_name}</span>
                                    </div>
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Channel</span>
                                        <span>{[entry.order_origin, entry.fulfilment_method].filter(Boolean).join(' · ') || 'All Channels'}</span>
                                    </div>
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Status</span>
                                        <span className="capitalize font-medium">{entry.status}</span>
                                    </div>
                                    <div className="flex items-center gap-2 border-t pt-3">
                                        <Button variant="outline" size="sm" className="flex-1 rounded-xl" onClick={() => setViewingEntry(entry)}>
                                            <Eye className="mr-1 h-3.5 w-3.5" /> View
                                        </Button>
                                        {entry.status !== 'withdrawn' && (
                                            <>
                                                <Button size="sm" className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => openEdit(entry)}>
                                                    <Pencil className="mr-1 h-3.5 w-3.5" /> Edit
                                                </Button>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    className="flex-1 rounded-xl border-destructive/40 text-destructive"
                                                    onClick={() => router.post(`/restaurant/branch-pricing/${entry.id}/withdraw`)}
                                                >
                                                    <Trash2 className="mr-1 h-3.5 w-3.5" /> Withdraw
                                                </Button>
                                            </>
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
                                    <th className="px-4 py-3">Target</th>
                                    <th className="px-4 py-3">Branch</th>
                                    <th className="px-4 py-3">Channel</th>
                                    <th className="px-4 py-3">Price</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {filtered.map((entry) => (
                                    <tr key={entry.id}>
                                        <td className="px-4 py-3 font-medium">{entry.target_name}</td>
                                        <td className="px-4 py-3">{entry.branch_name}</td>
                                        <td className="px-4 py-3">{[entry.order_origin, entry.fulfilment_method].filter(Boolean).join(' · ') || 'All'}</td>
                                        <td className="px-4 py-3 font-semibold">£{(entry.price_pence / 100).toFixed(2)}</td>
                                        <td className="px-4 py-3 capitalize">{entry.status}</td>
                                        <td className="px-4 py-3 text-right">
                                            <Button variant="ghost" size="sm" onClick={() => setViewingEntry(entry)}>View</Button>
                                            {entry.status !== 'withdrawn' && <Button variant="ghost" size="sm" onClick={() => openEdit(entry)}>Edit</Button>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {/* Large 5-Step Add / Edit Price Workspace */}
            <PriceFormWorkspace
                open={formOpen}
                onOpenChange={setFormOpen}
                editingEntry={editingEntry}
                branches={branches}
                products={products}
                combos={combos}
                options={options}
            />

            {/* Large View Price Workspace */}
            <PriceDetailsDialog
                entry={viewingEntry}
                open={!!viewingEntry}
                onOpenChange={(open) => !open && setViewingEntry(null)}
                onEdit={(e) => openEdit(e)}
                onWithdraw={(e) => router.post(`/restaurant/branch-pricing/${e.id}/withdraw`)}
            />

            {/* Price Simulator Modal */}
            <Dialog open={simOpen} onOpenChange={setSimOpen}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Authoritative Price Simulator</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-3 text-sm">
                        <div className="grid grid-cols-2 gap-2">
                            <select
                                value={simTargetType}
                                onChange={(e) => {
                                    const nextType = e.target.value as 'product' | 'variant' | 'modifier_option' | 'combo';
                                    setSimTargetType(nextType);
                                    setSimTargetId(getTargetsForType(nextType)[0]?.id ?? '');
                                }}
                                className="rounded-full border bg-background px-3 py-2"
                            >
                                <option value="product">Product</option>
                                <option value="variant">Variant</option>
                                <option value="combo">Combo</option>
                                <option value="modifier_option">Modifier Option</option>
                            </select>
                            <select value={simTargetId} onChange={(e) => setSimTargetId(e.target.value)} className="rounded-full border bg-background px-3 py-2">
                                {getTargetsForType(simTargetType).map((t) => (
                                    <option key={t.id} value={t.id}>{t.label}</option>
                                ))}
                            </select>
                        </div>
                        <div className="grid grid-cols-3 gap-2">
                            <select value={simBranchId} onChange={(e) => setSimBranchId(e.target.value)} className="rounded-full border bg-background px-3 py-2 text-xs">
                                <option value="">All Branches</option>
                                {branches.map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}
                            </select>
                            <select value={simOrigin} onChange={(e) => setSimOrigin(e.target.value)} className="rounded-full border bg-background px-3 py-2 text-xs">
                                <option value="">All Origins</option>
                                <option value="pos">POS</option>
                                <option value="website">Website</option>
                            </select>
                            <select value={simFulfilment} onChange={(e) => setSimFulfilment(e.target.value)} className="rounded-full border bg-background px-3 py-2 text-xs">
                                <option value="">All Fulfilment</option>
                                <option value="takeaway">Takeaway</option>
                                <option value="delivery">Delivery</option>
                            </select>
                        </div>
                        <Button className="w-full rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={runSimulation}>
                            Resolve Price
                        </Button>
                        {simResult && (
                            <div className="rounded-2xl border bg-muted/30 p-4 space-y-1.5">
                                <div className="text-lg font-bold text-primary">£{(simResult.amount_pence / 100).toFixed(2)}</div>
                                <div className="text-xs text-muted-foreground">Source: {simResult.scope} ({simResult.source})</div>
                                <div className="text-xs text-muted-foreground">Fallback path: {simResult.fallback_path.join(' → ')}</div>
                            </div>
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
