import { Head, router, useForm } from '@inertiajs/react';
import { motion, AnimatePresence } from 'motion/react';
import {
    Archive,
    Coffee,
    CupSoda,
    Drumstick,
    Eye,
    EyeOff,
    Fish,
    Folder,
    Folders,
    IceCreamCone,
    Layers,
    Package,
    Pencil,
    Pizza,
    Plus,
    RotateCcw,
    Salad,
    Sandwich,
    Search,
    Soup,
    Trash2,
    Utensils,
    type LucideIcon,
} from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';

interface CategoryItem {
    id: string;
    parent_id: string | null;
    parent_name: string | null;
    code: string;
    name: string;
    slug: string;
    description: string | null;
    icon_key: string;
    colour_theme: string;
    sort_order: number;
    is_visible: boolean;
    effective_visible: boolean;
    status: 'active' | 'archived';
    version: number;
    children_count: number;
}

interface CategoriesIndexProps {
    categories: CategoryItem[];
    metrics: {
        root_categories: number;
        active_categories: number;
        subcategories: number;
        effectively_hidden: number;
    };
}

const ICON_MAP: Record<string, LucideIcon> = {
    Utensils,
    Sandwich,
    Drumstick,
    CupSoda,
    IceCreamCone,
    Coffee,
    Pizza,
    Salad,
    Soup,
    Fish,
    Package,
    Folder,
};

const THEME_STYLES: Record<string, { label: string; header: string; iconBox: string; swatch: string }> = {
    sage: {
        label: 'Sage',
        header: 'from-[#E5F0D2] to-[#BAD68D] text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]',
        iconBox: 'bg-[#A5C87B]/70 text-[#203D24] dark:bg-[#4E6E3E]/80 dark:text-[#DCECC1]',
        swatch: 'bg-[#BAD68D]',
    },
    coral: {
        label: 'Coral',
        header: 'from-[#FFE4D6] to-[#F2AC96] text-[#6B2D1B] dark:from-[#492D25] dark:to-[#694034] dark:text-[#FFE4D6]',
        iconBox: 'bg-[#F2AC96]/70 text-[#6B2D1B] dark:bg-[#7A4A3C]/80 dark:text-[#FFE4D6]',
        swatch: 'bg-[#F2AC96]',
    },
    amber: {
        label: 'Amber',
        header: 'from-[#FEF3C7] to-[#F5D477] text-[#5C3D0E] dark:from-[#493B18] dark:to-[#675321] dark:text-[#FEF3C7]',
        iconBox: 'bg-[#F5D477]/70 text-[#5C3D0E] dark:bg-[#7A6228]/80 dark:text-[#FEF3C7]',
        swatch: 'bg-[#F5D477]',
    },
    blue: {
        label: 'Blue',
        header: 'from-[#DBEAFE] to-[#93C5FD] text-[#1E3A8A] dark:from-[#1D3557] dark:to-[#294D78] dark:text-[#DBEAFE]',
        iconBox: 'bg-[#93C5FD]/70 text-[#1E3A8A] dark:bg-[#345F94]/80 dark:text-[#DBEAFE]',
        swatch: 'bg-[#93C5FD]',
    },
    violet: {
        label: 'Violet',
        header: 'from-[#EDE4FF] to-[#C9B4F5] text-[#3B1E78] dark:from-[#33264C] dark:to-[#51406F] dark:text-[#EDE4FF]',
        iconBox: 'bg-[#C9B4F5]/70 text-[#3B1E78] dark:bg-[#614D85]/80 dark:text-[#EDE4FF]',
        swatch: 'bg-[#C9B4F5]',
    },
    mint: {
        label: 'Mint',
        header: 'from-[#D1FAE5] to-[#86D7B5] text-[#144734] dark:from-[#143D32] dark:to-[#205C47] dark:text-[#D1FAE5]',
        iconBox: 'bg-[#86D7B5]/70 text-[#144734] dark:bg-[#297057]/80 dark:text-[#D1FAE5]',
        swatch: 'bg-[#86D7B5]',
    },
    rose: {
        label: 'Rose',
        header: 'from-[#FCE7F3] to-[#F3B5D5] text-[#6B1D45] dark:from-[#482638] dark:to-[#673A53] dark:text-[#FCE7F3]',
        iconBox: 'bg-[#F3B5D5]/70 text-[#6B1D45] dark:bg-[#7A4563]/80 dark:text-[#FCE7F3]',
        swatch: 'bg-[#F3B5D5]',
    },
};

