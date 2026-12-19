import { router } from '@inertiajs/react';
import { motion, AnimatePresence } from 'motion/react';
import { Box, Check, Copy, Layers, Plus, Trash2, Utensils } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export interface VariantDraft {
    id?: string;
    name: string;
    sku: string;
    price_pounds: string;
    is_available: boolean;
}

export interface ModifierGroupOption {
    id: string;
    name: string;
    code: string;
    selection_mode: 'single' | 'multiple';
    is_required: boolean;
    min_selections: number;
    max_selections: number;
    is_repeatable: boolean;
    colour_theme: string;
    status: string;
    options?: Array<{
        id: string;
        name: string;
        price_pence: number;
        max_quantity: number;
        is_default: boolean;
        is_available: boolean;
    }>;
}

export interface ProductRecord {
    id: string;
    category_id: string;
    category_name: string;
    category_colour: string;
    name: string;
    sku: string;
    barcode: string | null;
    short_description: string | null;
    description: string | null;
    product_type: 'food' | 'beverage' | 'other';
    pricing_mode: 'simple' | 'variable';
    base_price_pence: number | null;
    variants: Array<{
        id: string;
        name: string;
        sku: string;
        barcode: string | null;
        price_pence: number;
        is_available: boolean;
    }>;
    modifier_groups?: ModifierGroupOption[];
    image_url: string | null;
    status: 'draft' | 'active' | 'inactive' | 'archived';
    version: number;
}

interface CategoryOption {
    id: string;
    name: string;
    code: string;
}

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    categories: CategoryOption[];
    modifierGroups: ModifierGroupOption[];
    editingProduct: ProductRecord | null;
}

const STEPS = [
    { id: 1, label: 'Basic Information' },
    { id: 2, label: 'Pricing & Variants' },
    { id: 3, label: 'Modifier Groups' },
    { id: 4, label: 'Images & Appearance' },
    { id: 5, label: 'Dietary Information' },
    { id: 6, label: 'Review & Save' },
];

function formatPounds(pence: number): string {
    return `£${(pence / 100).toFixed(2)}`;
}

