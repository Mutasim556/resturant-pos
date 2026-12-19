import { Head, router } from '@inertiajs/react';
import { motion } from 'motion/react';
import { Eye, Pencil, Plus, RotateCcw, Search, Trash2, Wheat } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

import { IngredientFormWorkspace, type IngredientItem } from '../../components/IngredientFormWorkspace';
import { IngredientDetailsDialog } from '../../components/IngredientDetailsDialog';

interface Props {
    ingredients: IngredientItem[];
    metrics: {
        total_ingredients: number;
        categories_count: number;
        verified_specs: number;
        archived_ingredients: number;
    };
}

export default function IngredientsIndex({ ingredients, metrics }: Props) {
    const [search, setSearch] = useState('');
    const [dimensionFilter, setDimensionFilter] = useState<'all' | 'mass' | 'volume' | 'count'>('all');
    const [statusFilter, setStatusFilter] = useState<'all' | 'active' | 'draft' | 'archived'>('all');
    const [viewMode, setViewMode] = useState<'cards' | 'table'>('cards');

    const [formOpen, setFormOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<IngredientItem | null>(null);
    const [viewingItem, setViewingItem] = useState<IngredientItem | null>(null);
    const [deletingItem, setDeletingItem] = useState<IngredientItem | null>(null);

    const [name, setName] = useState('');
    const [code, setCode] = useState('');
    const [dimension, setDimension] = useState<'mass' | 'volume' | 'count'>('mass');
    const [purchaseUnitName, setPurchaseUnitName] = useState('');
    const [purchaseUnitQty, setPurchaseUnitQty] = useState('');
    const [purchaseUnitCode, setPurchaseUnitCode] = useState('kg');
    const [supplierName, setSupplierName] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const openCreate = () => {
        setEditingItem(null);
        setName('');
        setCode('');
        setDimension('mass');
        setPurchaseUnitName('');
        setPurchaseUnitQty('');
        setPurchaseUnitCode('kg');
        setSupplierName('');
        setFormOpen(true);
    };

    const openEdit = (item: IngredientItem) => {
        setEditingItem(item);
        setName(item.name);
        setCode(item.code);
        setDimension(item.dimension);
        setPurchaseUnitName(item.purchase_unit_name ?? '');
        setPurchaseUnitQty(item.purchase_unit_quantity ? String(item.purchase_unit_quantity) : '');
        setPurchaseUnitCode(item.purchase_unit_code ?? item.canonical_unit);
        setSupplierName(item.specifications[0]?.supplier_name ?? '');
        setFormOpen(true);
    };

    const submitForm = (status: 'draft' | 'active') => {
        setSubmitting(true);
        const payload = {
            name,
            code,
            dimension,
            purchase_unit_name: purchaseUnitName || null,
            purchase_unit_quantity: purchaseUnitQty || null,
            purchase_unit_code: purchaseUnitCode || null,
            supplier_name: supplierName || null,
            status,
            version: editingItem?.version ?? 1,
        };

        if (editingItem) {
            router.patch(`/restaurant/ingredients/${editingItem.id}`, payload, {
                onSuccess: () => setFormOpen(false),
                onFinish: () => setSubmitting(false),
            });
        } else {
            router.post('/restaurant/ingredients', payload, {
                onSuccess: () => setFormOpen(false),
                onFinish: () => setSubmitting(false),
            });
        }
    };

    const filtered = ingredients.filter((i) => {
        if (statusFilter === 'archived' && i.status !== 'archived') return false;
        if (statusFilter !== 'archived' && i.status === 'archived') return false;
        if (statusFilter === 'active' && i.status !== 'active') return false;
        if (statusFilter === 'draft' && i.status !== 'draft') return false;
        if (dimensionFilter !== 'all' && i.dimension !== dimensionFilter) return false;
        if (search) {
            const q = search.toLowerCase();
            if (!i.name.toLowerCase().includes(q) && !i.code.toLowerCase().includes(q)) return false;
        }
        return true;
    });

    return (
        <>
            <Head title="Ingredients" />
            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Ingredient Master</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage ingredients, measurement dimensions, purchase packaging, and supplier specifications.
                        </p>
                    </div>
                    <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={openCreate}>
                        <Plus className="mr-1.5 h-4 w-4" /> Add Ingredient
                    </Button>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Total Ingredients" value={metrics.total_ingredients} icon={Wheat} variant="sage" />
                    <ColorfulMetricCard title="Categories" value={metrics.categories_count} icon={Wheat} variant="blue" />
                    <ColorfulMetricCard title="Verified Specs" value={metrics.verified_specs} icon={Wheat} variant="emerald" />
                    <ColorfulMetricCard title="Archived" value={metrics.archived_ingredients} icon={Wheat} variant="violet" />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card p-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative">
                            <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input className="w-56 rounded-full pl-9" placeholder="Search ingredients..." value={search} onChange={(e) => setSearch(e.target.value)} />
                        </div>
                        <select value={dimensionFilter} onChange={(e) => setDimensionFilter(e.target.value as 'all' | 'mass' | 'volume' | 'count')} className="rounded-full border bg-background px-3 py-1.5 text-xs">
                            <option value="all">All Dimensions</option>
                            <option value="mass">Mass (g/kg)</option>
                            <option value="volume">Volume (ml/L)</option>
                            <option value="count">Count (piece)</option>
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
                        {filtered.map((item) => {
                            const factor = item.purchase_unit_code === 'kg' || item.purchase_unit_code === 'l' ? 1000 : 1;
                            const canonicalPackQty = (item.purchase_unit_quantity ?? 0) * factor;
                            const verifiedCount = item.specifications.filter((s) => s.verification_status === 'verified').length;

                            return (
                                <motion.div key={item.id} whileHover={{ y: -2 }} className="flex flex-col overflow-hidden rounded-2xl border bg-card shadow-sm">
                                    <div className="relative flex items-center gap-3.5 bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] px-5 py-4 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                        <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/50 dark:bg-black/20">
                                            <Wheat className="h-6 w-6" />
                                        </div>
                                        <div className="min-w-0">
                                            <div className="font-mono text-xs opacity-80">{item.code}</div>
                                            <div className="truncate text-lg font-bold">{item.name}</div>
                                            <div className="text-xs capitalize opacity-85">Ingredient · {item.dimension} based</div>
                                        </div>
                                    </div>
                                    <div className="flex-1 space-y-3 p-4 text-xs">
                                        <div className="grid grid-cols-2 gap-2.5">
                                            <div className="rounded-xl bg-[#DBEAFE]/70 p-2.5 text-[#1E3A8A] dark:bg-[#1D3557]/70 dark:text-[#DBEAFE]">
                                                <div className="text-[10px] font-semibold uppercase opacity-80">Base Unit</div>
                                                <div className="mt-0.5 text-sm font-bold">{item.canonical_unit}</div>
                                            </div>
                                            <div className="rounded-xl bg-[#FEF3C7]/80 p-2.5 text-[#5C3D0E] dark:bg-[#493B18]/70 dark:text-[#FEF3C7]">
                                                <div className="text-[10px] font-semibold uppercase opacity-80">Purchase Pack</div>
                                                <div className="mt-0.5 text-sm font-bold">
                                                    {item.purchase_unit_quantity ? `${item.purchase_unit_quantity} ${item.purchase_unit_code}` : '—'}
                                                </div>
                                                {item.purchase_unit_quantity && (
                                                    <div className="text-[10px] opacity-80">
                                                        1 {item.purchase_unit_name || 'Pack'} = {canonicalPackQty.toLocaleString()} {item.canonical_unit}
                                                    </div>
                                                )}
                                            </div>
                                            <div className="rounded-xl bg-[#EDE4FF]/80 p-2.5 text-[#3B1E78] dark:bg-[#33264C]/70 dark:text-[#EDE4FF]">
                                                <div className="text-[10px] font-semibold uppercase opacity-80">Specifications</div>
                                                <div className="mt-0.5 text-sm font-bold">{item.specifications.length}</div>
                                                <div className="text-[10px] opacity-80">{verifiedCount} verified</div>
                                            </div>
                                            <div className="rounded-xl bg-muted/50 p-2.5">
                                                <div className="text-[10px] font-semibold uppercase text-muted-foreground">Recipe Usage</div>
                                                <div className="mt-0.5 text-sm font-bold">—</div>
                                                <div className="text-[10px] text-muted-foreground">Not established</div>
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-2 border-t pt-3">
                                            <Button variant="outline" size="sm" className="flex-1 rounded-xl" onClick={() => setViewingItem(item)}>
                                                <Eye className="mr-1 h-3.5 w-3.5" /> View
                                            </Button>
                                            {item.status !== 'archived' ? (
                                                <>
                                                    <Button size="sm" className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => openEdit(item)}>
                                                        <Pencil className="mr-1 h-3.5 w-3.5" /> Edit
                                                    </Button>
                                                    <Button variant="outline" size="sm" className="flex-1 rounded-xl border-destructive/40 text-destructive" onClick={() => setDeletingItem(item)}>
                                                        <Trash2 className="mr-1 h-3.5 w-3.5" /> Delete
                                                    </Button>
                                                </>
                                            ) : (
                                                <Button
                                                    size="sm"
                                                    className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                                                    onClick={() => router.post(`/restaurant/ingredients/${item.id}/restore`)}
                                                >
                                                    <RotateCcw className="mr-1 h-3.5 w-3.5" /> Restore
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                </motion.div>
                            );
                        })}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border bg-card">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b bg-muted/30 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Ingredient</th>
                                    <th className="px-4 py-3">Dimension</th>
                                    <th className="px-4 py-3">Canonical Unit</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {filtered.map((item) => (
                                    <tr key={item.id}>
                                        <td className="px-4 py-3 font-medium">{item.name}</td>
                                        <td className="px-4 py-3 capitalize">{item.dimension}</td>
                                        <td className="px-4 py-3">{item.canonical_unit}</td>
                                        <td className="px-4 py-3 capitalize">{item.status}</td>
                                        <td className="px-4 py-3 text-right">
                                            <Button variant="ghost" size="sm" onClick={() => setViewingItem(item)}>View</Button>
                                            {item.status !== 'archived' && <Button variant="ghost" size="sm" onClick={() => openEdit(item)}>Edit</Button>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <IngredientFormWorkspace
                open={formOpen}
                onOpenChange={setFormOpen}
                editingItem={editingItem}
            />

            <IngredientDetailsDialog
                item={viewingItem}
                open={!!viewingItem}
                onOpenChange={(open) => !open && setViewingItem(null)}
                onEdit={(i) => openEdit(i)}
                onDelete={(i) => setDeletingItem(i)}
            />

            <Dialog open={!!deletingItem} onOpenChange={(open) => !open && setDeletingItem(null)}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Archive Ingredient</DialogTitle>
                    </DialogHeader>
                    {deletingItem && (
                        <div className="space-y-4 text-sm">
                            <p>Are you sure you want to archive <strong>{deletingItem.name}</strong> ({deletingItem.code})?</p>
                            <div className="flex justify-end gap-2">
                                <Button variant="outline" className="rounded-full" onClick={() => setDeletingItem(null)}>Cancel</Button>
                                <Button variant="destructive" className="rounded-full" onClick={() => router.post(`/restaurant/ingredients/${deletingItem.id}/archive`, {}, { onFinish: () => setDeletingItem(null) })}>Delete Ingredient</Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
