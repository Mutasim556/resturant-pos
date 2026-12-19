import { Head, router, useForm } from '@inertiajs/react';
import { motion, AnimatePresence } from 'motion/react';
import {
    CheckCircle2,
    Eye,
    Folders,
    Package,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Trash2,
    Utensils,
} from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { ProductFormWorkspace, type ModifierGroupOption, type ProductRecord } from '../../components/ProductFormWorkspace';
import { ProductDetailsDialog } from '../../components/ProductDetailsDialog';

interface ProductItem {
    id: string;
    category_id: string;
    category_name: string;
    category_colour: string;
    category_icon: string;
    name: string;
    slug: string;
    sku: string;
    barcode: string | null;
    short_description: string | null;
    description: string | null;
    product_type: 'food' | 'beverage' | 'other';
    image_url: string | null;
    modifier_groups?: ModifierGroupOption[];
    dietary_claims: Array<{ claim_type: string; verification_status: string }>;
    status: 'draft' | 'active' | 'inactive' | 'archived';
    version: number;
}

interface CategoryOption {
    id: string;
    name: string;
    code: string;
    colour_theme: string;
    icon_key: string;
}

interface ProductsIndexProps {
    products: ProductItem[];
    categories: CategoryOption[];
    modifierGroups: ModifierGroupOption[];
    metrics: {
        total_products: number;
        active_products: number;
        categories_count: number;
        archived_products: number;
    };
}

const THEME_GRADIENTS: Record<string, string> = {
    sage: 'from-[#E5F0D2] to-[#BAD68D] text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]',
    coral: 'from-[#FFE4D6] to-[#F2AC96] text-[#6B2D1B] dark:from-[#492D25] dark:to-[#694034] dark:text-[#FFE4D6]',
    amber: 'from-[#FEF3C7] to-[#F5D477] text-[#5C3D0E] dark:from-[#493B18] dark:to-[#675321] dark:text-[#FEF3C7]',
    blue: 'from-[#DBEAFE] to-[#93C5FD] text-[#1E3A8A] dark:from-[#1D3557] dark:to-[#294D78] dark:text-[#DBEAFE]',
    violet: 'from-[#EDE4FF] to-[#C9B4F5] text-[#3B1E78] dark:from-[#33264C] dark:to-[#51406F] dark:text-[#EDE4FF]',
    mint: 'from-[#D1FAE5] to-[#86D7B5] text-[#144734] dark:from-[#143D32] dark:to-[#205C47] dark:text-[#D1FAE5]',
    rose: 'from-[#FCE7F3] to-[#F3B5D5] text-[#6B1D45] dark:from-[#482638] dark:to-[#673A53] dark:text-[#FCE7F3]',
};

