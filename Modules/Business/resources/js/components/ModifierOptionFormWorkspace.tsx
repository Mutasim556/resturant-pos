import { router } from '@inertiajs/react';
import { motion, AnimatePresence } from 'motion/react';
import { Check, Plus, SlidersHorizontal, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export interface ModifierOptionOverrideItem {
    id?: string;
    product_id: string;
    product_name?: string;
    variant_id: string | null;
    variant_name?: string | null;
    price_pence_override: number | null;
    is_available_override: boolean | null;
}

export interface ModifierOptionRecord {
    id: string;
    modifier_group_id: string;
    modifier_group_name: string;
    modifier_group_repeatable: boolean;
    name: string;
    customer_name: string | null;
    kitchen_label: string | null;
    code: string;
    description: string | null;
    classification: 'flavour' | 'heat_level' | 'sauce' | 'side' | 'extra' | 'removal' | 'other';
    price_pence: number;
    max_quantity: number;
    is_default: boolean;
    default_quantity: number;
    is_available: boolean;
    show_on_receipt: boolean;
    show_on_kitchen: boolean;
    image_url: string | null;
    icon_key: string;
    colour_theme: string;
    sort_order: number;
    status: 'draft' | 'active' | 'inactive' | 'archived';
    version: number;
    excluded_option_ids: string[];
    overrides: ModifierOptionOverrideItem[];
}

export interface GroupOption {
    id: string;
    name: string;
    code: string;
    min_selections: number;
    max_selections: number;
    is_repeatable: boolean;
    colour_theme: string;
}

export interface ProductOverrideTarget {
    id: string;
    name: string;
    sku: string;
    pricing_mode: string;
    variants: Array<{ id: string; name: string; sku: string; price_pence: number }>;
}

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    groups: GroupOption[];
    products: ProductOverrideTarget[];
    allOptions: ModifierOptionRecord[];
    editingOption: ModifierOptionRecord | null;
}

const STEPS = [
    { id: 1, label: 'Basic Information' },
    { id: 2, label: 'Pricing & Quantity' },
    { id: 3, label: 'Product Overrides' },
    { id: 4, label: 'Exclusion Rules' },
    { id: 5, label: 'Appearance & Display' },
    { id: 6, label: 'Review & Save' },
];

const CLASSIFICATIONS = [
    { value: 'flavour', label: 'Flavour' },
    { value: 'heat_level', label: 'Heat Level' },
    { value: 'sauce', label: 'Sauce' },
    { value: 'side', label: 'Side' },
    { value: 'extra', label: 'Extra' },
    { value: 'removal', label: 'Removal' },
    { value: 'other', label: 'Other Customisation' },
] as const;

const THEMES = ['sage', 'coral', 'amber', 'blue', 'violet', 'mint', 'rose'] as const;

