import { Head, router } from '@inertiajs/react';
import { motion } from 'motion/react';
import { Eye, Package, Pencil, Plus, RotateCcw, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { ComboFormWorkspace, type ComboProductTarget, type ComboRecord } from '../../components/ComboFormWorkspace';
import { ComboDetailsDialog } from '../../components/ComboDetailsDialog';

interface Props {
    combos: ComboRecord[];
    products: ComboProductTarget[];
    metrics: {
        total_combos: number;
        fixed_combos: number;
        meal_upgrades: number;
        component_groups: number;
    };
}

export default function ComboMealsIndex({ combos, products, metrics }: Props) {
    const [search, setSearch] = useState('');
    const [typeFilter, setTypeFilter] = useState<'all' | 'fixed_combo' | 'meal_upgrade'>('all');
    const [statusFilter, setStatusFilter] = useState<'all' | 'active' | 'draft' | 'archived'>('all');
    const [viewMode, setViewMode] = useState<'cards' | 'table'>('cards');
    const [workspaceOpen, setWorkspaceOpen] = useState(false);
    const [editingCombo, setEditingCombo] = useState<ComboRecord | null>(null);
    const [viewingCombo, setViewingCombo] = useState<ComboRecord | null>(null);
    const [deletingCombo, setDeletingCombo] = useState<ComboRecord | null>(null);

    const filtered = combos.filter((c) => {
        if (statusFilter === 'archived' && c.status !== 'archived') return false;
        if (statusFilter !== 'archived' && c.status === 'archived') return false;
        if (statusFilter === 'active' && c.status !== 'active') return false;
        if (statusFilter === 'draft' && c.status !== 'draft') return false;
        if (typeFilter !== 'all' && c.combo_type !== typeFilter) return false;
        if (search) {
            const q = search.toLowerCase();
            if (!c.name.toLowerCase().includes(q) && !c.code.toLowerCase().includes(q)) return false;
        }
        return true;
    });

    return (
        <>
            <Head title="Combo Meals" />
            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Combo Meals</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage fixed-price platters, kids meals, meal upgrades, component groups, and substitutions.
                        </p>
                    </div>
                    <Button
                        className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                        onClick={() => {
                            setEditingCombo(null);
                            setWorkspaceOpen(true);
                        }}
                    >
                        <Plus className="mr-1.5 h-4 w-4" /> Add Combo
                    </Button>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Total Combos" value={metrics.total_combos} icon={Package} variant="sage" />
                    <ColorfulMetricCard title="Fixed-Price Meals" value={metrics.fixed_combos} icon={Package} variant="amber" />
                    <ColorfulMetricCard title="Meal Upgrades" value={metrics.meal_upgrades} icon={Package} variant="blue" />
                    <ColorfulMetricCard title="Component Groups" value={metrics.component_groups} icon={Package} variant="violet" />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card p-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative">
                            <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input className="w-56 rounded-full pl-9" placeholder="Search combos..." value={search} onChange={(e) => setSearch(e.target.value)} />
                        </div>
                        <select value={typeFilter} onChange={(e) => setTypeFilter(e.target.value as 'all' | 'fixed_combo' | 'meal_upgrade')} className="rounded-full border bg-background px-3 py-1.5 text-xs">
                            <option value="all">All Types</option>
                            <option value="fixed_combo">Fixed-Price Combo</option>
                            <option value="meal_upgrade">Meal Upgrade</option>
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
                        {filtered.map((combo) => (
                            <motion.div key={combo.id} whileHover={{ y: -2 }} className="flex flex-col overflow-hidden rounded-2xl border bg-card shadow-sm">
                                <div className="relative flex h-28 items-center justify-between bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] px-5 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                    <div>
                                        <div className="font-mono text-xs opacity-80">{combo.code}</div>
                                        <div className="text-lg font-bold">{combo.name}</div>
                                        <div className="text-xs opacity-85">{combo.combo_type === 'fixed_combo' ? 'Fixed-Price Combo' : 'Meal Upgrade'}</div>
                                    </div>
                                    <div className="rounded-2xl bg-white/60 px-3 py-1.5 text-sm font-bold dark:bg-black/25">
                                        {combo.combo_type === 'meal_upgrade' ? `+£${(combo.price_pence / 100).toFixed(2)}` : `£${(combo.price_pence / 100).toFixed(2)}`}
                                    </div>
                                </div>
                                <div className="flex-1 space-y-2.5 p-4 text-xs">
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Serving</span>
                                        <span className="font-semibold">
                                            {combo.serving_mode === 'variable_sharing' && combo.serving_sizes.length > 0
                                                ? combo.serving_sizes.map((s) => s.name).join(' / ')
                                                : `Serves ${combo.min_people}${combo.max_people ? `–${combo.max_people}` : ''}`}
                                        </span>
                                    </div>
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Component Groups</span>
                                        <span className="font-semibold">{combo.component_groups.length}</span>
                                    </div>
                                    {combo.combo_type === 'meal_upgrade' && (
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">Eligible Products</span>
                                            <span className="font-semibold">{combo.assignments.length}</span>
                                        </div>
                                    )}
                                    <div className="flex items-center gap-2 border-t pt-3">
                                        <Button variant="outline" size="sm" className="flex-1 rounded-xl" onClick={() => setViewingCombo(combo)}>
                                            <Eye className="mr-1 h-3.5 w-3.5" /> View
                                        </Button>
                                        {combo.status !== 'archived' ? (
                                            <>
                                                <Button
                                                    size="sm"
                                                    className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                                                    onClick={() => {
                                                        setEditingCombo(combo);
                                                        setWorkspaceOpen(true);
                                                    }}
                                                >
                                                    <Pencil className="mr-1 h-3.5 w-3.5" /> Edit
                                                </Button>
                                                <Button variant="outline" size="sm" className="flex-1 rounded-xl border-destructive/40 text-destructive" onClick={() => setDeletingCombo(combo)}>
                                                    <Trash2 className="mr-1 h-3.5 w-3.5" /> Delete
                                                </Button>
                                            </>
                                        ) : (
                                            <Button
                                                size="sm"
                                                className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                                                onClick={() => router.post(`/restaurant/combo-meals/${combo.id}/restore`)}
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
                                    <th className="px-4 py-3">Combo</th>
                                    <th className="px-4 py-3">Type</th>
                                    <th className="px-4 py-3">Price</th>
                                    <th className="px-4 py-3">Groups</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {filtered.map((combo) => (
                                    <tr key={combo.id}>
                                        <td className="px-4 py-3 font-medium">{combo.name}</td>
                                        <td className="px-4 py-3 text-muted-foreground">{combo.combo_type === 'fixed_combo' ? 'Fixed Combo' : 'Meal Upgrade'}</td>
                                        <td className="px-4 py-3 font-semibold">{combo.combo_type === 'meal_upgrade' ? `+£${(combo.price_pence / 100).toFixed(2)}` : `£${(combo.price_pence / 100).toFixed(2)}`}</td>
                                        <td className="px-4 py-3">{combo.component_groups.length}</td>
                                        <td className="px-4 py-3 capitalize">{combo.status}</td>
                                        <td className="px-4 py-3 text-right">
                                            <Button variant="ghost" size="sm" onClick={() => setViewingCombo(combo)}>View</Button>
                                            {combo.status !== 'archived' && (
                                                <Button variant="ghost" size="sm" onClick={() => { setEditingCombo(combo); setWorkspaceOpen(true); }}>Edit</Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <ComboFormWorkspace
                open={workspaceOpen}
                onOpenChange={setWorkspaceOpen}
                products={products}
                editingCombo={editingCombo}
            />

            <ComboDetailsDialog
                combo={viewingCombo}
                open={!!viewingCombo}
                onOpenChange={(open) => !open && setViewingCombo(null)}
                onEdit={(c) => { setEditingCombo(c); setWorkspaceOpen(true); }}
                onDelete={(c) => setDeletingCombo(c)}
            />

            <Dialog open={!!deletingCombo} onOpenChange={(open) => !open && setDeletingCombo(null)}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Archive Combo Meal</DialogTitle>
                    </DialogHeader>
                    {deletingCombo && (
                        <div className="space-y-4 text-sm">
                            <p>Are you sure you want to archive <strong>{deletingCombo.name}</strong> ({deletingCombo.code})?</p>
                            <div className="flex justify-end gap-2">
                                <Button variant="outline" className="rounded-full" onClick={() => setDeletingCombo(null)}>Cancel</Button>
                                <Button
                                    variant="destructive"
                                    className="rounded-full"
                                    onClick={() => router.post(`/restaurant/combo-meals/${deletingCombo.id}/archive`, {}, { onFinish: () => setDeletingCombo(null) })}
                                >
                                    Delete Combo
                                </Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