export default function CategoriesIndex({ categories, metrics }: CategoriesIndexProps) {
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState<'all' | 'active' | 'hidden' | 'archived'>('all');
    const [viewMode, setViewMode] = useState<'cards' | 'table' | 'tree'>('cards');
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingCategory, setEditingCategory] = useState<CategoryItem | null>(null);
    const [viewingCategory, setViewingCategory] = useState<CategoryItem | null>(null);
    const [deletingCategory, setDeletingCategory] = useState<CategoryItem | null>(null);
    const [deleteBusy, setDeleteBusy] = useState(false);

    const form = useForm({
        name: '',
        code: '',
        parent_id: '',
        description: '',
        icon_key: 'Utensils',
        colour_theme: 'sage',
        is_visible: true,
        version: 1,
    });

    const openCreate = () => {
        setEditingCategory(null);
        form.setData({
            name: '',
            code: '',
            parent_id: '',
            description: '',
            icon_key: 'Utensils',
            colour_theme: 'sage',
            is_visible: true,
            version: 1,
        });
        setDialogOpen(true);
    };

    const openEdit = (cat: CategoryItem) => {
        setEditingCategory(cat);
        form.setData({
            name: cat.name,
            code: cat.code,
            parent_id: cat.parent_id ?? '',
            description: cat.description ?? '',
            icon_key: cat.icon_key,
            colour_theme: cat.colour_theme,
            is_visible: cat.is_visible,
            version: cat.version,
        });
        setDialogOpen(true);
    };

    const filtered = categories.filter((c) => {
        if (statusFilter === 'archived') {
            if (c.status !== 'archived') return false;
        } else {
            if (c.status === 'archived') return false;
            if (statusFilter === 'hidden' && c.effective_visible) return false;
        }

        const q = search.trim().toLowerCase();
        if (!q) return true;
        return (
            c.name.toLowerCase().includes(q) ||
            c.code.toLowerCase().includes(q) ||
            (c.parent_name ?? '').toLowerCase().includes(q)
        );
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingCategory) {
            form.patch(`/restaurant/categories/${editingCategory.id}`, {
                onSuccess: () => {
                    setDialogOpen(false);
                    setEditingCategory(null);
                },
            });
        } else {
            form.post('/restaurant/categories', {
                onSuccess: () => {
                    form.reset();
                    setDialogOpen(false);
                },
            });
        }
    };

    const confirmDelete = () => {
        if (!deletingCategory) return;
        setDeleteBusy(true);
        router.post(
            `/restaurant/categories/${deletingCategory.id}/archive`,
            {},
            {
                onFinish: () => {
                    setDeleteBusy(false);
                    setDeletingCategory(null);
                },
            }
        );
    };

    const PreviewIcon = ICON_MAP[form.data.icon_key] ?? Utensils;
    const previewTheme = THEME_STYLES[form.data.colour_theme] ?? THEME_STYLES.sage;
    const previewParentName = form.data.parent_id
        ? categories.find((c) => c.id === form.data.parent_id)?.name
        : null;

    return (
        <>
            <Head title="Menu Categories - Laravel" />

            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Menu Categories</h1>
                        <p className="text-sm text-muted-foreground">
                            Organise your restaurant menu into beautiful, structured categories.
                        </p>
                    </div>
                    <Button onClick={openCreate} className="rounded-full px-5">
                        <Plus className="mr-2 h-4 w-4" />
                        Add Category
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <ColorfulMetricCard title="Root Categories" value={metrics.root_categories} icon={Folders} variant="sage" />
                    <ColorfulMetricCard title="Active Categories" value={metrics.active_categories} icon={Utensils} variant="emerald" />
                    <ColorfulMetricCard title="Subcategories" value={metrics.subcategories} icon={Layers} variant="blue" />
                    <ColorfulMetricCard title="Effectively Hidden" value={metrics.effectively_hidden} icon={EyeOff} variant="coral" />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card px-4 py-3 shadow-sm">
                    <div className="flex flex-1 flex-wrap items-center gap-3">
                        <div className="relative min-w-[220px] max-w-xs flex-1">
                            <Search className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search categories..."
                                className="h-9 rounded-full pl-10"
                            />
                        </div>

                        <div className="inline-flex items-center rounded-full border bg-muted/40 p-1">
                            {(['all', 'active', 'hidden', 'archived'] as const).map((tab) => (
                                <button
                                    key={tab}
                                    type="button"
                                    onClick={() => setStatusFilter(tab)}
                                    className={`rounded-full px-3 py-1 text-xs font-medium capitalize transition ${
                                        statusFilter === tab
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
                        {(['cards', 'table', 'tree'] as const).map((mode) => (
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
                        <Folder className="mx-auto mb-3 h-10 w-10 text-muted-foreground" />
                        <h3 className="text-base font-semibold">No menu categories found</h3>
                        <p className="mt-1 text-sm text-muted-foreground">Create a category or adjust your active filters.</p>
                        <Button onClick={openCreate} className="mt-4 rounded-full">
                            <Plus className="mr-2 h-4 w-4" />
                            Add Category
                        </Button>
                    </div>
                ) : viewMode === 'cards' ? (
                    <motion.div layout className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <AnimatePresence>
                            {filtered.map((cat) => {
                                const Icon = ICON_MAP[cat.icon_key] ?? Utensils;
                                const theme = THEME_STYLES[cat.colour_theme] ?? THEME_STYLES.sage;

                                return (
                                    <motion.div
                                        key={cat.id}
                                        layout
                                        initial={{ opacity: 0, y: 10 }}
                                        animate={{ opacity: 1, y: 0 }}
                                        exit={{ opacity: 0, scale: 0.95 }}
                                        transition={{ duration: 0.25 }}
                                        className="overflow-hidden rounded-2xl border bg-card shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                                    >
                                        <div className={`relative overflow-hidden bg-gradient-to-br p-5 ${theme.header}`}>
                                            <div className="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full border border-white/30 bg-white/10" />
                                            <div className="relative flex items-center gap-4">
                                                <div className={`flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl ${theme.iconBox}`}>
                                                    <Icon className="h-7 w-7" />
                                                </div>
                                                <div>
                                                    <div className="font-mono text-xs opacity-80">{cat.code}</div>
                                                    <div className="text-base font-semibold">
                                                        {cat.status === 'archived'
                                                            ? 'Archived'
                                                            : cat.effective_visible
                                                              ? 'Visible'
                                                              : 'Hidden'}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div className="space-y-3 p-4">
                                            <div>
                                                <h3 className="text-base font-bold">{cat.name}</h3>
                                                {cat.description && (
                                                    <p className="mt-0.5 text-xs text-muted-foreground line-clamp-1">{cat.description}</p>
                                                )}
                                            </div>

                                            <div className="space-y-1.5 border-t pt-2.5 text-xs">
                                                <div className="flex items-center justify-between">
                                                    <span className="text-muted-foreground">Parent category</span>
                                                    <span className="font-medium">{cat.parent_name ?? 'Root'}</span>
                                                </div>
                                                <div className="flex items-center justify-between">
                                                    <span className="text-muted-foreground">Subcategories</span>
                                                    <span className="font-medium">{cat.children_count}</span>
                                                </div>
                                            </div>

                                            {cat.status === 'active' && (
                                                <div className="flex items-center justify-between border-t pt-2.5 text-xs">
                                                    <span className="font-medium">Category visibility</span>
                                                    <button
                                                        type="button"
                                                        role="switch"
                                                        aria-checked={cat.is_visible}
                                                        onClick={() => router.patch(`/restaurant/categories/${cat.id}/visibility`)}
                                                        className={`relative inline-flex h-6 w-11 items-center rounded-full transition-colors ${
                                                            cat.is_visible ? 'bg-[#6B9B54]' : 'bg-muted'
                                                        }`}
                                                    >
                                                        <span
                                                            className={`inline-block h-4 w-4 transform rounded-full bg-white transition-transform ${
                                                                cat.is_visible ? 'translate-x-6' : 'translate-x-1'
                                                            }`}
                                                        />
                                                    </button>
                                                </div>
                                            )}

                                            <div className="flex flex-wrap items-center gap-2 border-t pt-3">
                                                <motion.button
                                                    whileHover={{ y: -1 }}
                                                    whileTap={{ scale: 0.97 }}
                                                    type="button"
                                                    onClick={() => setViewingCategory(cat)}
                                                    className="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl border bg-background px-3 text-xs font-medium hover:bg-muted"
                                                >
                                                    <Eye className="h-3.5 w-3.5" />
                                                    View
                                                </motion.button>

                                                {cat.status === 'active' ? (
                                                    <>
                                                        <motion.button
                                                            whileHover={{ y: -1 }}
                                                            whileTap={{ scale: 0.97 }}
                                                            type="button"
                                                            onClick={() => openEdit(cat)}
                                                            className="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#24432B] px-3 text-xs font-medium text-white transition hover:opacity-90 dark:bg-[#CADFA4] dark:text-[#203324]"
                                                        >
                                                            <Pencil className="h-3.5 w-3.5" />
                                                            Edit
                                                        </motion.button>
                                                        <motion.button
                                                            whileHover={{ y: -1 }}
                                                            whileTap={{ scale: 0.97 }}
                                                            type="button"
                                                            onClick={() => setDeletingCategory(cat)}
                                                            className="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#FCA5A5] px-3 text-xs font-medium text-[#B91C1C] transition hover:bg-[#FEE2E2] dark:border-[#7F3B36] dark:text-[#FCA5A5] dark:hover:bg-[#492D25]"
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5" />
                                                            Delete
                                                        </motion.button>
                                                    </>
                                                ) : (
                                                    <motion.button
                                                        whileHover={{ y: -1 }}
                                                        whileTap={{ scale: 0.97 }}
                                                        type="button"
                                                        onClick={() => router.post(`/restaurant/categories/${cat.id}/restore`)}
                                                        className="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#24432B] px-3 text-xs font-medium text-white transition hover:opacity-90 dark:bg-[#CADFA4] dark:text-[#203324]"
                                                    >
                                                        <RotateCcw className="h-3.5 w-3.5" />
                                                        Restore
                                                    </motion.button>
                                                )}
                                            </div>
                                        </div>
                                    </motion.div>
                                );
                            })}
                        </AnimatePresence>
                    </motion.div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border bg-card p-4">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b text-muted-foreground">
                                    <th className="py-2 pr-4">Code</th>
                                    <th className="py-2 pr-4">Name</th>
                                    <th className="py-2 pr-4">Parent</th>
                                    <th className="py-2 pr-4">Order</th>
                                    <th className="py-2 pr-4">Visibility</th>
                                    <th className="py-2 pr-4">Status</th>
                                    <th className="py-2 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {filtered.map((cat) => (
                                    <tr key={cat.id} className="border-b last:border-0">
                                        <td className="py-2.5 pr-4 font-mono text-xs">{cat.code}</td>
                                        <td className="py-2.5 pr-4 font-medium">{cat.name}</td>
                                        <td className="py-2.5 pr-4">{cat.parent_name ?? 'Root'}</td>
                                        <td className="py-2.5 pr-4">{cat.sort_order}</td>
                                        <td className="py-2.5 pr-4">{cat.effective_visible ? 'Visible' : 'Hidden'}</td>
                                        <td className="py-2.5 pr-4 capitalize">{cat.status}</td>
                                        <td className="py-2.5 text-right">
                                            <div className="inline-flex items-center gap-1.5">
                                                <Button size="sm" variant="outline" className="h-8 rounded-lg" onClick={() => setViewingCategory(cat)}>
                                                    <Eye className="h-3.5 w-3.5" />
                                                </Button>
                                                {cat.status === 'active' ? (
                                                    <>
                                                        <Button size="sm" className="h-8 rounded-lg bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => openEdit(cat)}>
                                                            <Pencil className="h-3.5 w-3.5" />
                                                        </Button>
                                                        <Button size="sm" variant="outline" className="h-8 rounded-lg border-[#FCA5A5] text-[#B91C1C]" onClick={() => setDeletingCategory(cat)}>
                                                            <Trash2 className="h-3.5 w-3.5" />
                                                        </Button>
                                                    </>
                                                ) : (
                                                    <Button size="sm" className="h-8 rounded-lg bg-[#24432B] text-white" onClick={() => router.post(`/restaurant/categories/${cat.id}/restore`)}>
                                                        <RotateCcw className="h-3.5 w-3.5" />
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {/* Add / Edit Category Modal */}
            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>{editingCategory ? 'Edit Category' : 'Add Category'}</DialogTitle>
                        <p className="text-sm text-muted-foreground">
                            {editingCategory ? 'Update category details, hierarchy, icon, and colour theme.' : 'Create a category for your restaurant menu.'}
                        </p>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <label className="text-sm font-medium">Category name *</label>
                            <Input
                                required
                                className="mt-1 rounded-full"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                placeholder="e.g. Grilled Kebabs"
                            />
                        </div>
                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label className="text-sm font-medium">Parent category</label>
                                <select
                                    value={form.data.parent_id}
                                    onChange={(e) => form.setData('parent_id', e.target.value)}
                                    className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm"
                                >
                                    <option value="">Root Category</option>
                                    {categories
                                        .filter((c) => c.status === 'active' && c.id !== editingCategory?.id)
                                        .map((c) => (
                                            <option key={c.id} value={c.id}>{c.name} ({c.code})</option>
                                        ))}
                                </select>
                            </div>
                            <div>
                                <label className="text-sm font-medium">Code (optional)</label>
                                <Input
                                    className="mt-1 rounded-full"
                                    value={form.data.code}
                                    onChange={(e) => form.setData('code', e.target.value)}
                                    placeholder="CAT-001"
                                    disabled={!!editingCategory}
                                />
                            </div>
                        </div>
                        <div>
                            <label className="text-sm font-medium">Description</label>
                            <textarea
                                rows={2}
                                className="mt-1 w-full rounded-2xl border bg-background px-3.5 py-2 text-sm"
                                value={form.data.description}
                                onChange={(e) => form.setData('description', e.target.value)}
                                placeholder="Flame-grilled restaurant favourites"
                            />
                        </div>

                        <div>
                            <label className="text-sm font-medium">Category icon</label>
                            <div className="mt-1.5 flex flex-wrap gap-2">
                                {Object.entries(ICON_MAP).map(([key, IconComp]) => (
                                    <button
                                        key={key}
                                        type="button"
                                        onClick={() => form.setData('icon_key', key)}
                                        className={`flex h-9 w-9 items-center justify-center rounded-xl border transition ${
                                            form.data.icon_key === key
                                                ? 'border-primary bg-primary/10 text-primary ring-2 ring-primary/30'
                                                : 'hover:bg-muted'
                                        }`}
                                        title={key}
                                    >
                                        <IconComp className="h-4 w-4" />
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div>
                            <label className="text-sm font-medium">Category colour theme</label>
                            <div className="mt-1.5 flex flex-wrap items-center gap-2.5">
                                {Object.entries(THEME_STYLES).map(([key, style]) => (
                                    <button
                                        key={key}
                                        type="button"
                                        onClick={() => form.setData('colour_theme', key)}
                                        className={`h-8 w-8 rounded-full border-2 transition ${style.swatch} ${
                                            form.data.colour_theme === key ? 'scale-110 border-foreground' : 'border-transparent'
                                        }`}
                                        title={style.label}
                                    />
                                ))}
                            </div>
                            <p className="mt-1 text-xs text-muted-foreground">Selected theme: {previewTheme.label}</p>
                        </div>

                        <label className="flex items-center gap-2 text-sm font-medium">
                            <input
                                type="checkbox"
                                checked={form.data.is_visible}
                                onChange={(e) => form.setData('is_visible', e.target.checked)}
                                className="h-4 w-4 rounded"
                            />
                            Category visible
                        </label>

                        <div className="pt-1">
                            <div className="mb-1.5 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                Live category preview
                            </div>
                            <div className="overflow-hidden rounded-2xl border bg-card shadow-sm">
                                <div className={`bg-gradient-to-br p-4 ${previewTheme.header}`}>
                                    <div className="flex items-center gap-3">
                                        <div className={`flex h-11 w-11 items-center justify-center rounded-xl ${previewTheme.iconBox}`}>
                                            <PreviewIcon className="h-5 w-5" />
                                        </div>
                                        <div>
                                            <div className="font-bold">{form.data.name || 'Category Name'}</div>
                                            <div className="text-xs opacity-80">
                                                {previewParentName ? `Under ${previewParentName}` : 'Root category'}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div className="flex items-center justify-between px-4 py-2.5 text-xs text-muted-foreground">
                                    <span>{form.data.description || 'Category description preview'}</span>
                                    <span>{form.data.is_visible ? 'Visible preference' : 'Hidden'}</span>
                                </div>
                            </div>
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" className="rounded-full" onClick={() => setDialogOpen(false)}>
                                Cancel
                            </Button>
                            <Button type="submit" className="rounded-full" disabled={form.processing}>
                                {editingCategory ? 'Save Changes' : 'Save Category'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* View Category Details Modal */}
            <Dialog open={!!viewingCategory} onOpenChange={(open) => !open && setViewingCategory(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>{viewingCategory?.name}</DialogTitle>
                    </DialogHeader>
                    {viewingCategory && (
                        <div className="space-y-3 text-sm">
                            <div className="flex justify-between border-b pb-2">
                                <span className="text-muted-foreground">Code</span>
                                <span className="font-mono">{viewingCategory.code}</span>
                            </div>
                            <div className="flex justify-between border-b pb-2">
                                <span className="text-muted-foreground">Parent</span>
                                <span>{viewingCategory.parent_name ?? 'Root'}</span>
                            </div>
                            <div className="flex justify-between border-b pb-2">
                                <span className="text-muted-foreground">Subcategories</span>
                                <span>{viewingCategory.children_count}</span>
                            </div>
                            <div className="flex justify-between border-b pb-2">
                                <span className="text-muted-foreground">Effective Visibility</span>
                                <span>{viewingCategory.effective_visible ? 'Visible' : 'Hidden'}</span>
                            </div>
                            <div className="flex justify-between border-b pb-2">
                                <span className="text-muted-foreground">Status</span>
                                <span className="capitalize">{viewingCategory.status}</span>
                            </div>
                            <div>
                                <span className="text-muted-foreground">Description</span>
                                <p className="mt-1">{viewingCategory.description || 'No description provided.'}</p>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>

            {/* Delete / Archive Confirmation Modal */}
            <Dialog open={!!deletingCategory} onOpenChange={(open) => !open && setDeletingCategory(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Delete Category</DialogTitle>
                    </DialogHeader>
                    {deletingCategory && (
                        <div className="space-y-4 text-sm">
                            <p>
                                Are you sure you want to archive <strong>{deletingCategory.name}</strong> ({deletingCategory.code})?
                                Archived categories can be restored later from the Archived tab.
                            </p>
                            {deletingCategory.children_count > 0 && (
                                <div className="rounded-xl border border-amber-300 bg-amber-50 p-3 text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                                    This category has <strong>{deletingCategory.children_count}</strong> active subcategories. You must move or archive its subcategories first.
                                </div>
                            )}
                            <div className="flex justify-end gap-2">
                                <Button variant="outline" className="rounded-full" onClick={() => setDeletingCategory(null)}>
                                    Cancel
                                </Button>
                                <Button
                                    variant="destructive"
                                    className="rounded-full"
                                    disabled={deleteBusy || deletingCategory.children_count > 0}
                                    onClick={confirmDelete}
                                >
                                    <Trash2 className="mr-1.5 h-4 w-4" />
                                    Delete Category
                                </Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