export default function ProductsIndex({ products, categories, modifierGroups, metrics }: ProductsIndexProps) {
    const [search, setSearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState('');
    const [statusFilter, setStatusFilter] = useState<'all' | 'active' | 'draft' | 'archived'>('all');
    const [viewMode, setViewMode] = useState<'cards' | 'table'>('cards');
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingProduct, setEditingProduct] = useState<ProductItem | null>(null);
    const [viewingProduct, setViewingProduct] = useState<ProductItem | null>(null);
    const [deletingProduct, setDeletingProduct] = useState<ProductItem | null>(null);

    const form = useForm<{
        name: string;
        category_id: string;
        sku: string;
        barcode: string;
        short_description: string;
        description: string;
        product_type: 'food' | 'beverage' | 'other';
        status: 'draft' | 'active' | 'inactive';
        version: number;
        image: File | null;
    }>({
        name: '',
        category_id: categories[0]?.id ?? '',
        sku: '',
        barcode: '',
        short_description: '',
        description: '',
        product_type: 'food',
        status: 'active',
        version: 1,
        image: null,
    });

    const openCreate = () => {
        setEditingProduct(null);
        form.setData({
            name: '',
            category_id: categories[0]?.id ?? '',
            sku: '',
            barcode: '',
            short_description: '',
            description: '',
            product_type: 'food',
            status: 'active',
            version: 1,
            image: null,
        });
        setDialogOpen(true);
    };

    const openEdit = (p: ProductItem) => {
        setEditingProduct(p);
        form.setData({
            name: p.name,
            category_id: p.category_id,
            sku: p.sku,
            barcode: p.barcode ?? '',
            short_description: p.short_description ?? '',
            description: p.description ?? '',
            product_type: p.product_type,
            status: p.status === 'archived' ? 'inactive' : p.status,
            version: p.version,
            image: null,
        });
        setDialogOpen(true);
    };

    const filtered = products.filter((p) => {
        if (statusFilter === 'archived') {
            if (p.status !== 'archived') return false;
        } else {
            if (p.status === 'archived') return false;
            if (statusFilter !== 'all' && p.status !== statusFilter) return false;
        }
        if (categoryFilter && p.category_id !== categoryFilter) return false;

        const q = search.trim().toLowerCase();
        if (!q) return true;
        return (
            p.name.toLowerCase().includes(q) ||
            p.sku.toLowerCase().includes(q) ||
            (p.barcode ?? '').toLowerCase().includes(q) ||
            p.category_name.toLowerCase().includes(q)
        );
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingProduct) {
            form.transform((data) => ({ ...data, _method: 'PATCH' }));
            form.post(`/restaurant/products/${editingProduct.id}`, {
                forceFormData: true,
                onSuccess: () => {
                    setDialogOpen(false);
                    setEditingProduct(null);
                },
            });
        } else {
            form.post('/restaurant/products', {
                forceFormData: true,
                onSuccess: () => {
                    form.reset();
                    setDialogOpen(false);
                },
            });
        }
    };

    return (
        <>
            <Head title="Products - Laravel" />

            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Products</h1>
                        <p className="text-sm text-muted-foreground">Manage your restaurant food and drink catalogue.</p>
                    </div>
                    <Button onClick={openCreate} className="rounded-full px-5">
                        <Plus className="mr-2 h-4 w-4" />
                        Add Product
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <ColorfulMetricCard title="Total Products" value={metrics.total_products} icon={Package} variant="sage" />
                    <ColorfulMetricCard title="Active Products" value={metrics.active_products} icon={CheckCircle2} variant="emerald" />
                    <ColorfulMetricCard title="Categories" value={metrics.categories_count} icon={Folders} variant="blue" />
                    <ColorfulMetricCard title="Archived Products" value={metrics.archived_products} icon={Trash2} variant="coral" />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card px-4 py-3 shadow-sm">
                    <div className="flex flex-1 flex-wrap items-center gap-3">
                        <div className="relative min-w-[200px] max-w-xs flex-1">
                            <Search className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search product name, SKU, or barcode..."
                                className="h-9 rounded-full pl-10"
                            />
                        </div>

                        <select
                            value={categoryFilter}
                            onChange={(e) => setCategoryFilter(e.target.value)}
                            className="h-9 rounded-full border bg-background px-3.5 text-xs font-medium"
                        >
                            <option value="">All categories</option>
                            {categories.map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </select>

                        <div className="inline-flex items-center rounded-full border bg-muted/40 p-1">
                            {(['all', 'active', 'draft', 'archived'] as const).map((tab) => (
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
                        <Package className="mx-auto mb-3 h-10 w-10 text-muted-foreground" />
                        <h3 className="text-base font-semibold">No products found</h3>
                        <p className="mt-1 text-sm text-muted-foreground">Add your first food or drink product to the catalogue.</p>
                        <Button onClick={openCreate} className="mt-4 rounded-full">
                            <Plus className="mr-2 h-4 w-4" />
                            Add Product
                        </Button>
                    </div>
                ) : viewMode === 'cards' ? (
                    <motion.div layout className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <AnimatePresence>
                            {filtered.map((product) => (
                                <motion.div
                                    key={product.id}
                                    layout
                                    initial={{ opacity: 0, y: 10 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    exit={{ opacity: 0, scale: 0.95 }}
                                    transition={{ duration: 0.25 }}
                                    className="overflow-hidden rounded-2xl border bg-card shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                                >
                                    {product.image_url ? (
                                        <div className="h-44 w-full overflow-hidden bg-muted">
                                            <img
                                                src={product.image_url}
                                                alt={product.name}
                                                className="h-full w-full object-cover transition duration-300 hover:scale-105"
                                            />
                                        </div>
                                    ) : (
                                        <div
                                            className={`flex h-40 flex-col items-center justify-center bg-gradient-to-br p-4 ${
                                                THEME_GRADIENTS[product.category_colour] ?? THEME_GRADIENTS.sage
                                            }`}
                                        >
                                            <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/40 dark:bg-black/20">
                                                <Utensils className="h-7 w-7" />
                                            </div>
                                            <span className="mt-2 text-xs font-medium opacity-85">{product.category_name}</span>
                                        </div>
                                    )}

                                    <div className="space-y-3 p-4">
                                        <div className="flex items-center justify-between text-xs">
                                            <span className="rounded-full bg-[#E5F0D2] px-2.5 py-0.5 font-medium text-[#203D24] dark:bg-[#263D24] dark:text-[#DCECC1]">
                                                {product.category_name}
                                            </span>
                                            <span className="inline-flex items-center gap-1 font-medium capitalize text-emerald-700 dark:text-emerald-300">
                                                <CheckCircle2 className="h-3.5 w-3.5" />
                                                {product.status}
                                            </span>
                                        </div>

                                        <div>
                                            <h3 className="text-lg font-bold">{product.name}</h3>
                                            <div className="mt-0.5 font-mono text-xs text-muted-foreground">
                                                SKU: {product.sku} · {product.pricing_mode === 'variable' ? 'Variable product' : 'Simple product'}
                                            </div>
                                        </div>

                                        <div className="text-xl font-bold tracking-tight">
                                            {product.pricing_mode === 'variable' && product.variants?.length > 0
                                                ? `£${(Math.min(...product.variants.map((v) => v.price_pence)) / 100).toFixed(2)} – £${(Math.max(...product.variants.map((v) => v.price_pence)) / 100).toFixed(2)}`
                                                : product.base_price_pence !== null
                                                  ? `£${(product.base_price_pence / 100).toFixed(2)}`
                                                  : 'Pricing not configured'}
                                        </div>

                                        {product.pricing_mode === 'variable' && product.variants?.length > 0 && (
                                            <div className="space-y-1.5">
                                                <div className="flex items-center justify-between text-xs">
                                                    <span className="font-semibold">Available portions</span>
                                                    <span className="text-muted-foreground">{product.variants.length} variants</span>
                                                </div>
                                                <div className="grid grid-cols-3 gap-1.5">
                                                    {product.variants.slice(0, 3).map((v, idx) => {
                                                        const pillTones = [
                                                            'bg-[#E5F0D2] text-[#203D24] dark:bg-[#263D24] dark:text-[#DCECC1]',
                                                            'bg-[#DBEAFE] text-[#1E3A8A] dark:bg-[#1D3557] dark:text-[#DBEAFE]',
                                                            'bg-[#EDE4FF] text-[#3B1E78] dark:bg-[#33264C] dark:text-[#EDE4FF]',
                                                        ];
                                                        return (
                                                            <div key={v.id} className={`rounded-xl px-2 py-1.5 text-center ${pillTones[idx % pillTones.length]}`}>
                                                                <div className="truncate text-[10px] font-medium opacity-85">{v.name}</div>
                                                                <div className="text-xs font-bold">£{(v.price_pence / 100).toFixed(2)}</div>
                                                            </div>
                                                        );
                                                    })}
                                                </div>
                                            </div>
                                        )}

                                        {(product.modifier_groups ?? []).length > 0 && (
                                            <div className="space-y-1.5 border-t pt-2.5 text-xs">
                                                <div className="flex items-center justify-between font-medium">
                                                    <span>Modifier groups</span>
                                                    <span className="text-muted-foreground">{product.modifier_groups!.length} assigned</span>
                                                </div>
                                                <div className="space-y-1">
                                                    {product.modifier_groups!.slice(0, 3).map((mg) => (
                                                        <div key={mg.id} className="flex items-center justify-between rounded-lg bg-muted/40 px-2.5 py-1">
                                                            <span className="truncate font-medium">{mg.name}</span>
                                                            <span
                                                                className={`ml-2 shrink-0 rounded-full px-2 py-0.5 text-[10px] font-medium ${
                                                                    mg.is_required
                                                                        ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'
                                                                        : 'bg-background text-muted-foreground'
                                                                }`}
                                                            >
                                                                {mg.is_required ? 'Required' : 'Optional'}
                                                            </span>
                                                        </div>
                                                    ))}
                                                </div>
                                                <div className="text-[11px] text-muted-foreground">
                                                    Modifier options awaiting configuration
                                                </div>
                                            </div>
                                        )}

                                        {product.status !== 'archived' && (
                                            <div className="flex items-center justify-between border-t pt-2.5 text-xs">
                                                <span className="font-medium">Active status</span>
                                                <button
                                                    type="button"
                                                    role="switch"
                                                    aria-checked={product.status === 'active'}
                                                    onClick={() => router.patch(`/restaurant/products/${product.id}/status`)}
                                                    className={`relative inline-flex h-6 w-11 items-center rounded-full transition-colors ${
                                                        product.status === 'active' ? 'bg-[#6B9B54]' : 'bg-muted'
                                                    }`}
                                                >
                                                    <span
                                                        className={`inline-block h-4 w-4 transform rounded-full bg-white transition-transform ${
                                                            product.status === 'active' ? 'translate-x-6' : 'translate-x-1'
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
                                                onClick={() => setViewingProduct(product)}
                                                className="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl border bg-background px-3 text-xs font-medium hover:bg-muted"
                                            >
                                                <Eye className="h-3.5 w-3.5" />
                                                View
                                            </motion.button>

                                            {product.status !== 'archived' ? (
                                                <>
                                                    <motion.button
                                                        whileHover={{ y: -1 }}
                                                        whileTap={{ scale: 0.97 }}
                                                        type="button"
                                                        onClick={() => openEdit(product)}
                                                        className="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#24432B] px-3 text-xs font-medium text-white transition hover:opacity-90 dark:bg-[#CADFA4] dark:text-[#203324]"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                        Edit
                                                    </motion.button>
                                                    <motion.button
                                                        whileHover={{ y: -1 }}
                                                        whileTap={{ scale: 0.97 }}
                                                        type="button"
                                                        onClick={() => setDeletingProduct(product)}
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
                                                    onClick={() => router.post(`/restaurant/products/${product.id}/restore`)}
                                                    className="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#24432B] px-3 text-xs font-medium text-white transition hover:opacity-90 dark:bg-[#CADFA4] dark:text-[#203324]"
                                                >
                                                    <RotateCcw className="h-3.5 w-3.5" />
                                                    Restore
                                                </motion.button>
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
                                    <th className="py-2 pr-4">SKU</th>
                                    <th className="py-2 pr-4">Name</th>
                                    <th className="py-2 pr-4">Category</th>
                                    <th className="py-2 pr-4">Barcode</th>
                                    <th className="py-2 pr-4">Status</th>
                                    <th className="py-2 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {filtered.map((product) => (
                                    <tr key={product.id} className="border-b last:border-0">
                                        <td className="py-2.5 pr-4 font-mono text-xs">{product.sku}</td>
                                        <td className="py-2.5 pr-4 font-medium">{product.name}</td>
                                        <td className="py-2.5 pr-4">{product.category_name}</td>
                                        <td className="py-2.5 pr-4 font-mono text-xs">{product.barcode ?? '—'}</td>
                                        <td className="py-2.5 pr-4 capitalize">{product.status}</td>
                                        <td className="py-2.5 text-right">
                                            <div className="inline-flex items-center gap-1.5">
                                                <Button size="sm" variant="outline" className="h-8 rounded-lg" onClick={() => setViewingProduct(product)}>
                                                    <Eye className="h-3.5 w-3.5" />
                                                </Button>
                                                {product.status !== 'archived' ? (
                                                    <>
                                                        <Button size="sm" className="h-8 rounded-lg bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => openEdit(product)}>
                                                            <Pencil className="h-3.5 w-3.5" />
                                                        </Button>
                                                        <Button size="sm" variant="outline" className="h-8 rounded-lg border-[#FCA5A5] text-[#B91C1C]" onClick={() => setDeletingProduct(product)}>
                                                            <Trash2 className="h-3.5 w-3.5" />
                                                        </Button>
                                                    </>
                                                ) : (
                                                    <Button size="sm" className="h-8 rounded-lg bg-[#24432B] text-white" onClick={() => router.post(`/restaurant/products/${product.id}/restore`)}>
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

            {/* Unified 6-Step Add / Edit Product Workspace */}
            <ProductFormWorkspace
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                categories={categories}
                modifierGroups={modifierGroups}
                editingProduct={editingProduct as unknown as ProductRecord | null}
            />

            {/* Complete Product Details Workspace */}
            <ProductDetailsDialog
                product={viewingProduct as unknown as ProductRecord | null}
                open={!!viewingProduct}
                onOpenChange={(open) => !open && setViewingProduct(null)}
                onEdit={(p) => openEdit(p as unknown as ProductItem)}
                onDelete={(p) => setDeletingProduct(p as unknown as ProductItem)}
            />

            {/* Delete / Archive Confirmation Modal */}
            <Dialog open={!!deletingProduct} onOpenChange={(open) => !open && setDeletingProduct(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Delete Product</DialogTitle>
                    </DialogHeader>
                    {deletingProduct && (
                        <div className="space-y-4 text-sm">
                            <p>
                                Are you sure you want to archive <strong>{deletingProduct.name}</strong> ({deletingProduct.sku})?
                                Archived products can be restored later from the Archived tab.
                            </p>
                            <div className="flex justify-end gap-2">
                                <Button variant="outline" className="rounded-full" onClick={() => setDeletingProduct(null)}>
                                    Cancel
                                </Button>
                                <Button
                                    variant="destructive"
                                    className="rounded-full"
                                    onClick={() =>
                                        router.post(`/restaurant/products/${deletingProduct.id}/archive`, {}, {
                                            onFinish: () => setDeletingProduct(null),
                                        })
                                    }
                                >
                                    <Trash2 className="mr-1.5 h-4 w-4" />
                                    Delete Product
                                </Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