export function ProductFormWorkspace({ open, onOpenChange, categories, modifierGroups, editingProduct }: Props) {
    const [step, setStep] = useState(1);
    const [name, setName] = useState('');
    const [categoryId, setCategoryId] = useState('');
    const [productType, setProductType] = useState<'food' | 'beverage' | 'other'>('food');
    const [shortDesc, setShortDesc] = useState('');
    const [sku, setSku] = useState('');
    const [barcode, setBarcode] = useState('');
    const [pricingMode, setPricingMode] = useState<'simple' | 'variable'>('simple');
    const [basePricePounds, setBasePricePounds] = useState('');
    const [variants, setVariants] = useState<VariantDraft[]>([]);
    const [selectedModifierGroupIds, setSelectedModifierGroupIds] = useState<string[]>([]);
    const [imageFile, setImageFile] = useState<File | null>(null);
    const [dietaryStatus, setDietaryStatus] = useState('not_assessed');
    const [imagePreviewUrl, setImagePreviewUrl] = useState<string | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    useEffect(() => {
        if (imageFile) {
            const objectUrl = URL.createObjectURL(imageFile);
            setImagePreviewUrl(objectUrl);
            return () => URL.revokeObjectURL(objectUrl);
        }
        setImagePreviewUrl(editingProduct?.image_url ?? null);
    }, [imageFile, editingProduct]);

    useEffect(() => {
        if (!open) return;
        setStep(1);
        setErrors({});
        if (editingProduct) {
            setName(editingProduct.name);
            setCategoryId(editingProduct.category_id);
            setProductType(editingProduct.product_type);
            setShortDesc(editingProduct.short_description ?? '');
            setSku(editingProduct.sku);
            setBarcode(editingProduct.barcode ?? '');
            setPricingMode(editingProduct.pricing_mode ?? 'simple');
            setBasePricePounds(
                editingProduct.base_price_pence !== null ? (editingProduct.base_price_pence / 100).toFixed(2) : ''
            );
            setVariants(
                editingProduct.variants.map((v) => ({
                    id: v.id,
                    name: v.name,
                    sku: v.sku,
                    price_pounds: (v.price_pence / 100).toFixed(2),
                    is_available: v.is_available,
                }))
            );
            setSelectedModifierGroupIds(editingProduct.modifier_groups?.map((g) => g.id) ?? []);
        } else {
            setName('');
            setCategoryId(categories[0]?.id ?? '');
            setProductType('food');
            setShortDesc('');
            setSku('');
            setBarcode('');
            setPricingMode('simple');
            setBasePricePounds('');
            setVariants([]);
            setSelectedModifierGroupIds([]);
            setImageFile(null);
            setDietaryStatus('not_assessed');
        }
    }, [open, editingProduct, categories]);

    const addVariant = () => {
        const nextNum = variants.length + 1;
        setVariants([
            ...variants,
            {
                name: '',
                sku: sku ? `${sku}-V${nextNum}` : '',
                price_pounds: '',
                is_available: true,
            },
        ]);
    };

    const duplicateVariant = (idx: number) => {
        const src = variants[idx];
        setVariants([
            ...variants,
            {
                name: `${src.name} Copy`,
                sku: `${src.sku}-COPY`,
                price_pounds: src.price_pounds,
                is_available: src.is_available,
            },
        ]);
    };

    const removeVariant = (idx: number) => {
        setVariants(variants.filter((_, i) => i !== idx));
    };

    const parsedPricesPence = variants
        .map((v) => Math.round((parseFloat(v.price_pounds) || 0) * 100))
        .filter((p) => p > 0);

    const previewPriceLabel =
        pricingMode === 'simple'
            ? basePricePounds
                ? formatPounds(Math.round((parseFloat(basePricePounds) || 0) * 100))
                : 'Pricing not configured'
            : parsedPricesPence.length > 0
              ? `${formatPounds(Math.min(...parsedPricesPence))} – ${formatPounds(Math.max(...parsedPricesPence))}`
              : 'No variant prices';

    const handleSave = (targetStatus: 'draft' | 'active') => {
        setSubmitting(true);
        setErrors({});

        const payload: Record<string, unknown> = {
            name,
            category_id: categoryId,
            product_type: productType,
            short_description: shortDesc || null,
            sku: sku || null,
            barcode: barcode || null,
            pricing_mode: pricingMode,
            base_price_pence: pricingMode === 'simple' && basePricePounds !== '' ? Math.round(parseFloat(basePricePounds) * 100) : null,
            variants:
                pricingMode === 'variable'
                    ? variants.map((v) => ({
                          id: v.id ?? null,
                          name: v.name,
                          sku: v.sku,
                          price_pence: Math.round((parseFloat(v.price_pounds) || 0) * 100),
                          is_available: v.is_available,
                      }))
                    : [],
            status: targetStatus,
            modifier_group_ids: selectedModifierGroupIds,
            version: editingProduct?.version ?? 1,
        };

        if (imageFile) {
            payload.image = imageFile;
        }

        const url = editingProduct ? `/restaurant/products/${editingProduct.id}` : '/restaurant/products';
        if (editingProduct) {
            payload._method = 'PATCH';
        }

        router.post(url, payload as never, {
            forceFormData: true,
            onError: (errs) => {
                setErrors(errs as Record<string, string>);
            },
            onSuccess: () => {
                onOpenChange(false);
            },
            onFinish: () => setSubmitting(false),
        });
    };

    const selectedCategoryName = categories.find((c) => c.id === categoryId)?.name ?? 'Category';

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1250px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1250px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>{editingProduct ? `Edit Product — ${editingProduct.name}` : 'Add Product'}</DialogTitle>
                    <p className="text-xs text-muted-foreground">
                        Configure product details, pricing or variants, images, and dietary declarations in one workspace.
                    </p>
                </DialogHeader>

                <div className="grid min-h-0 flex-1 grid-cols-1 lg:grid-cols-[220px_1fr_300px]">
                    {/* Left Step Navigation */}
                    <div className="border-b bg-muted/30 p-4 lg:border-b-0 lg:border-r">
                        <div className="space-y-1.5">
                            {STEPS.map((s) => (
                                <button
                                    key={s.id}
                                    type="button"
                                    onClick={() => setStep(s.id)}
                                    className={`flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-medium transition ${
                                        step === s.id
                                            ? 'bg-primary text-primary-foreground shadow-xs'
                                            : 'text-muted-foreground hover:bg-muted'
                                    }`}
                                >
                                    <span className="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border text-[11px]">
                                        {step > s.id ? <Check className="h-3 w-3" /> : s.id}
                                    </span>
                                    <span>{s.label}</span>
                                </button>
                            ))}
                        </div>
                    </div>

                    {/* Central Scrollable Form */}
                    <div className="overflow-y-auto p-6">
                        {Object.keys(errors).length > 0 && (
                            <div className="mb-4 rounded-xl border border-destructive/40 bg-destructive/10 p-3 text-xs text-destructive">
                                {Object.values(errors)[0]}
                            </div>
                        )}

                        <AnimatePresence mode="wait">
                            {step === 1 && (
                                <motion.div key="step1" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div>
                                        <label className="text-sm font-medium">Product name *</label>
                                        <Input className="mt-1 rounded-full" value={name} onChange={(e) => setName(e.target.value)} placeholder="e.g. Grilled Wings" />
                                    </div>
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Category *</label>
                                            <select value={categoryId} onChange={(e) => setCategoryId(e.target.value)} className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm">
                                                {categories.map((c) => (
                                                    <option key={c.id} value={c.id}>{c.name} ({c.code})</option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Classification</label>
                                            <select value={productType} onChange={(e) => setProductType(e.target.value as 'food' | 'beverage' | 'other')} className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm">
                                                <option value="food">Food</option>
                                                <option value="beverage">Beverage</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Product SKU</label>
                                            <Input className="mt-1 rounded-full" value={sku} onChange={(e) => setSku(e.target.value)} placeholder="WNG-001" />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Barcode (optional)</label>
                                            <Input className="mt-1 rounded-full" value={barcode} onChange={(e) => setBarcode(e.target.value)} placeholder="0123456789012" />
                                        </div>
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Short description</label>
                                        <Input className="mt-1 rounded-full" value={shortDesc} onChange={(e) => setShortDesc(e.target.value)} placeholder="Flame-grilled marinated chicken wings" />
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Product type</label>
                                        <div className="mt-2 grid grid-cols-2 gap-3">
                                            <button
                                                type="button"
                                                onClick={() => setPricingMode('simple')}
                                                className={`rounded-2xl border p-4 text-left transition ${
                                                    pricingMode === 'simple'
                                                        ? 'border-primary bg-primary/10 ring-2 ring-primary/30'
                                                        : 'hover:bg-muted/50'
                                                }`}
                                            >
                                                <Box className="mb-2 h-5 w-5" />
                                                <div className="font-semibold">Simple Product</div>
                                                <div className="text-xs text-muted-foreground">One size and one price</div>
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setPricingMode('variable')}
                                                className={`rounded-2xl border p-4 text-left transition ${
                                                    pricingMode === 'variable'
                                                        ? 'border-primary bg-primary/10 ring-2 ring-primary/30'
                                                        : 'hover:bg-muted/50'
                                                }`}
                                            >
                                                <Layers className="mb-2 h-5 w-5" />
                                                <div className="font-semibold">Variable Product</div>
                                                <div className="text-xs text-muted-foreground">Multiple sizes and prices</div>
                                            </button>
                                        </div>
                                    </div>
                                </motion.div>
                            )}

                            {step === 2 && (
                                <motion.div key="step2" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    {pricingMode === 'simple' ? (
                                        <div>
                                            <label className="text-sm font-medium">Base selling price (GBP £)</label>
                                            <Input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                className="mt-1 max-w-xs rounded-full"
                                                value={basePricePounds}
                                                onChange={(e) => setBasePricePounds(e.target.value)}
                                                placeholder="5.99"
                                            />
                                        </div>
                                    ) : (
                                        <div className="space-y-3">
                                            <div className="flex items-center justify-between">
                                                <h3 className="text-sm font-semibold">Product Variants ({variants.length})</h3>
                                                <Button type="button" size="sm" className="rounded-full" onClick={addVariant}>
                                                    <Plus className="mr-1.5 h-4 w-4" />
                                                    Add Variant
                                                </Button>
                                            </div>
                                            {variants.map((v, idx) => (
                                                <div key={idx} className="grid grid-cols-1 gap-2 rounded-xl border bg-muted/20 p-3 sm:grid-cols-[1fr_130px_110px_auto]">
                                                    <Input
                                                        placeholder="Variant name (e.g. 5 Pieces)"
                                                        value={v.name}
                                                        onChange={(e) => {
                                                            const next = [...variants];
                                                            next[idx].name = e.target.value;
                                                            setVariants(next);
                                                        }}
                                                    />
                                                    <Input
                                                        placeholder="SKU (WNG-005)"
                                                        value={v.sku}
                                                        onChange={(e) => {
                                                            const next = [...variants];
                                                            next[idx].sku = e.target.value;
                                                            setVariants(next);
                                                        }}
                                                    />
                                                    <Input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        placeholder="Price £"
                                                        value={v.price_pounds}
                                                        onChange={(e) => {
                                                            const next = [...variants];
                                                            next[idx].price_pounds = e.target.value;
                                                            setVariants(next);
                                                        }}
                                                    />
                                                    <div className="flex items-center gap-1">
                                                        <Button type="button" size="icon" variant="ghost" onClick={() => duplicateVariant(idx)} title="Duplicate">
                                                            <Copy className="h-4 w-4" />
                                                        </Button>
                                                        <Button type="button" size="icon" variant="ghost" onClick={() => removeVariant(idx)} title="Remove">
                                                            <Trash2 className="h-4 w-4 text-destructive" />
                                                        </Button>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </motion.div>
                            )}

                            {step === 3 && (
                                <motion.div key="step3" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div>
                                        <h3 className="text-sm font-semibold">Assign Modifier Groups</h3>
                                        <p className="text-xs text-muted-foreground">
                                            Select reusable modifier groups that apply to this product. Variants inherit these groups by default.
                                        </p>
                                    </div>
                                    {pricingMode === 'variable' && variants.length > 0 && (
                                        <div className="rounded-2xl border bg-muted/30 p-3">
                                            <div className="text-xs font-medium text-muted-foreground">
                                                Inherited by {variants.length} variant{variants.length === 1 ? '' : 's'}:
                                            </div>
                                            <div className="mt-2 flex flex-wrap gap-1.5">
                                                {variants.map((v, idx) => (
                                                    <span
                                                        key={v.id ?? idx}
                                                        className="rounded-full bg-[#E5F0D2] px-2.5 py-0.5 text-xs font-medium text-[#203D24] dark:bg-[#263D24] dark:text-[#DCECC1]"
                                                    >
                                                        {v.name || `Variant ${idx + 1}`}
                                                    </span>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                    {modifierGroups.length === 0 ? (
                                        <div className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                            No active modifier groups found. Create modifier groups first to assign them here.
                                        </div>
                                    ) : (
                                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            {modifierGroups.map((group) => {
                                                const checked = selectedModifierGroupIds.includes(group.id);
                                                return (
                                                    <button
                                                        key={group.id}
                                                        type="button"
                                                        onClick={() =>
                                                            setSelectedModifierGroupIds((prev) =>
                                                                prev.includes(group.id)
                                                                    ? prev.filter((id) => id !== group.id)
                                                                    : [...prev, group.id],
                                                            )
                                                        }
                                                        className={`flex items-start justify-between rounded-2xl border p-3.5 text-left transition ${
                                                            checked
                                                                ? 'border-primary bg-primary/5 ring-1 ring-primary/30'
                                                                : 'border-border hover:bg-muted/40'
                                                        }`}
                                                    >
                                                        <div className="space-y-1">
                                                            <div className="flex items-center gap-2">
                                                                <span className="font-semibold text-sm">{group.name}</span>
                                                                <span
                                                                    className={`rounded-full px-2 py-0.5 text-[10px] font-medium ${
                                                                        group.is_required
                                                                            ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'
                                                                            : 'bg-muted text-muted-foreground'
                                                                    }`}
                                                                >
                                                                    {group.is_required ? 'Required' : 'Optional'}
                                                                </span>
                                                            </div>
                                                            <div className="text-xs text-muted-foreground">
                                                                Min {group.min_selections} · Max {group.max_selections} · {group.is_repeatable ? 'Repeatable' : 'Distinct'}
                                                            </div>
                                                            {(group.options ?? []).length > 0 && (
                                                                <div className="mt-2 flex flex-wrap gap-1.5">
                                                                    {group.options!.map((opt) => (
                                                                        <span
                                                                            key={opt.id}
                                                                            className="rounded-full bg-muted/70 px-2 py-0.5 text-[10px] font-medium text-foreground"
                                                                        >
                                                                            {opt.name} {opt.price_pence === 0 ? '(Free)' : `(+£${(opt.price_pence / 100).toFixed(2)})`}
                                                                        </span>
                                                                    ))}
                                                                </div>
                                                            )}
                                                        </div>
                                                        <div
                                                            className={`mt-0.5 flex h-5 w-5 items-center justify-center rounded-full border ${
                                                                checked
                                                                    ? 'border-primary bg-primary text-primary-foreground'
                                                                    : 'border-muted-foreground/30'
                                                            }`}
                                                        >
                                                            {checked && <Check className="h-3 w-3" />}
                                                        </div>
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    )}
                                </motion.div>
                            )}

                            {step === 4 && (
                                <motion.div key="step4" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <label className="text-sm font-medium">Product image (JPEG, PNG, WebP)</label>
                                    <Input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        className="rounded-full"
                                        onChange={(e) => setImageFile(e.target.files?.[0] ?? null)}
                                    />
                                    {imagePreviewUrl && (
                                        <div className="overflow-hidden rounded-2xl border bg-muted/20 p-2">
                                            <img
                                                src={imagePreviewUrl}
                                                alt="Product preview"
                                                className="max-h-56 w-full rounded-xl object-cover"
                                            />
                                        </div>
                                    )}
                                </motion.div>
                            )}

                            {step === 5 && (
                                <motion.div key="step5" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <label className="text-sm font-medium">Dietary verification status</label>
                                    <select value={dietaryStatus} onChange={(e) => setDietaryStatus(e.target.value)} className="w-full rounded-full border bg-background px-3 py-2 text-sm">
                                        <option value="not_assessed">Not assessed (Unknown)</option>
                                        <option value="unverified">Unverified declaration</option>
                                    </select>
                                    <p className="text-xs text-muted-foreground">
                                        Halal, vegan, vegetarian, and allergen-free claims are never inferred automatically.
                                    </p>
                                </motion.div>
                            )}

                            {step === 6 && (
                                <motion.div key="step6" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-3 text-sm">
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Name</span><span className="font-semibold">{name || '—'}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Category</span><span>{selectedCategoryName}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Mode</span><span className="capitalize">{pricingMode}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Price</span><span className="font-semibold">{previewPriceLabel}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Variants</span><span>{pricingMode === 'variable' ? variants.length : 0}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Modifier Groups</span><span>{selectedModifierGroupIds.length} assigned</span></div>
                                </motion.div>
                            )}
                        </AnimatePresence>
                    </div>

                    {/* Right Live Product Preview */}
                    <div className="hidden border-l bg-muted/20 p-5 lg:block">
                        <div className="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                            Live product preview
                        </div>
                        <div className="overflow-hidden rounded-2xl border bg-card shadow-sm">
                            {imagePreviewUrl ? (
                                <div className="relative h-36 w-full overflow-hidden bg-muted">
                                    <img src={imagePreviewUrl} alt={name || 'Product preview'} className="h-full w-full object-cover" />
                                </div>
                            ) : null}
                            <div className="bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] p-4 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                <div className="flex items-center gap-3">
                                    <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-white/50 dark:bg-black/20">
                                        <Utensils className="h-5 w-5" />
                                    </div>
                                    <div>
                                        <div className="font-bold">{name || 'Product Name'}</div>
                                        <div className="text-xs opacity-80">{selectedCategoryName} · {sku || 'AUTO-SKU'}</div>
                                    </div>
                                </div>
                                <div className="mt-3 text-lg font-bold">{previewPriceLabel}</div>
                            </div>
                            {pricingMode === 'variable' && variants.length > 0 && (
                                <div className="space-y-1.5 p-3 text-xs">
                                    {variants.map((v, i) => (
                                        <div key={i} className="flex justify-between">
                                            <span>{v.name || `Variant ${i + 1}`}</span>
                                            <span className="font-semibold">
                                                {v.price_pounds ? formatPounds(Math.round((parseFloat(v.price_pounds) || 0) * 100)) : '—'}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                {/* Fixed Footer */}
                <div className="flex items-center justify-between border-t px-6 py-3.5">
                    <Button type="button" variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>
                        Cancel
                    </Button>
                    <div className="flex items-center gap-2">
                        {step > 1 && (
                            <Button type="button" variant="outline" className="rounded-full" onClick={() => setStep(step - 1)}>
                                Previous
                            </Button>
                        )}
                        {step < 5 ? (
                            <Button type="button" className="rounded-full" onClick={() => setStep(step + 1)}>
                                Next
                            </Button>
                        ) : (
                            <>
                                <Button type="button" variant="outline" className="rounded-full" disabled={submitting} onClick={() => handleSave('draft')}>
                                    Save as Draft
                                </Button>
                                <Button type="button" className="rounded-full" disabled={submitting} onClick={() => handleSave('active')}>
                                    Save Product
                                </Button>
                            </>
                        )}
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
