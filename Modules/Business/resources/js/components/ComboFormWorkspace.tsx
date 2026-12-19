import { router } from '@inertiajs/react';
import { motion, AnimatePresence } from 'motion/react';
import { Check, Package, Plus, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export interface ComboComponentOptionItem {
    id?: string;
    product_id: string;
    product_name?: string;
    variant_id: string | null;
    variant_name?: string | null;
    included_quantity: number;
    max_quantity: number;
    substitution_price_pence: number;
    is_default: boolean;
    is_available: boolean;
}

export interface ComboComponentGroupItem {
    id?: string;
    name: string;
    heading: string | null;
    is_required: boolean;
    min_quantity: number;
    max_quantity: number;
    is_repeatable: boolean;
    options: ComboComponentOptionItem[];
}

export interface ComboAssignmentItem {
    id?: string;
    product_id: string;
    product_name?: string;
    variant_id: string | null;
    variant_name?: string | null;
}

export interface ComboServingSizeItem {
    id?: string;
    name: string;
    code?: string | null;
    min_people: number;
    max_people: number | null;
    price_pence: number;
    is_default: boolean;
    is_available: boolean;
}

export interface ComboRecord {
    id: string;
    name: string;
    code: string;
    description: string | null;
    combo_type: 'fixed_combo' | 'meal_upgrade';
    serving_mode: 'fixed_sharing' | 'variable_sharing' | 'per_person';
    min_people: number;
    max_people: number | null;
    price_pence: number;
    per_person_price_pence: number | null;
    serving_sizes: ComboServingSizeItem[];
    currency_code: string;
    image_url: string | null;
    colour_theme: string;
    sort_order: number;
    status: 'draft' | 'active' | 'inactive' | 'archived';
    version: number;
    component_groups: ComboComponentGroupItem[];
    assignments: ComboAssignmentItem[];
}

export interface ComboProductTarget {
    id: string;
    name: string;
    sku: string;
    pricing_mode: string;
    base_price_pence: number | null;
    variants: Array<{ id: string; name: string; sku: string; price_pence: number }>;
}

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    products: ComboProductTarget[];
    editingCombo: ComboRecord | null;
}

const STEPS = [
    { id: 1, label: 'Basic Information' },
    { id: 2, label: 'Pricing' },
    { id: 3, label: 'Component Groups' },
    { id: 4, label: 'Component Options' },
    { id: 5, label: 'Upgrade Assignments' },
    { id: 6, label: 'Review & Save' },
];

