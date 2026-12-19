import { Head, router, useForm } from '@inertiajs/react';
import { motion, AnimatePresence } from 'motion/react';
import {
    CheckCircle2,
    Eye,
    Layers,
    ListChecks,
    Pencil,
    Plus,
    Repeat,
    RotateCcw,
    Search,
    ShieldAlert,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';

interface ModifierGroupItem {
    id: string;
    code: string;
    name: string;
    display_name: string | null;
    description: string | null;
    selection_type: 'single' | 'multiple';
    minimum_selections: number;
    maximum_selections: number;
    allow_repeat: boolean;
    default_selection_policy: string;
    colour_theme: string;
    status: 'active' | 'archived';
    version: number;
    product_ids: string[];
    assigned_products_count: number;
}

interface ProductOption {
    id: string;
    name: string;
    sku: string;
}

interface Props {
    groups: ModifierGroupItem[];
    products: ProductOption[];
    metrics: {
        total_groups: number;
        required_groups: number;
        optional_groups: number;
        repeatable_groups: number;
    };
}

const THEME_GRADIENTS: Record<string, string> = {
    sage: 'from-[#E5F0D2] to-[#BAD68D] text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]',
    coral: 'from-[#FFE4D6] to-[#F2AC96] text-[#6B2D1B] dark:from-[#492D25] dark:to-[#694034] dark:text-[#FFE4D6]',
    amber: 'from-[#FEF3C7] to-[#F5D477] text-[#5C3D0E] dark:from-[#493B18] dark:to-[#675321] dark:text-[#FEF3C7]',
    blue: 'from-[#DBEAFE] to-[#93C5FD] text-[#1E3A8A] dark:from-[#1D3557] dark:to-[#294D78] dark:text-[#DBEAFE]',
    violet: 'from-[#EDE4FF] to-[#C9B4F5] text-[#3B1E78] dark:from-[#33264C] dark:to-[#51406F] dark:text-[#EDE4FF]',
};

export default function ModifierGroupsIndex({ groups, products, metrics }: Props) {
    const [search, setSearch] = useState('');
    const [filter, setFilter] = useState<'all' | 'required' | 'optional' | 'archived'>('all');
    const [viewMode, setViewMode] = useState<'cards' | 'table'>('cards');
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingGroup, setEditingGroup] = useState<ModifierGroupItem | null>(null);
    const [viewingGroup, setViewingGroup] = useState<ModifierGroupItem | null>(null);
    const [deletingGroup, setDeletingGroup] = useState<ModifierGroupItem | null>(null);

    const form = useForm<{
        name: string;
        code: string;
        display_name: string;
        description: string;
        selection_type: 'single' | 'multiple';
        minimum_selections: number;
        maximum_selections: number;
        allow_repeat: boolean;
        colour_theme: string;
        product_ids: string[];
        version: number;
    }>({
        name: '',
        code: '',
        display_name: '',
        description: '',
        selection_type: 'single',
        minimum_selections: 1,
        maximum_selections: 1,
        allow_repeat: false,
        colour_theme: 'sage',
        product_ids: [],
        version: 1,
    });

    const openCreate = () => {
        setEditingGroup(null);
        form.setData({
            name: '',
            code: '',
            display_name: '',
            description: '',
            selection_type: 'single',
            minimum_selections: 1,
            maximum_selections: 1,
            allow_repeat: false,
            colour_theme: 'sage',
            product_ids: [],
            version: 1,
        });
        setDialogOpen(true);
    };

    const openEdit = (g: ModifierGroupItem) => {
        setEditingGroup(g);
        form.setData({
            name: g.name,
            code: g.code,
            display_name: g.display_name ?? '',
            description: g.description ?? '',
            selection_type: g.selection_type,
            minimum_selections: g.minimum_selections,
            maximum_selections: g.maximum_selections,
            allow_repeat: g.allow_repeat,
            colour_theme: g.colour_theme,
            product_ids: g.product_ids,
            version: g.version,
        });
        setDialogOpen(true);
    };

    const filtered = groups.filter((g) => {
        if (filter === 'archived') {
            if (g.status !== 'archived') return false;
        } else {
            if (g.status === 'archived') return false;
            if (filter === 'required' && g.minimum_selections === 0) return false;
            if (filter === 'optional' && g.minimum_selections > 0) return false;
        }

        const q = search.trim().toLowerCase();
        if (!q) return true;
        return g.name.toLowerCase().includes(q) || g.code.toLowerCase().includes(q);
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingGroup) {
            form.patch(`/restaurant/modifier-groups/${editingGroup.id}`, {
                onSuccess: () => {
                    setDialogOpen(false);
                    setEditingGroup(null);
                },
            });
        } else {
            form.post('/restaurant/modifier-groups', {
                onSuccess: () => {
                    form.reset();
                    setDialogOpen(false);
                },
            });
        }
    };

    const toggleProduct = (pid: string) => {
        const exists = form.data.product_ids.includes(pid);
        form.setData(
            'product_ids',
            exists ? form.data.product_ids.filter((id) => id !== pid) : [...form.data.product_ids, pid]
        );
    };

    return (
        <>
            <Head title="Modifier Groups - Laravel" />

            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Modifier Groups</h1>
                        <p className="text-sm text-muted-foreground">
                            Configure required/optional selection rules, min/max limits, repeatability, and product assignments.
                        </p>
                    </div>
                    <Button onClick={openCreate} className="rounded-full px-5">
                        <Plus className="mr-2 h-4 w-4" />
                        Add Modifier Group
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <ColorfulMetricCard title="Total Groups" value={metrics.total_groups} icon={ListChecks} variant="sage" />
                    <ColorfulMetricCard title="Required Groups" value={metrics.required_groups} icon={ShieldAlert} variant="coral" />
                    <ColorfulMetricCard title="Optional Groups" value={metrics.optional_groups} icon={CheckCircle2} variant="blue" />
                    <ColorfulMetricCard title="Repeatable Groups" value={metrics.repeatable_groups} icon={Repeat} variant="violet" />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card px-4 py-3 shadow-sm">
                    <div className="flex flex-1 flex-wrap items-center gap-3">
                        <div className="relative min-w-[200px] max-w-xs flex-1">
                            <Search className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search modifier groups..."
                                className="h-9 rounded-full pl-10"
                            />
                        </div>

                        <div className="inline-flex items-center rounded-full border bg-muted/40 p-1">
                            {(['all', 'required', 'optional', 'archived'] as const).map((tab) => (
                                <button
                                    key={tab}
                                    type="button"
                                    onClick={() => setFilter(tab)}
                                    className={`rounded-full px-3 py-1 text-xs font-medium capitalize transition ${
                                        filter === tab
                                            ? 'bg-primary text-primary-foreground shadow-xs'
                                            : 'text-muted-foreground hover:text-foreground'
                                    }`}
                                >
                                    {tab}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="inline-flex items-center rounded-full border bg-muted/40 p-1">
                        {(['cards', 'table'] as const).map((mode) => (
                            <button
                                key={mode}
                                type="button"
                                onClick={() => setViewMode(mode)}
                                className={`rounded-full px-3 py-1 text-xs font-medium capitalize transition ${
                                    viewMode === mode
                                        ? 'bg-primary text-primary-foreground shadow-xs'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                {mode}
                            </button>
                        ))}
                    </div>
                </div>

                {filtered.length === 0 ? (
                    <div className="rounded-2xl border bg-card p-10 text-center">
                        <Layers className="mx-auto mb-3 h-10 w-10 text-muted-foreground" />
                        <h3 className="text-base font-semibold">No modifier groups found</h3>
                        <p className="mt-1 text-sm text-muted-foreground">Create your first modifier group to define selection rules.</p>
                        <Button onClick={openCreate} className="mt-4 rounded-full">
                            <Plus className="mr-2 h-4 w-4" />
                            Add Modifier Group
                        </Button>
                    </div>
                ) : viewMode === 'cards' ? (
                    <motion.div layout className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <AnimatePresence>
                            {filtered.map((group) => (
                                <motion.div
                                    key={group.id}
                                    layout
                                    initial={{ opacity: 0, y: 10 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    exit={{ opacity: 0, scale: 0.95 }}
                                    transition={{ duration: 0.25 }}
                                    className="overflow-hidden rounded-2xl border bg-card shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                                >
                                    <div className={`bg-gradient-to-br p-5 ${THEME_GRADIENTS[group.colour_theme] ?? THEME_GRADIENTS.sage}`}>
                                        <div className="flex items-center justify-between text-xs font-medium">
                                            <span className="rounded-full bg-white/50 px-2.5 py-0.5 font-mono dark:bg-black/20">{group.code}</span>
                                            <span className="rounded-full bg-white/50 px-2.5 py-0.5 dark:bg-black/20">
                                                {group.minimum_selections > 0 ? 'Required' : 'Optional'}
                                            </span>
                                        </div>
                                        <h3 className="mt-3 text-lg font-bold">{group.name}</h3>
                                        <p className="mt-0.5 text-xs opacity-85">
                                            {group.selection_type === 'single' ? 'Single selection' : 'Multiple selection'} · Min {group.minimum_selections} / Max {group.maximum_selections}
                                        </p>
                                    </div>

                                    <div className="space-y-3 p-4">
                                        <div className="space-y-1.5 text-xs">
                                            <div className="flex justify-between">
                                                <span className="text-muted-foreground">Repeatability</span>
                                                <span className="font-medium">{group.allow_repeat ? 'Repeatable' : 'Not repeatable'}</span>
                                            </div>
                                            <div className="flex justify-between">
                                                <span className="text-muted-foreground">Assigned products</span>
                                                <span className="font-medium">{group.assigned_products_count}</span>
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2 border-t pt-3">
                                            <Button size="sm" variant="outline" className="h-9 flex-1 rounded-xl text-xs" onClick={() => setViewingGroup(group)}>
                                                <Eye className="mr-1.5 h-3.5 w-3.5" />
                                                View
                                            </Button>
                                            {group.status === 'active' ? (
                                                <>
                                                    <Button
                                                        size="sm"
                                                        className="h-9 flex-1 rounded-xl bg-[#24432B] text-xs text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                                                        onClick={() => openEdit(group)}
                                                    >
                                                        <Pencil className="mr-1.5 h-3.5 w-3.5" />
                                                        Edit
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        className="h-9 flex-1 rounded-xl border-[#FCA5A5] text-xs text-[#B91C1C] hover:bg-[#FEE2E2] dark:border-[#7F3B36] dark:text-[#FCA5A5] dark:hover:bg-[#492D25]"
                                                        onClick={() => setDeletingGroup(group)}
                                                    >
                                                        <Trash2 className="mr-1.5 h-3.5 w-3.5" />
                                                        Delete
                                                    </Button>
                                                </>
                                            ) : (
                                                <Button
                                                    size="sm"
                                                    className="h-9 flex-1 rounded-xl bg-[#24432B] text-xs text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                                                    onClick={() => router.post(`/restaurant/modifier-groups/${group.id}/restore`)}
                                                >
                                                    <RotateCcw className="mr-1.5 h-3.5 w-3.5" />
                                                    Restore
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                </motion.div>
                            ))}
                        </AnimatePresence>
                    </motion.div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border bg-card p-4">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b text-muted-foreground">
                                    <th className="py-2 pr-4">Code</th>
                                    <th className="py-2 pr-4">Name</th>
                                    <th className="py-2 pr-4">Rule</th>
                                    <th className="py-2 pr-4">Min / Max</th>
                                    <th className="py-2 pr-4">Products</th>
                                    <th className="py-2 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {filtered.map((g) => (
                                    <tr key={g.id} className="border-b last:border-0">
                                        <td className="py-2.5 pr-4 font-mono text-xs">{g.code}</td>
                                        <td className="py-2.5 pr-4 font-medium">{g.name}</td>
                                        <td className="py-2.5 pr-4 capitalize">{g.selection_type}</td>
                                        <td className="py-2.5 pr-4">{g.minimum_selections} / {g.maximum_selections}</td>
                                        <td className="py-2.5 pr-4">{g.assigned_products_count}</td>
                                        <td className="py-2.5 text-right">
                                            <Button size="sm" variant="outline" className="mr-1 h-8 rounded-lg" onClick={() => setViewingGroup(g)}>
                                                <Eye className="h-3.5 w-3.5" />
                                            </Button>
                                            {g.status === 'active' && (
                                                <Button size="sm" className="h-8 rounded-lg bg-[#24432B] text-white" onClick={() => openEdit(g)}>
                                                    <Pencil className="h-3.5 w-3.5" />
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {/* Add / Edit Modal */}
            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>{editingGroup ? `Edit Modifier Group — ${editingGroup.name}` : 'Add Modifier Group'}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label className="text-sm font-medium">Group name *</label>
                                <Input required className="mt-1 rounded-full" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="e.g. Choose Heat Level" />
                            </div>
                            <div>
                                <label className="text-sm font-medium">Code (optional)</label>
                                <Input className="mt-1 rounded-full" value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} placeholder="MOD-001" disabled={!!editingGroup} />
                            </div>
                        </div>

                        <div className="grid grid-cols-3 gap-3">
                            <div>
                                <label className="text-sm font-medium">Selection type</label>
                                <select
                                    value={form.data.selection_type}
                                    onChange={(e) => {
                                        const val = e.target.value as 'single' | 'multiple';
                                        form.setData({
                                            ...form.data,
                                            selection_type: val,
                                            maximum_selections: val === 'single' ? 1 : Math.max(2, form.data.maximum_selections),
                                            allow_repeat: val === 'single' ? false : form.data.allow_repeat,
                                        });
                                    }}
                                    className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm"
                                >
                                    <option value="single">Single</option>
                                    <option value="multiple">Multiple</option>
                                </select>
                            </div>
                            <div>
                                <label className="text-sm font-medium">Minimum</label>
                                <Input
                                    type="number"
                                    min="0"
                                    className="mt-1 rounded-full"
                                    value={form.data.minimum_selections}
                                    onChange={(e) => form.setData('minimum_selections', Number(e.target.value))}
                                />
                            </div>
                            <div>
                                <label className="text-sm font-medium">Maximum</label>
                                <Input
                                    type="number"
                                    min="1"
                                    max={form.data.selection_type === 'single' ? 1 : undefined}
                                    className="mt-1 rounded-full"
                                    value={form.data.maximum_selections}
                                    onChange={(e) => form.setData('maximum_selections', Number(e.target.value))}
                                />
                            </div>
                        </div>

                        <label className="flex items-center gap-2 text-sm font-medium">
                            <input
                                type="checkbox"
                                disabled={form.data.selection_type === 'single'}
                                checked={form.data.allow_repeat}
                                onChange={(e) => form.setData('allow_repeat', e.target.checked)}
                                className="h-4 w-4 rounded"
                            />
                            Allow repeated quantities (Multiple selection only)
                        </label>

                        <div>
                            <label className="text-sm font-medium">Assign to Products</label>
                            <div className="mt-1.5 max-h-36 space-y-1.5 overflow-y-auto rounded-xl border p-3">
                                {products.map((p) => (
                                    <label key={p.id} className="flex items-center gap-2 text-xs">
                                        <input
                                            type="checkbox"
                                            checked={form.data.product_ids.includes(p.id)}
                                            onChange={() => toggleProduct(p.id)}
                                        />
                                        <span>{p.name} ({p.sku})</span>
                                    </label>
                                ))}
                            </div>
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" className="rounded-full" onClick={() => setDialogOpen(false)}>Cancel</Button>
                            <Button type="submit" className="rounded-full" disabled={form.processing}>
                                {editingGroup ? 'Save Changes' : 'Save Group'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* View Details Modal */}
            <Dialog open={!!viewingGroup} onOpenChange={(open) => !open && setViewingGroup(null)}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{viewingGroup?.name}</DialogTitle>
                    </DialogHeader>
                    {viewingGroup && (
                        <div className="space-y-3 text-sm">
                            <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Code</span><span className="font-mono">{viewingGroup.code}</span></div>
                            <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Requirement</span><span>{viewingGroup.minimum_selections > 0 ? 'Required' : 'Optional'}</span></div>
                            <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Selection Type</span><span className="capitalize">{viewingGroup.selection_type}</span></div>
                            <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Min / Max</span><span>{viewingGroup.minimum_selections} / {viewingGroup.maximum_selections}</span></div>
                            <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Repeatable</span><span>{viewingGroup.allow_repeat ? 'Yes' : 'No'}</span></div>
                            <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Assigned Products</span><span>{viewingGroup.assigned_products_count}</span></div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>

            {/* Delete / Archive Confirmation */}
            <Dialog open={!!deletingGroup} onOpenChange={(open) => !open && setDeletingGroup(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Delete Modifier Group</DialogTitle>
                    </DialogHeader>
                    {deletingGroup && (
                        <div className="space-y-4 text-sm">
                            <p>Are you sure you want to archive <strong>{deletingGroup.name}</strong> ({deletingGroup.code})?</p>
                            <div className="flex justify-end gap-2">
                                <Button variant="outline" className="rounded-full" onClick={() => setDeletingGroup(null)}>Cancel</Button>
                                <Button
                                    variant="destructive"
                                    className="rounded-full"
                                    onClick={() => router.post(`/restaurant/modifier-groups/${deletingGroup.id}/archive`, {}, { onFinish: () => setDeletingGroup(null) })}
                                >
                                    <Trash2 className="mr-1.5 h-4 w-4" />
                                    Delete Group
                                </Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