export function ModifierOptionFormWorkspace({
    open,
    onOpenChange,
    groups,
    products,
    allOptions,
    editingOption,
}: Props) {
    const [step, setStep] = useState(1);
    const [modifierGroupId, setModifierGroupId] = useState('');
    const [name, setName] = useState('');
    const [customerName, setCustomerName] = useState('');
    const [kitchenLabel, setKitchenLabel] = useState('');
    const [code, setCode] = useState('');
    const [classification, setClassification] = useState<ModifierOptionRecord['classification']>('extra');
    const [description, setDescription] = useState('');
    const [pricePounds, setPricePounds] = useState('0.00');
    const [maxQuantity, setMaxQuantity] = useState('1');
    const [isDefault, setIsDefault] = useState(false);
    const [defaultQuantity, setDefaultQuantity] = useState('1');
    const [isAvailable, setIsAvailable] = useState(true);
    const [showOnReceipt, setShowOnReceipt] = useState(true);
    const [showOnKitchen, setShowOnKitchen] = useState(true);
    const [colourTheme, setColourTheme] = useState('sage');
    const [sortOrder, setSortOrder] = useState('0');
    const [overrides, setOverrides] = useState<Array<{ product_id: string; variant_id: string; price_pounds: string; is_available: string }>>([]);
    const [excludedIds, setExcludedIds] = useState<string[]>([]);
    const [imageFile, setImageFile] = useState<File | null>(null);
    const [imagePreviewUrl, setImagePreviewUrl] = useState<string | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    useEffect(() => {
        if (imageFile) {
            const url = URL.createObjectURL(imageFile);
            setImagePreviewUrl(url);
            return () => URL.revokeObjectURL(url);
        }
        setImagePreviewUrl(editingOption?.image_url ?? null);
    }, [imageFile, editingOption]);

    useEffect(() => {
        if (!open) return;
        setStep(1);
        setErrors({});
        if (editingOption) {
            setModifierGroupId(editingOption.modifier_group_id);
            setName(editingOption.name);
            setCustomerName(editingOption.customer_name ?? '');
            setKitchenLabel(editingOption.kitchen_label ?? '');
            setCode(editingOption.code);
            setClassification(editingOption.classification);
            setDescription(editingOption.description ?? '');
            setPricePounds((editingOption.price_pence / 100).toFixed(2));
            setMaxQuantity(String(editingOption.max_quantity));
            setIsDefault(editingOption.is_default);
            setDefaultQuantity(String(editingOption.default_quantity || 1));
            setIsAvailable(editingOption.is_available);
            setShowOnReceipt(editingOption.show_on_receipt);
            setShowOnKitchen(editingOption.show_on_kitchen);
            setColourTheme(editingOption.colour_theme || 'sage');
            setSortOrder(String(editingOption.sort_order ?? 0));
            setExcludedIds(editingOption.excluded_option_ids ?? []);
            setOverrides(
                (editingOption.overrides ?? []).map((ov) => ({
                    product_id: ov.product_id,
                    variant_id: ov.variant_id ?? '',
                    price_pounds: ov.price_pence_override !== null ? (ov.price_pence_override / 100).toFixed(2) : '',
                    is_available: ov.is_available_override === null ? 'inherit' : ov.is_available_override ? 'true' : 'false',
                })),
            );
            setImageFile(null);
        } else {
            setModifierGroupId(groups[0]?.id ?? '');
            setName('');
            setCustomerName('');
            setKitchenLabel('');
            setCode('');
            setClassification('extra');
            setDescription('');
            setPricePounds('0.00');
            setMaxQuantity('1');
            setIsDefault(false);
            setDefaultQuantity('1');
            setIsAvailable(true);
            setShowOnReceipt(true);
            setShowOnKitchen(true);
            setColourTheme('sage');
            setSortOrder('0');
            setOverrides([]);
            setExcludedIds([]);
            setImageFile(null);
        }
    }, [open, editingOption, groups]);

    const pricePence = Math.max(0, Math.round((parseFloat(pricePounds) || 0) * 100));
    const selectedGroupName = groups.find((g) => g.id === modifierGroupId)?.name ?? 'Modifier Group';

    const submit = (targetStatus: 'draft' | 'active') => {
        setSubmitting(true);
        setErrors({});

        const payload: Record<string, unknown> = {
            modifier_group_id: modifierGroupId,
            name,
            customer_name: customerName || null,
            kitchen_label: kitchenLabel || null,
            code,
            classification,
            description: description || null,
            price_pence: pricePence,
            max_quantity: Math.max(1, parseInt(maxQuantity, 10) || 1),
            is_default: isDefault ? 1 : 0,
            default_quantity: isDefault ? Math.max(1, parseInt(defaultQuantity, 10) || 1) : 0,
            is_available: isAvailable ? 1 : 0,
            show_on_receipt: showOnReceipt ? 1 : 0,
            show_on_kitchen: showOnKitchen ? 1 : 0,
            colour_theme: colourTheme,
            sort_order: Math.max(0, parseInt(sortOrder, 10) || 0),
            status: targetStatus,
            excluded_option_ids: excludedIds,
            overrides: overrides
                .filter((o) => o.product_id)
                .map((o) => ({
                    product_id: o.product_id,
                    variant_id: o.variant_id || null,
                    price_pence_override: o.price_pounds !== '' ? Math.max(0, Math.round((parseFloat(o.price_pounds) || 0) * 100)) : null,
                    is_available_override: o.is_available === 'inherit' ? null : o.is_available === 'true' ? 1 : 0,
                })),
            version: editingOption?.version ?? 1,
        };

        if (imageFile) {
            payload.image = imageFile;
        }

        const url = editingOption ? `/restaurant/modifier-options/${editingOption.id}` : '/restaurant/modifier-options';
        if (editingOption) {
            payload._method = 'PATCH';
        }

        router.post(url, payload as never, {
            forceFormData: true,
            onError: (errs) => setErrors(errs as Record<string, string>),
            onSuccess: () => onOpenChange(false),
            onFinish: () => setSubmitting(false),
        });
    };

    const eligibleExclusions = allOptions.filter((o) => o.id !== editingOption?.id && o.status !== 'archived');

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1220px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1220px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>{editingOption ? `Edit Option — ${editingOption.name}` : 'Add Modifier Option'}</DialogTitle>
                    <p className="text-xs text-muted-foreground">
                        Configure option pricing in pence, quantity limits, product/variant overrides, and exclusion rules.
                    </p>
                </DialogHeader>

                <div className="grid min-h-0 flex-1 grid-cols-1 lg:grid-cols-[220px_1fr_300px]">
                    {/* Step Nav */}
                    <div className="border-b bg-muted/30 p-4 lg:border-b-0 lg:border-r">
                        <div className="space-y-1.5">
                            {STEPS.map((s) => (
                                <button
                                    key={s.id}
                                    type="button"
                                    onClick={() => setStep(s.id)}
                                    className={`flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-medium transition ${
                                        step === s.id
                                            ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]'
                                            : 'text-muted-foreground hover:bg-muted'
                                    }`}
                                >
                                    <span className="flex h-5 w-5 items-center justify-center rounded-full border border-current text-[11px]">
                                        {s.id}
                                    </span>
                                    {s.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    {/* Central Form */}
                    <div className="overflow-y-auto p-6">
                        {Object.keys(errors).length > 0 && (
                            <div className="mb-4 rounded-xl border border-destructive/40 bg-destructive/10 p-3 text-xs text-destructive">
                                {Object.values(errors).map((err, i) => (
                                    <div key={i}>{err}</div>
                                ))}
                            </div>
                        )}

                        <AnimatePresence mode="wait">
                            {step === 1 && (
                                <motion.div key="s1" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div>
                                        <label className="text-sm font-medium">Modifier Group *</label>
                                        <select
                                            value={modifierGroupId}
                                            onChange={(e) => setModifierGroupId(e.target.value)}
                                            className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm"
                                        >
                                            {groups.map((g) => (
                                                <option key={g.id} value={g.id}>
                                                    {g.name} ({g.code})
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Option Name *</label>
                                            <Input className="mt-1 rounded-full" value={name} onChange={(e) => setName(e.target.value)} placeholder="e.g. Extra Cheese" />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Option Code</label>
                                            <Input className="mt-1 rounded-full font-mono" value={code} onChange={(e) => setCode(e.target.value)} placeholder="Auto-generated if blank" />
                                        </div>
                                    </div>
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Customer-Facing Name</label>
                                            <Input className="mt-1 rounded-full" value={customerName} onChange={(e) => setCustomerName(e.target.value)} placeholder="Defaults to Option Name" />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Classification</label>
                                            <select
                                                value={classification}
                                                onChange={(e) => setClassification(e.target.value as ModifierOptionRecord['classification'])}
                                                className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm"
                                            >
                                                {CLASSIFICATIONS.map((c) => (
                                                    <option key={c.value} value={c.value}>{c.label}</option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Description</label>
                                        <Input className="mt-1 rounded-full" value={description} onChange={(e) => setDescription(e.target.value)} placeholder="Optional description" />
                                    </div>
                                </motion.div>
                            )}

                            {step === 2 && (
                                <motion.div key="s2" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Additional Price (£)</label>
                                            <Input type="number" step="0.01" min="0" className="mt-1 rounded-full" value={pricePounds} onChange={(e) => setPricePounds(e.target.value)} />
                                            <p className="mt-1 text-xs text-muted-foreground">Stored as {pricePence} pence. Set 0.00 for free options.</p>
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Maximum Quantity</label>
                                            <Input type="number" min="1" max="99" className="mt-1 rounded-full" value={maxQuantity} onChange={(e) => setMaxQuantity(e.target.value)} />
                                        </div>
                                    </div>
                                    <div className="flex flex-wrap gap-6 pt-2">
                                        <label className="flex items-center gap-2 text-sm">
                                            <input type="checkbox" checked={isDefault} onChange={(e) => setIsDefault(e.target.checked)} />
                                            Default selection
                                        </label>
                                        <label className="flex items-center gap-2 text-sm">
                                            <input type="checkbox" checked={isAvailable} onChange={(e) => setIsAvailable(e.target.checked)} />
                                            Available for selection
                                        </label>
                                    </div>
                                    {isDefault && (
                                        <div className="max-w-xs">
                                            <label className="text-sm font-medium">Default Quantity</label>
                                            <Input type="number" min="1" max={maxQuantity} className="mt-1 rounded-full" value={defaultQuantity} onChange={(e) => setDefaultQuantity(e.target.value)} />
                                        </div>
                                    )}
                                </motion.div>
                            )}

                            {step === 3 && (
                                <motion.div key="s3" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <h3 className="text-sm font-semibold">Product & Variant Overrides</h3>
                                            <p className="text-xs text-muted-foreground">Override price or availability for specific products or variants.</p>
                                        </div>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            className="rounded-full"
                                            onClick={() =>
                                                setOverrides([
                                                    ...overrides,
                                                    { product_id: products[0]?.id ?? '', variant_id: '', price_pounds: '', is_available: 'inherit' },
                                                ])
                                            }
                                        >
                                            <Plus className="mr-1 h-3.5 w-3.5" /> Add Override
                                        </Button>
                                    </div>
                                    {overrides.map((ov, idx) => {
                                        const prod = products.find((p) => p.id === ov.product_id);
                                        return (
                                            <div key={idx} className="grid grid-cols-1 gap-2 rounded-2xl border p-3 sm:grid-cols-[1fr_1fr_110px_120px_auto]">
                                                <select
                                                    value={ov.product_id}
                                                    onChange={(e) => {
                                                        const next = [...overrides];
                                                        next[idx].product_id = e.target.value;
                                                        next[idx].variant_id = '';
                                                        setOverrides(next);
                                                    }}
                                                    className="rounded-full border bg-background px-3 py-1.5 text-xs"
                                                >
                                                    {products.map((p) => (
                                                        <option key={p.id} value={p.id}>{p.name}</option>
                                                    ))}
                                                </select>
                                                <select
                                                    value={ov.variant_id}
                                                    onChange={(e) => {
                                                        const next = [...overrides];
                                                        next[idx].variant_id = e.target.value;
                                                        setOverrides(next);
                                                    }}
                                                    className="rounded-full border bg-background px-3 py-1.5 text-xs"
                                                >
                                                    <option value="">All / Product-level</option>
                                                    {(prod?.variants ?? []).map((v) => (
                                                        <option key={v.id} value={v.id}>{v.name}</option>
                                                    ))}
                                                </select>
                                                <Input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    placeholder="Price £"
                                                    value={ov.price_pounds}
                                                    onChange={(e) => {
                                                        const next = [...overrides];
                                                        next[idx].price_pounds = e.target.value;
                                                        setOverrides(next);
                                                    }}
                                                />
                                                <select
                                                    value={ov.is_available}
                                                    onChange={(e) => {
                                                        const next = [...overrides];
                                                        next[idx].is_available = e.target.value;
                                                        setOverrides(next);
                                                    }}
                                                    className="rounded-full border bg-background px-3 py-1.5 text-xs"
                                                >
                                                    <option value="inherit">Inherit</option>
                                                    <option value="true">Available</option>
                                                    <option value="false">Disabled</option>
                                                </select>
                                                <Button type="button" size="icon" variant="ghost" onClick={() => setOverrides(overrides.filter((_, i) => i !== idx))}>
                                                    <Trash2 className="h-4 w-4 text-destructive" />
                                                </Button>
                                            </div>
                                        );
                                    })}
                                </motion.div>
                            )}

                            {step === 4 && (
                                <motion.div key="s4" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div>
                                        <h3 className="text-sm font-semibold">Mutual Exclusion Rules</h3>
                                        <p className="text-xs text-muted-foreground">Select options that cannot be chosen together with this option.</p>
                                    </div>
                                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                        {eligibleExclusions.map((opt) => {
                                            const checked = excludedIds.includes(opt.id);
                                            return (
                                                <button
                                                    key={opt.id}
                                                    type="button"
                                                    onClick={() =>
                                                        setExcludedIds((prev) =>
                                                            prev.includes(opt.id) ? prev.filter((id) => id !== opt.id) : [...prev, opt.id],
                                                        )
                                                    }
                                                    className={`flex items-center justify-between rounded-2xl border p-3 text-left text-xs transition ${
                                                        checked ? 'border-destructive bg-destructive/5' : 'hover:bg-muted/40'
                                                    }`}
                                                >
                                                    <div>
                                                        <div className="font-semibold">{opt.name}</div>
                                                        <div className="text-muted-foreground">{opt.modifier_group_name}</div>
                                                    </div>
                                                    {checked && <Check className="h-4 w-4 text-destructive" />}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </motion.div>
                            )}

                            {step === 5 && (
                                <motion.div key="s5" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Kitchen Display Label</label>
                                            <Input className="mt-1 rounded-full" value={kitchenLabel} onChange={(e) => setKitchenLabel(e.target.value)} placeholder="Defaults to Option Name" />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Display Order</label>
                                            <Input type="number" min="0" className="mt-1 rounded-full" value={sortOrder} onChange={(e) => setSortOrder(e.target.value)} />
                                        </div>
                                    </div>
                                    <div className="flex flex-wrap gap-6">
                                        <label className="flex items-center gap-2 text-sm">
                                            <input type="checkbox" checked={showOnReceipt} onChange={(e) => setShowOnReceipt(e.target.checked)} />
                                            Show on customer receipt
                                        </label>
                                        <label className="flex items-center gap-2 text-sm">
                                            <input type="checkbox" checked={showOnKitchen} onChange={(e) => setShowOnKitchen(e.target.checked)} />
                                            Show on kitchen ticket
                                        </label>
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Colour Theme</label>
                                        <div className="mt-2 flex flex-wrap gap-2">
                                            {THEMES.map((t) => (
                                                <button
                                                    key={t}
                                                    type="button"
                                                    onClick={() => setColourTheme(t)}
                                                    className={`rounded-full border px-3 py-1 text-xs capitalize ${
                                                        colourTheme === t ? 'border-primary bg-primary/10 font-semibold' : ''
                                                    }`}
                                                >
                                                    {t}
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Option Image (optional)</label>
                                        <Input type="file" accept="image/jpeg,image/png,image/webp" className="mt-1 rounded-full" onChange={(e) => setImageFile(e.target.files?.[0] ?? null)} />
                                    </div>
                                </motion.div>
                            )}

                            {step === 6 && (
                                <motion.div key="s6" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-3 text-sm">
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Name</span><span className="font-semibold">{name || '—'}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Group</span><span>{selectedGroupName}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Price</span><span className="font-semibold">{pricePence === 0 ? 'Free (£0.00)' : `+£${(pricePence / 100).toFixed(2)}`}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Max Quantity</span><span>{maxQuantity}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Overrides</span><span>{overrides.length}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Exclusions</span><span>{excludedIds.length}</span></div>
                                </motion.div>
                            )}
                        </AnimatePresence>
                    </div>

                    {/* Live Preview */}
                    <div className="hidden border-l bg-muted/20 p-5 lg:block">
                        <div className="mb-3 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Live Option Preview</div>
                        <div className="overflow-hidden rounded-2xl border bg-card shadow-sm">
                            <div className="relative flex h-28 items-center justify-center bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                {imagePreviewUrl ? (
                                    <img src={imagePreviewUrl} alt="Preview" className="h-full w-full object-cover" />
                                ) : (
                                    <SlidersHorizontal className="h-9 w-9 opacity-80" />
                                )}
                            </div>
                            <div className="space-y-1.5 p-4">
                                <div className="text-xs text-muted-foreground">{selectedGroupName}</div>
                                <div className="font-bold">{name || 'Option Name'}</div>
                                <div className="text-base font-bold text-[#24432B] dark:text-[#CADFA4]">
                                    {pricePence === 0 ? 'Free' : `+£${(pricePence / 100).toFixed(2)}`}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Footer */}
                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    <Button type="button" variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>
                        Cancel
                    </Button>
                    <div className="flex items-center gap-2">
                        {step > 1 && (
                            <Button type="button" variant="outline" className="rounded-full" onClick={() => setStep(step - 1)}>
                                Back
                            </Button>
                        )}
                        {step < 6 ? (
                            <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => setStep(step + 1)}>
                                Next
                            </Button>
                        ) : (
                            <>
                                <Button type="button" variant="outline" className="rounded-full" disabled={submitting} onClick={() => submit('draft')}>
                                    Save as Draft
                                </Button>
                                <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" disabled={submitting} onClick={() => submit('active')}>
                                    {submitting ? 'Saving...' : 'Save Option'}
                                </Button>
                            </>
                        )}
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
