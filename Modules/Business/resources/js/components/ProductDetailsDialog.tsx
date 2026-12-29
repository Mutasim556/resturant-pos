import { motion, AnimatePresence } from 'motion/react';
import { resolveProductPricePresentation } from '@/lib/pricing/pricePresentation';
import {
    CheckCircle2,
    Layers,
    Package,
    Pencil,
    ShieldCheck,
    Tag,
    Trash2,
    Utensils,
} from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { ProductRecord } from './ProductFormWorkspace';

interface Props {
    product: ProductRecord | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onEdit: (product: ProductRecord) => void;
    onDelete: (product: ProductRecord) => void;
}

const TABS = [
    { id: 'overview', label: 'Overview' },
    { id: 'variants', label: 'Variants & Pricing' },
    { id: 'modifiers', label: 'Modifier Groups' },
    { id: 'gallery', label: 'Image Gallery' },
    { id: 'dietary', label: 'Dietary Information' },
    { id: 'sync', label: 'Publication & Sync' },
    { id: 'activity', label: 'Activity History' },
] as const;

type TabId = (typeof TABS)[number]['id'];

function formatPounds(pence: number): string {
    return `£${(pence / 100).toFixed(2)}`;
}

export function ProductDetailsDialog({ product, open, onOpenChange, onEdit, onDelete }: Props) {
    const [activeTab, setActiveTab] = useState<TabId>('overview');

    if (!product) return null;

    const variants = product.variants ?? [];
    const availableCount = variants.filter((v) => v.is_available).length;
    const prices = variants.map((v) => v.price_pence);
    const minPrice = prices.length > 0 ? Math.min(...prices) : (product.base_price_pence ?? 0);
    const maxPrice = prices.length > 0 ? Math.max(...prices) : (product.base_price_pence ?? 0);

    const priceLabel =
        product.pricing_mode === 'variable' && variants.length > 0
            ? `${formatPounds(minPrice)} – ${formatPounds(maxPrice)}`
            : product.base_price_pence !== null
              ? formatPounds(product.base_price_pence)
              : 'Pricing not configured';

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1200px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1200px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>Product Details — {product.name}</DialogTitle>
                </DialogHeader>

                <div className="flex-1 space-y-6 overflow-y-auto p-6">
                    {/* Hero Section */}
                    <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] p-6 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                        <div className="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full border border-white/30 bg-white/10" />
                        <div className="relative flex flex-wrap items-center justify-between gap-4">
                            <div className="flex items-center gap-4">
                                {product.image_url ? (
                                    <img src={product.image_url} alt={product.name} className="h-20 w-20 rounded-2xl object-cover shadow-sm" />
                                ) : (
                                    <div className="flex h-20 w-20 items-center justify-center rounded-2xl bg-white/50 dark:bg-black/20">
                                        <Utensils className="h-9 w-9" />
                                    </div>
                                )}
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 text-xs font-medium opacity-85">
                                        <span className="rounded-full bg-white/50 px-2.5 py-0.5 dark:bg-black/20">{product.category_name}</span>
                                        <span className="font-mono">SKU: {product.sku}</span>
                                        <span className="capitalize">· {product.pricing_mode} product</span>
                                    </div>
                                    <h2 className="mt-1 text-2xl font-bold">{product.name}</h2>
                                    <div className="mt-1 text-lg font-bold">{priceLabel}</div>
                                </div>
                            </div>

                            {product.status !== 'archived' && (
                                <Button
                                    size="sm"
                                    className="rounded-full bg-[#24432B] text-white hover:opacity-90 dark:bg-[#CADFA4] dark:text-[#203324]"
                                    onClick={() => {
                                        onOpenChange(false);
                                        onEdit(product);
                                    }}
                                >
                                    <Pencil className="mr-1.5 h-3.5 w-3.5" />
                                    Edit Product
                                </Button>
                            )}
                        </div>
                    </div>

                    {/* Summary Metric Cards */}
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <ColorfulMetricCard title="Total Variants" value={variants.length} icon={Layers} variant="sage" />
                        <ColorfulMetricCard title="Available Variants" value={availableCount} icon={CheckCircle2} variant="emerald" />
                        <ColorfulMetricCard title="Minimum Price" value={resolveProductPricePresentation(product.base_price_pence, variants).min_display} animated={false} icon={Tag} variant="blue" />
                        <ColorfulMetricCard title="Maximum Price" value={resolveProductPricePresentation(product.base_price_pence, variants).max_display} animated={false} icon={Package} variant="violet" />
                    </div>

                    {/* Tabs */}
                    <div className="border-b">
                        <div className="flex flex-wrap gap-2 pb-2">
                            {TABS.map((tab) => (
                                <button
                                    key={tab.id}
                                    type="button"
                                    onClick={() => setActiveTab(tab.id)}
                                    className={`rounded-full px-3.5 py-1.5 text-xs font-medium transition ${
                                        activeTab === tab.id
                                            ? 'bg-primary text-primary-foreground shadow-xs'
                                            : 'text-muted-foreground hover:bg-muted'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <AnimatePresence mode="wait">
                        {activeTab === 'overview' && (
                            <motion.div key="overview" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="grid gap-3 text-sm sm:grid-cols-2">
                                <div className="flex justify-between rounded-xl border p-3"><span className="text-muted-foreground">Product Name</span><span className="font-medium">{product.name}</span></div>
                                <div className="flex justify-between rounded-xl border p-3"><span className="text-muted-foreground">Category</span><span className="font-medium">{product.category_name}</span></div>
                                <div className="flex justify-between rounded-xl border p-3"><span className="text-muted-foreground">SKU</span><span className="font-mono">{product.sku}</span></div>
                                <div className="flex justify-between rounded-xl border p-3"><span className="text-muted-foreground">Barcode</span><span className="font-mono">{product.barcode ?? '—'}</span></div>
                                <div className="flex justify-between rounded-xl border p-3"><span className="text-muted-foreground">Classification</span><span className="capitalize">{product.product_type}</span></div>
                                <div className="flex justify-between rounded-xl border p-3"><span className="text-muted-foreground">Status</span><span className="capitalize">{product.status}</span></div>
                                <div className="sm:col-span-2 rounded-xl border p-3">
                                    <div className="text-muted-foreground">Description</div>
                                    <p className="mt-1">{product.short_description || product.description || 'No description provided.'}</p>
                                </div>
                            </motion.div>
                        )}

                        {activeTab === 'variants' && (
                            <motion.div key="variants" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }}>
                                {variants.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        {product.pricing_mode === 'simple'
                                            ? `Simple product configured at ${priceLabel}.`
                                            : 'No variants configured.'}
                                    </p>
                                ) : (
                                    <div className="grid gap-3 sm:grid-cols-3">
                                        {variants.map((v, i) => (
                                            <div key={v.id} className="rounded-2xl border bg-card p-4 shadow-sm">
                                                <div className="flex items-center justify-between text-xs text-muted-foreground">
                                                    <span className="font-mono">{v.sku}</span>
                                                    <span>{v.is_available ? 'Available' : 'Unavailable'}</span>
                                                </div>
                                                <div className="mt-1.5 text-base font-bold">{v.name}</div>
                                                <div className="mt-1 text-lg font-bold text-primary">{formatPounds(v.price_pence)}</div>
                                                <div className="mt-1 text-[11px] text-muted-foreground">Order #{i + 1}</div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </motion.div>
                        )}

                        {activeTab === 'modifiers' && (
                            <motion.div key="modifiers" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-4">
                                {(product.modifier_groups ?? []).length === 0 ? (
                                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                                        No modifier groups assigned to this product yet.
                                    </div>
                                ) : (
                                    <div className="space-y-3">
                                        {(product.modifier_groups ?? []).map((mg) => (
                                            <div key={mg.id} className="overflow-hidden rounded-2xl border bg-card shadow-sm">
                                                <div className="flex items-center justify-between bg-[#E5F0D2]/70 px-4 py-3 text-[#203D24] dark:bg-[#263D24]/70 dark:text-[#DCECC1]">
                                                    <div className="flex items-center gap-2 font-semibold">
                                                        <Utensils className="h-4 w-4" />
                                                        <span>{mg.name}</span>
                                                    </div>
                                                    <span className="rounded-full bg-white/70 px-2.5 py-0.5 text-xs font-medium dark:bg-black/30">
                                                        {mg.is_required ? 'Required' : 'Optional'}
                                                    </span>
                                                </div>
                                                <div className="divide-y px-4 text-sm">
                                                    <div className="flex justify-between py-2.5">
                                                        <span className="text-muted-foreground">Minimum selections</span>
                                                        <span className="font-semibold">{mg.min_selections}</span>
                                                    </div>
                                                    <div className="flex justify-between py-2.5">
                                                        <span className="text-muted-foreground">Maximum selections</span>
                                                        <span className="font-semibold">{mg.max_selections}</span>
                                                    </div>
                                                    <div className="flex justify-between py-2.5">
                                                        <span className="text-muted-foreground">Repeatable</span>
                                                        <span className="font-semibold">{mg.is_repeatable ? 'Yes' : 'No'}</span>
                                                    </div>
                                                    <div className="flex justify-between py-2.5">
                                                        <span className="text-muted-foreground">Assignment source</span>
                                                        <span className="font-semibold">Parent product</span>
                                                    </div>
                                                    <div className="py-2.5 text-xs text-muted-foreground">
                                                        Options not yet configured
                                                    </div>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </motion.div>
                        )}

                        {activeTab === 'gallery' && (
                            <motion.div key="gallery" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }}>
                                {product.image_url ? (
                                    <img src={product.image_url} alt={product.name} className="max-h-72 rounded-2xl border object-cover" />
                                ) : (
                                    <div className="rounded-2xl border p-8 text-center text-sm text-muted-foreground">
                                        No product photograph uploaded. Category gradient fallback is active.
                                    </div>
                                )}
                            </motion.div>
                        )}

                        {activeTab === 'dietary' && (
                            <motion.div key="dietary" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border p-4 text-sm">
                                <div className="flex items-center gap-2 font-semibold">
                                    <ShieldCheck className="h-4 w-4 text-primary" />
                                    Dietary & Allergen Safeguards
                                </div>
                                <p className="mt-1 text-muted-foreground">
                                    Status: Not assessed / Unknown. Halal, vegan, vegetarian, and allergen-free claims are never inferred automatically.
                                </p>
                            </motion.div>
                        )}

                        {activeTab === 'sync' && (
                            <motion.div key="sync" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border p-4 text-sm">
                                <div className="flex justify-between">
                                    <span className="text-muted-foreground">Administrative Record Version</span>
                                    <span className="font-mono font-semibold">v{product.version}</span>
                                </div>
                            </motion.div>
                        )}

                        {activeTab === 'activity' && (
                            <motion.div key="activity" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border p-4 text-sm text-muted-foreground">
                                Audit trail recorded via central AuditService (current version v{product.version}).
                            </motion.div>
                        )}
                    </AnimatePresence>
                </div>

                <div className="flex items-center justify-between border-t px-6 py-3.5">
                    <Button variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>
                        Close
                    </Button>
                    {product.status !== 'archived' && (
                        <div className="flex items-center gap-2">
                            <Button
                                variant="outline"
                                className="rounded-full border-[#FCA5A5] text-[#B91C1C] hover:bg-[#FEE2E2]"
                                onClick={() => {
                                    onOpenChange(false);
                                    onDelete(product);
                                }}
                            >
                                <Trash2 className="mr-1.5 h-4 w-4" />
                                Delete Product
                            </Button>
                            <Button
                                className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]"
                                onClick={() => {
                                    onOpenChange(false);
                                    onEdit(product);
                                }}
                            >
                                <Pencil className="mr-1.5 h-4 w-4" />
                                Edit Product
                            </Button>
                        </div>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}
