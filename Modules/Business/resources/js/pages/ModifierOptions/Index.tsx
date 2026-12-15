import { Head, router } from '@inertiajs/react';
import { motion } from 'motion/react';
import { Eye, Pencil, Plus, RotateCcw, Search, SlidersHorizontal, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    ModifierOptionFormWorkspace,
    type GroupOption,
    type ModifierOptionRecord,
    type ProductOverrideTarget,
} from '../../components/ModifierOptionFormWorkspace';
import { ModifierOptionDetailsDialog } from '../../components/ModifierOptionDetailsDialog';

interface Props {
    options: ModifierOptionRecord[];
    groups: GroupOption[];
    products: ProductOverrideTarget[];
    metrics: {
        total_options: number;
        free_options: number;
        paid_options: number;
        repeatable_options: number;
    };
}

export default function ModifierOptionsIndex({ options, groups, products, metrics }: Props) {
    const [search, setSearch] = useState('');
    const [groupFilter, setGroupFilter] = useState('');
    const [priceFilter, setPriceFilter] = useState<'all' | 'free' | 'paid'>('all');
    const [statusFilter, setStatusFilter] = useState<'all' | 'active' | 'draft' | 'archived'>('all');
    const [viewMode, setViewMode] = useState<'cards' | 'table'>('cards');
    const [workspaceOpen, setWorkspaceOpen] = useState(false);
    const [editingOption, setEditingOption] = useState<ModifierOptionRecord | null>(null);
    const [viewingOption, setViewingOption] = useState<ModifierOptionRecord | null>(null);
    const [deletingOption, setDeletingOption] = useState<ModifierOptionRecord | null>(null);

    const filtered = options.filter((o) => {
        if (statusFilter === 'archived' && o.status !== 'archived') return false;
        if (statusFilter !== 'archived' && o.status === 'archived') return false;
        if (statusFilter === 'active' && o.status !== 'active') return false;
        if (statusFilter === 'draft' && o.status !== 'draft') return false;
        if (groupFilter && o.modifier_group_id !== groupFilter) return false;
        if (priceFilter === 'free' && o.price_pence > 0) return false;
        if (priceFilter === 'paid' && o.price_pence === 0) return false;
        if (search) {
            const q = search.toLowerCase();
            if (!o.name.toLowerCase().includes(q) && !o.code.toLowerCase().includes(q) && !o.modifier_group_name.toLowerCase().includes(q)) {
                return false;
            }
        }
        return true;
    });

    return (
        <>
            <Head title="Modifier Options" />
            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Modifier Options</h1>
                        <p className="text-sm text-muted-foreground">
                            Configure flavours, heat levels, sauces, sides, extras, removals, prices, overrides, and exclusion rules.
                        </p>
                    </div>
                    <Button
                        className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                        onClick={() => {
                            setEditingOption(null);
                            setWorkspaceOpen(true);
                        }}
                    >
                        <Plus className="mr-1.5 h-4 w-4" /> Add Option
                    </Button>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Total Options" value={metrics.total_options} icon={SlidersHorizontal} variant="sage" />
                    <ColorfulMetricCard title="Free Options" value={metrics.free_options} icon={SlidersHorizontal} variant="blue" />
                    <ColorfulMetricCard title="Paid Options" value={metrics.paid_options} icon={SlidersHorizontal} variant="amber" />
                    <ColorfulMetricCard title="Repeatable Options" value={metrics.repeatable_options} icon={SlidersHorizontal} variant="violet" />
                </div>

                {/* Filters */}
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card p-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative">
                            <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input className="w-56 rounded-full pl-9" placeholder="Search options..." value={search} onChange={(e) => setSearch(e.target.value)} />
                        </div>
                        <select value={groupFilter} onChange={(e) => setGroupFilter(e.target.value)} className="rounded-full border bg-background px-3 py-1.5 text-xs">
                            <option value="">All Groups</option>
                            {groups.map((g) => (
                                <option key={g.id} value={g.id}>{g.name}</option>
                            ))}
                        </select>
                        <select value={priceFilter} onChange={(e) => setPriceFilter(e.target.value as 'all' | 'free' | 'paid')} className="rounded-full border bg-background px-3 py-1.5 text-xs">
                            <option value="all">All Prices</option>
                            <option value="free">Free</option>
                            <option value="paid">Paid</option>
                        </select>
                        {(['all', 'active', 'draft', 'archived'] as const).map((st) => (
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
                        {filtered.map((opt) => (
                            <motion.div key={opt.id} whileHover={{ y: -2 }} className="flex flex-col overflow-hidden rounded-2xl border bg-card shadow-sm">
                                <div className="relative flex h-28 items-center justify-between bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] px-5 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                    <div>
                                        <div className="font-mono text-xs opacity-80">{opt.code}</div>
                                        <div className="text-lg font-bold">{opt.name}</div>
                                        <div className="text-xs opacity-85">{opt.modifier_group_name}</div>
                                    </div>
                                    <div className="rounded-2xl bg-white/60 px-3 py-1.5 text-sm font-bold dark:bg-black/25">
                                        {opt.price_pence === 0 ? 'Free' : `+£${(opt.price_pence / 100).toFixed(2)}`}
                                    </div>
                                </div>
                                <div className="flex-1 space-y-2.5 p-4 text-xs">
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Max Quantity</span>
                                        <span className="font-semibold">{opt.max_quantity}</span>
                                    </div>
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Classification</span>
                                        <span className="capitalize">{opt.classification.replace('_', ' ')}</span>
                                    </div>
                                    {opt.status !== 'archived' && (
                                        <div className="flex items-center justify-between border-t pt-2.5">
                                            <span className="font-medium">Available</span>
                                            <button
                                                type="button"
                                                role="switch"
                                                aria-checked={opt.is_available}
                                                onClick={() => router.patch(`/restaurant/modifier-options/${opt.id}/availability`)}
                                                className={`relative inline-flex h-6 w-11 items-center rounded-full transition-colors ${
                                                    opt.is_available ? 'bg-[#6B9B54]' : 'bg-muted'
                                                }`}
                                            >
                                                <span className={`inline-block h-4 w-4 transform rounded-full bg-white transition-transform ${opt.is_available ? 'translate-x-6' : 'translate-x-1'}`} />
                                            </button>
                                        </div>
                                    )}
                                    <div className="flex items-center gap-2 border-t pt-3">
                                        <Button variant="outline" size="sm" className="flex-1 rounded-xl" onClick={() => setViewingOption(opt)}>
                                            <Eye className="mr-1 h-3.5 w-3.5" /> View
                                        </Button>
                                        {opt.status !== 'archived' ? (
                                            <>
                                                <Button
                                                    size="sm"
                                                    className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                                                    onClick={() => {
                                                        setEditingOption(opt);
                                                        setWorkspaceOpen(true);
                                                    }}
                                                >
                                                    <Pencil className="mr-1 h-3.5 w-3.5" /> Edit
                                                </Button>
                                                <Button variant="outline" size="sm" className="flex-1 rounded-xl border-destructive/40 text-destructive" onClick={() => setDeletingOption(opt)}>
                                                    <Trash2 className="mr-1 h-3.5 w-3.5" /> Delete
                                                </Button>
                                            </>
                                        ) : (
                                            <Button
                                                size="sm"
                                                className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                                                onClick={() => router.post(`/restaurant/modifier-options/${opt.id}/restore`)}
                                            >
                                                <RotateCcw className="mr-1 h-3.5 w-3.5" /> Restore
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
                                    <th className="px-4 py-3">Option</th>
                                    <th className="px-4 py-3">Group</th>
                                    <th className="px-4 py-3">Price</th>
                                    <th className="px-4 py-3">Max Qty</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {filtered.map((opt) => (
                                    <tr key={opt.id}>
                                        <td className="px-4 py-3 font-medium">{opt.name}</td>
                                        <td className="px-4 py-3 text-muted-foreground">{opt.modifier_group_name}</td>
                                        <td className="px-4 py-3 font-semibold">{opt.price_pence === 0 ? 'Free' : `+£${(opt.price_pence / 100).toFixed(2)}`}</td>
                                        <td className="px-4 py-3">{opt.max_quantity}</td>
                                        <td className="px-4 py-3 capitalize">{opt.status}</td>
                                        <td className="px-4 py-3 text-right">
                                            <Button variant="ghost" size="sm" onClick={() => setViewingOption(opt)}>View</Button>
                                            {opt.status !== 'archived' && (
                                                <Button variant="ghost" size="sm" onClick={() => { setEditingOption(opt); setWorkspaceOpen(true); }}>Edit</Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <ModifierOptionFormWorkspace
                open={workspaceOpen}
                onOpenChange={setWorkspaceOpen}
                groups={groups}
                products={products}
                allOptions={options}
                editingOption={editingOption}
            />

            <ModifierOptionDetailsDialog
                option={viewingOption}
                allOptions={options}
                open={!!viewingOption}
                onOpenChange={(open) => !open && setViewingOption(null)}
                onEdit={(o) => { setEditingOption(o); setWorkspaceOpen(true); }}
                onDelete={(o) => setDeletingOption(o)}
            />

            <Dialog open={!!deletingOption} onOpenChange={(open) => !open && setDeletingOption(null)}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Archive Modifier Option</DialogTitle>
                    </DialogHeader>
                    {deletingOption && (
                        <div className="space-y-4 text-sm">
                            <p>Are you sure you want to archive <strong>{deletingOption.name}</strong> ({deletingOption.code})?</p>
                            <div className="flex justify-end gap-2">
                                <Button variant="outline" className="rounded-full" onClick={() => setDeletingOption(null)}>Cancel</Button>
                                <Button
                                    variant="destructive"
                                    className="rounded-full"
                                    onClick={() => router.post(`/restaurant/modifier-options/${deletingOption.id}/archive`, {}, { onFinish: () => setDeletingOption(null) })}
                                >
                                    Delete Option
                                </Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