export function ComboFormWorkspace({ open, onOpenChange, products, editingCombo }: Props) {
    const [step, setStep] = useState(1);
    const [name, setName] = useState('');
    const [code, setCode] = useState('');
    const [description, setDescription] = useState('');
    const [comboType, setComboType] = useState<'fixed_combo' | 'meal_upgrade'>('fixed_combo');
    const [servingMode, setServingMode] = useState<'fixed_sharing' | 'variable_sharing' | 'per_person'>('fixed_sharing');
    const [minPeople, setMinPeople] = useState('1');
    const [maxPeople, setMaxPeople] = useState('');
    const [pricePounds, setPricePounds] = useState('0.00');
    const [perPersonPounds, setPerPersonPounds] = useState('0.00');
    const [servingSizes, setServingSizes] = useState<ComboServingSizeItem[]>([]);
    const [componentGroups, setComponentGroups] = useState<ComboComponentGroupItem[]>([]);
    const [assignments, setAssignments] = useState<ComboAssignmentItem[]>([]);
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
        setImagePreviewUrl(editingCombo?.image_url ?? null);
    }, [imageFile, editingCombo]);

    useEffect(() => {
        if (!open) return;
        setStep(1);
        setErrors({});
        if (editingCombo) {
            setName(editingCombo.name);
            setCode(editingCombo.code);
            setDescription(editingCombo.description ?? '');
            setComboType(editingCombo.combo_type);
            setServingMode(editingCombo.serving_mode ?? 'fixed_sharing');
            setMinPeople(String(editingCombo.min_people ?? 1));
            setMaxPeople(editingCombo.max_people ? String(editingCombo.max_people) : '');
            setPricePounds((editingCombo.price_pence / 100).toFixed(2));
            setPerPersonPounds(editingCombo.per_person_price_pence ? (editingCombo.per_person_price_pence / 100).toFixed(2) : '0.00');
            setServingSizes(editingCombo.serving_sizes ?? []);
            setComponentGroups(editingCombo.component_groups ?? []);
            setAssignments(editingCombo.assignments ?? []);
            setImageFile(null);
        } else {
            setName('');
            setCode('');
            setDescription('');
            setComboType('fixed_combo');
            setServingMode('fixed_sharing');
            setMinPeople('1');
            setMaxPeople('');
            setPricePounds('0.00');
            setPerPersonPounds('0.00');
            setServingSizes([]);
            setComponentGroups([]);
            setAssignments([]);
            setImageFile(null);
        }
    }, [open, editingCombo]);

    const pricePence = Math.max(0, Math.round((parseFloat(pricePounds) || 0) * 100));

    const submit = (targetStatus: 'draft' | 'active') => {
        setSubmitting(true);
        setErrors({});

        const payload: Record<string, unknown> = {
            name,
            code,
            description: description || null,
            combo_type: comboType,
            serving_mode: servingMode,
            min_people: Math.max(1, parseInt(minPeople, 10) || 1),
            max_people: maxPeople ? Math.max(1, parseInt(maxPeople, 10) || 1) : null,
            price_pence: pricePence,
            per_person_price_pence: servingMode === 'per_person' ? Math.max(0, Math.round((parseFloat(perPersonPounds) || 0) * 100)) : null,
            serving_sizes: servingMode === 'variable_sharing' ? servingSizes : [],
            status: targetStatus,
            component_groups: componentGroups,
            assignments: comboType === 'meal_upgrade' ? assignments : [],
            version: editingCombo?.version ?? 1,
        };

        if (imageFile) {
            payload.image = imageFile;
        }

        const url = editingCombo ? `/restaurant/combo-meals/${editingCombo.id}` : '/restaurant/combo-meals';
        if (editingCombo) {
            payload._method = 'PATCH';
        }

        router.post(url, payload as never, {
            forceFormData: true,
            onError: (errs) => setErrors(errs as Record<string, string>),
            onSuccess: () => onOpenChange(false),
            onFinish: () => setSubmitting(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1220px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1220px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>{editingCombo ? `Edit Combo — ${editingCombo.name}` : 'Add Combo Meal / Upgrade'}</DialogTitle>
                    <p className="text-xs text-muted-foreground">
                        Configure fixed-price combos, meal upgrades, component groups, substitutions, and product assignments.
                    </p>
                </DialogHeader>

                <div className="grid min-h-0 flex-1 grid-cols-1 lg:grid-cols-[220px_1fr_300px]">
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
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Combo Name *</label>
                                            <Input className="mt-1 rounded-full" value={name} onChange={(e) => setName(e.target.value)} placeholder="e.g. Grill Platter or Make It a Meal" />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Combo Code</label>
                                            <Input className="mt-1 rounded-full font-mono" value={code} onChange={(e) => setCode(e.target.value)} placeholder="Auto-generated if blank" />
                                        </div>
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Combo Type</label>
                                        <div className="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            {[
                                                { id: 'fixed_combo', title: 'Fixed-Price Combo', desc: 'Standalone platter, kids meal, or set meal' },
                                                { id: 'meal_upgrade', title: 'Product Meal Upgrade', desc: 'Add sides & drink to an existing product' },
                                            ].map((t) => (
                                                <button
                                                    key={t.id}
                                                    type="button"
                                                    onClick={() => setComboType(t.id as 'fixed_combo' | 'meal_upgrade')}
                                                    className={`rounded-2xl border p-3.5 text-left transition ${
                                                        comboType === t.id ? 'border-primary bg-primary/5 ring-1 ring-primary/30' : 'hover:bg-muted/40'
                                                    }`}
                                                >
                                                    <div className="text-sm font-semibold">{t.title}</div>
                                                    <div className="text-xs text-muted-foreground">{t.desc}</div>
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Description</label>
                                        <Input className="mt-1 rounded-full" value={description} onChange={(e) => setDescription(e.target.value)} placeholder="Optional description" />
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Combo Image (optional)</label>
                                        <Input type="file" accept="image/jpeg,image/png,image/webp" className="mt-1 rounded-full" onChange={(e) => setImageFile(e.target.files?.[0] ?? null)} />
                                    </div>
                                </motion.div>
                            )}

                            {step === 2 && (
                                <motion.div key="s2" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-5">
                                    <div>
                                        <label className="text-sm font-medium">Serving Configuration</label>
                                        <div className="mt-2 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                            {[
                                                { id: 'fixed_sharing', title: 'Fixed Sharing Meal', desc: 'One fixed price & serving range' },
                                                { id: 'variable_sharing', title: 'Variable Serving Sizes', desc: 'For 2, For 3, For 4 with own prices' },
                                                { id: 'per_person', title: 'Per-Person Meal', desc: 'Priced per guest with min/max' },
                                            ].map((m) => (
                                                <button
                                                    key={m.id}
                                                    type="button"
                                                    onClick={() => setServingMode(m.id as 'fixed_sharing' | 'variable_sharing' | 'per_person')}
                                                    className={`rounded-2xl border p-3 text-left transition ${
                                                        servingMode === m.id ? 'border-primary bg-primary/5 ring-1 ring-primary/30' : 'hover:bg-muted/40'
                                                    }`}
                                                >
                                                    <div className="text-xs font-semibold">{m.title}</div>
                                                    <div className="text-[11px] text-muted-foreground">{m.desc}</div>
                                                </button>
                                            ))}
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                        <div>
                                            <label className="text-sm font-medium">
                                                {comboType === 'fixed_combo' ? 'Base / Fixed Price (£)' : 'Upgrade Surcharge (£)'}
                                            </label>
                                            <Input type="number" step="0.01" min="0" className="mt-1 rounded-full" value={pricePounds} onChange={(e) => setPricePounds(e.target.value)} />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Min People</label>
                                            <Input type="number" min="1" className="mt-1 rounded-full" value={minPeople} onChange={(e) => setMinPeople(e.target.value)} />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Max People</label>
                                            <Input type="number" min="1" placeholder="Optional" className="mt-1 rounded-full" value={maxPeople} onChange={(e) => setMaxPeople(e.target.value)} />
                                        </div>
                                    </div>

                                    {servingMode === 'per_person' && (
                                        <div className="max-w-xs">
                                            <label className="text-sm font-medium">Per-Person Price (£)</label>
                                            <Input type="number" step="0.01" min="0" className="mt-1 rounded-full" value={perPersonPounds} onChange={(e) => setPerPersonPounds(e.target.value)} />
                                        </div>
                                    )}

                                    {servingMode === 'variable_sharing' && (
                                        <div className="space-y-3 rounded-2xl border p-4">
                                            <div className="flex items-center justify-between">
                                                <span className="text-sm font-semibold">Serving-Size Variants</span>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    className="rounded-full"
                                                    onClick={() =>
                                                        setServingSizes([
                                                            ...servingSizes,
                                                            { name: `For ${servingSizes.length + 2}`, min_people: servingSizes.length + 2, max_people: servingSizes.length + 2, price_pence: 0, is_default: servingSizes.length === 0, is_available: true },
                                                        ])
                                                    }
                                                >
                                                    <Plus className="mr-1 h-3.5 w-3.5" /> Add Serving Size
                                                </Button>
                                            </div>
                                            {servingSizes.map((sz, idx) => (
                                                <div key={idx} className="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_80px_80px_110px_auto]">
                                                    <Input
                                                        placeholder="e.g. For 2"
                                                        value={sz.name}
                                                        onChange={(e) => {
                                                            const next = [...servingSizes];
                                                            next[idx].name = e.target.value;
                                                            setServingSizes(next);
                                                        }}
                                                    />
                                                    <Input
                                                        type="number"
                                                        min="1"
                                                        placeholder="Min"
                                                        value={sz.min_people}
                                                        onChange={(e) => {
                                                            const next = [...servingSizes];
                                                            next[idx].min_people = parseInt(e.target.value, 10) || 1;
                                                            setServingSizes(next);
                                                        }}
                                                    />
                                                    <Input
                                                        type="number"
                                                        min="1"
                                                        placeholder="Max"
                                                        value={sz.max_people ?? ''}
                                                        onChange={(e) => {
                                                            const next = [...servingSizes];
                                                            next[idx].max_people = e.target.value ? parseInt(e.target.value, 10) : null;
                                                            setServingSizes(next);
                                                        }}
                                                    />
                                                    <Input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        placeholder="Price £"
                                                        value={(sz.price_pence / 100).toFixed(2)}
                                                        onChange={(e) => {
                                                            const next = [...servingSizes];
                                                            next[idx].price_pence = Math.max(0, Math.round((parseFloat(e.target.value) || 0) * 100));
                                                            setServingSizes(next);
                                                        }}
                                                    />
                                                    <Button type="button" size="icon" variant="ghost" onClick={() => setServingSizes(servingSizes.filter((_, i) => i !== idx))}>
                                                        <Trash2 className="h-4 w-4 text-destructive" />
                                                    </Button>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </motion.div>
                            )}

                            {step === 3 && (
                                <motion.div key="s3" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <h3 className="text-sm font-semibold">Component Groups</h3>
                                            <p className="text-xs text-muted-foreground">Define required/optional groups (e.g. Choose Sides, Choose Drink).</p>
                                        </div>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            className="rounded-full"
                                            onClick={() =>
                                                setComponentGroups([
                                                    ...componentGroups,
                                                    { name: '', heading: '', is_required: true, min_quantity: 1, max_quantity: 1, is_repeatable: false, options: [] },
                                                ])
                                            }
                                        >
                                            <Plus className="mr-1 h-3.5 w-3.5" /> Add Group
                                        </Button>
                                    </div>
                                    {componentGroups.map((g, idx) => (
                                        <div key={idx} className="space-y-3 rounded-2xl border p-3.5">
                                            <div className="flex items-center gap-2">
                                                <Input
                                                    placeholder="Group Name (e.g. Choose Sides)"
                                                    value={g.name}
                                                    onChange={(e) => {
                                                        const next = [...componentGroups];
                                                        next[idx].name = e.target.value;
                                                        setComponentGroups(next);
                                                    }}
                                                />
                                                <Button type="button" size="icon" variant="ghost" onClick={() => setComponentGroups(componentGroups.filter((_, i) => i !== idx))}>
                                                    <Trash2 className="h-4 w-4 text-destructive" />
                                                </Button>
                                            </div>
                                            <div className="grid grid-cols-3 gap-2 text-xs">
                                                <div>
                                                    <label>Min Qty</label>
                                                    <Input
                                                        type="number"
                                                        min="0"
                                                        value={g.min_quantity}
                                                        onChange={(e) => {
                                                            const next = [...componentGroups];
                                                            next[idx].min_quantity = parseInt(e.target.value, 10) || 0;
                                                            next[idx].is_required = next[idx].min_quantity > 0;
                                                            setComponentGroups(next);
                                                        }}
                                                    />
                                                </div>
                                                <div>
                                                    <label>Max Qty</label>
                                                    <Input
                                                        type="number"
                                                        min="1"
                                                        value={g.max_quantity}
                                                        onChange={(e) => {
                                                            const next = [...componentGroups];
                                                            next[idx].max_quantity = parseInt(e.target.value, 10) || 1;
                                                            setComponentGroups(next);
                                                        }}
                                                    />
                                                </div>
                                                <label className="flex items-center gap-2 pt-5">
                                                    <input
                                                        type="checkbox"
                                                        checked={g.is_repeatable}
                                                        onChange={(e) => {
                                                            const next = [...componentGroups];
                                                            next[idx].is_repeatable = e.target.checked;
                                                            setComponentGroups(next);
                                                        }}
                                                    />
                                                    Repeatable
                                                </label>
                                            </div>
                                        </div>
                                    ))}
                                </motion.div>
                            )}

                            {step === 4 && (
                                <motion.div key="s4" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    {componentGroups.length === 0 ? (
                                        <div className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                            Add at least one Component Group in Step 3 first.
                                        </div>
                                    ) : (
                                        componentGroups.map((g, gIdx) => (
                                            <div key={gIdx} className="space-y-2 rounded-2xl border p-3.5">
                                                <div className="flex items-center justify-between">
                                                    <span className="text-sm font-semibold">{g.name || `Group ${gIdx + 1}`}</span>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        className="rounded-full"
                                                        onClick={() => {
                                                            const next = [...componentGroups];
                                                            next[gIdx].options = [
                                                                ...next[gIdx].options,
                                                                {
                                                                    product_id: products[0]?.id ?? '',
                                                                    variant_id: null,
                                                                    included_quantity: 1,
                                                                    max_quantity: g.max_quantity,
                                                                    substitution_price_pence: 0,
                                                                    is_default: false,
                                                                    is_available: true,
                                                                },
                                                            ];
                                                            setComponentGroups(next);
                                                        }}
                                                    >
                                                        <Plus className="mr-1 h-3.5 w-3.5" /> Add Choice
                                                    </Button>
                                                </div>
                                                {g.options.map((opt, oIdx) => (
                                                    <div key={oIdx} className="grid grid-cols-1 gap-2 rounded-xl bg-muted/30 p-2 sm:grid-cols-[1fr_110px_90px_auto]">
                                                        <select
                                                            value={opt.product_id}
                                                            onChange={(e) => {
                                                                const next = [...componentGroups];
                                                                next[gIdx].options[oIdx].product_id = e.target.value;
                                                                setComponentGroups(next);
                                                            }}
                                                            className="rounded-full border bg-background px-3 py-1.5 text-xs"
                                                        >
                                                            {products.map((p) => (
                                                                <option key={p.id} value={p.id}>{p.name}</option>
                                                            ))}
                                                        </select>
                                                        <Input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            placeholder="Sub £"
                                                            value={(opt.substitution_price_pence / 100).toFixed(2)}
                                                            onChange={(e) => {
                                                                const next = [...componentGroups];
                                                                next[gIdx].options[oIdx].substitution_price_pence = Math.max(0, Math.round((parseFloat(e.target.value) || 0) * 100));
                                                                setComponentGroups(next);
                                                            }}
                                                        />
                                                        <Input
                                                            type="number"
                                                            min="1"
                                                            placeholder="Max"
                                                            value={opt.max_quantity}
                                                            onChange={(e) => {
                                                                const next = [...componentGroups];
                                                                next[gIdx].options[oIdx].max_quantity = Math.max(1, parseInt(e.target.value, 10) || 1);
                                                                setComponentGroups(next);
                                                            }}
                                                        />
                                                        <Button
                                                            type="button"
                                                            size="icon"
                                                            variant="ghost"
                                                            onClick={() => {
                                                                const next = [...componentGroups];
                                                                next[gIdx].options = next[gIdx].options.filter((_, i) => i !== oIdx);
                                                                setComponentGroups(next);
                                                            }}
                                                        >
                                                            <Trash2 className="h-4 w-4 text-destructive" />
                                                        </Button>
                                                    </div>
                                                ))}
                                            </div>
                                        ))
                                    )}
                                </motion.div>
                            )}

                            {step === 5 && (
                                <motion.div key="s5" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    {comboType !== 'meal_upgrade' ? (
                                        <div className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                            Fixed-price combos are standalone sellable items and do not require parent product assignments.
                                        </div>
                                    ) : (
                                        <div className="space-y-2">
                                            <h3 className="text-sm font-semibold">Assign Meal Upgrade to Products</h3>
                                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                {products.map((p) => {
                                                    const checked = assignments.some((a) => a.product_id === p.id && !a.variant_id);
                                                    return (
                                                        <button
                                                            key={p.id}
                                                            type="button"
                                                            onClick={() =>
                                                                setAssignments((prev) =>
                                                                    checked
                                                                        ? prev.filter((a) => !(a.product_id === p.id && !a.variant_id))
                                                                        : [...prev, { product_id: p.id, variant_id: null }],
                                                                )
                                                            }
                                                            className={`flex items-center justify-between rounded-2xl border p-3 text-left text-xs ${
                                                                checked ? 'border-primary bg-primary/5' : 'hover:bg-muted/40'
                                                            }`}
                                                        >
                                                            <span className="font-semibold">{p.name}</span>
                                                            {checked && <Check className="h-4 w-4 text-primary" />}
                                                        </button>
                                                    );
                                                })}
                                            </div>
                                        </div>
                                    )}
                                </motion.div>
                            )}

                            {step === 6 && (
                                <motion.div key="s6" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-3 text-sm">
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Name</span><span className="font-semibold">{name || '—'}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Type</span><span>{comboType === 'fixed_combo' ? 'Fixed-Price Combo' : 'Product Meal Upgrade'}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Price</span><span className="font-semibold">£{(pricePence / 100).toFixed(2)}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Component Groups</span><span>{componentGroups.length}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Upgrade Assignments</span><span>{assignments.length}</span></div>
                                </motion.div>
                            )}
                        </AnimatePresence>
                    </div>

                    <div className="hidden border-l bg-muted/20 p-5 lg:block">
                        <div className="mb-3 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Live Combo Preview</div>
                        <div className="overflow-hidden rounded-2xl border bg-card shadow-sm">
                            <div className="relative flex h-28 items-center justify-center bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                {imagePreviewUrl ? (
                                    <img src={imagePreviewUrl} alt="Preview" className="h-full w-full object-cover" />
                                ) : (
                                    <Package className="h-9 w-9 opacity-80" />
                                )}
                            </div>
                            <div className="space-y-1.5 p-4">
                                <div className="text-xs text-muted-foreground">{comboType === 'fixed_combo' ? 'Fixed-Price Combo' : 'Meal Upgrade'}</div>
                                <div className="font-bold">{name || 'Combo Name'}</div>
                                <div className="text-base font-bold text-[#24432B] dark:text-[#CADFA4]">
                                    {comboType === 'meal_upgrade' ? `+£${(pricePence / 100).toFixed(2)}` : `£${(pricePence / 100).toFixed(2)}`}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    <Button type="button" variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Cancel</Button>
                    <div className="flex items-center gap-2">
                        {step > 1 && (
                            <Button type="button" variant="outline" className="rounded-full" onClick={() => setStep(step - 1)}>Back</Button>
                        )}
                        {step < 6 ? (
                            <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => setStep(step + 1)}>Next</Button>
                        ) : (
                            <>
                                <Button type="button" variant="outline" className="rounded-full" disabled={submitting} onClick={() => submit('draft')}>Save as Draft</Button>
                                <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" disabled={submitting} onClick={() => submit('active')}>
                                    {submitting ? 'Saving...' : 'Save Combo'}
                                </Button>
                            </>
                        )}
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
