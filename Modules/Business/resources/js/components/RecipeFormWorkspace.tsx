import { router } from '@inertiajs/react';
import { motion, AnimatePresence } from 'motion/react';
import { Check, Plus, Trash2, UtensilsCrossed } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export interface RecipeIngredientRow {
    id: string;
    ingredient_id: string;
    ingredient_name: string;
    quantity: number;
    unit_code: string;
    canonical_quantity: number;
    canonical_unit: string;
}

export interface PropagatedAllergen {
    allergen_group_id: string;
    code: string;
    name: string;
    presence: 'contains' | 'absence_claimed' | 'verified_absence' | 'unknown';
    cross_contact: string;
    sources: string[];
}

export interface RecipeItem {
    id: string;
    name: string;
    target_type: string;
    target_id: string;
    status: 'draft' | 'active' | 'archived';
    version_number: number;
    versions_count: number;
    ingredients: RecipeIngredientRow[];
    propagated_allergens: PropagatedAllergen[];
}

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    editingRecipe: RecipeItem | null;
    products: Array<{ id: string; name: string; sku: string }>;
    ingredients: Array<{ id: string; name: string; code: string; dimension: string; canonical_unit: string }>;
}

const STEPS = [
    { id: 1, label: 'Basic Information' },
    { id: 2, label: 'Recipe Yield' },
    { id: 3, label: 'Ingredients' },
    { id: 4, label: 'Preparation' },
    { id: 5, label: 'Modifier Relationships' },
    { id: 6, label: 'Allergen Analysis' },
    { id: 7, label: 'Review & Save' },
];

export function RecipeFormWorkspace({ open, onOpenChange, editingRecipe, products, ingredients }: Props) {
    const [step, setStep] = useState(1);
    const [name, setName] = useState('');
    const [targetType, setTargetType] = useState<'product' | 'variant' | 'modifier_option'>('product');
    const [targetId, setTargetId] = useState('');
    const [portionCount, setPortionCount] = useState('1');
    const [prepNotes, setPrepNotes] = useState('');
    const [rows, setRows] = useState<Array<{ ingredient_id: string; quantity: string; unit_code: string }>>([]);
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        if (!open) return;
        setStep(1);
        if (editingRecipe) {
            setName(editingRecipe.name);
            setTargetType((editingRecipe.target_type as 'product' | 'variant' | 'modifier_option') || 'product');
            setTargetId(editingRecipe.target_id);
            setRows(
                editingRecipe.ingredients.map((i) => ({
                    ingredient_id: i.ingredient_id,
                    quantity: String(i.quantity),
                    unit_code: i.unit_code,
                })),
            );
        } else {
            setName('');
            setTargetType('product');
            setTargetId(products[0]?.id ?? '');
            setPortionCount('1');
            setPrepNotes('');
            setRows(ingredients[0] ? [{ ingredient_id: ingredients[0].id, quantity: '150', unit_code: ingredients[0].canonical_unit }] : []);
        }
    }, [open, editingRecipe, products, ingredients]);

    const submit = () => {
        setSubmitting(true);
        const payload = {
            name,
            target_type: targetType,
            target_id: targetId,
            status: 'draft',
            notes: prepNotes || null,
            ingredients: rows.map((r) => ({
                ingredient_id: r.ingredient_id,
                quantity: parseFloat(r.quantity) || 0,
                unit_code: r.unit_code,
            })),
        };

        if (editingRecipe) {
            router.post(`/restaurant/food-safety/recipes/${editingRecipe.id}/revisions`, payload, {
                onSuccess: () => onOpenChange(false),
                onFinish: () => setSubmitting(false),
            });
        } else {
            router.post('/restaurant/food-safety/recipes', payload, {
                onSuccess: () => onOpenChange(false),
                onFinish: () => setSubmitting(false),
            });
        }
    };

    const unknownCount = editingRecipe
        ? editingRecipe.propagated_allergens.filter((a) => a.presence === 'unknown').length
        : 14;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1220px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1220px]">
                <DialogHeader className="border-b bg-[#24432B] px-6 py-4 text-white dark:bg-[#1A2E1E]">
                    <DialogTitle className="text-white">
                        {editingRecipe ? `Edit Recipe — ${editingRecipe.name}` : 'Add Recipe'}
                    </DialogTitle>
                    <p className="text-xs text-white/80">
                        Recipe management / {editingRecipe ? `Draft version ${editingRecipe.version_number}` : 'New draft'}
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
                                            ? 'bg-[#E5F0D2] text-[#203D24] dark:bg-[#263D24] dark:text-[#DCECC1]'
                                            : 'text-muted-foreground hover:bg-muted'
                                    }`}
                                >
                                    <span className={`flex h-5 w-5 items-center justify-center rounded-full text-[11px] ${step === s.id ? 'bg-[#24432B] text-white' : 'border border-current'}`}>
                                        {step > s.id ? <Check className="h-3 w-3" /> : s.id}
                                    </span>
                                    {s.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="overflow-y-auto p-6">
                        <AnimatePresence mode="wait">
                            {step === 1 && (
                                <motion.div key="s1" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div>
                                        <label className="text-sm font-medium">Recipe Name *</label>
                                        <Input className="mt-1 rounded-full" value={name} onChange={(e) => setName(e.target.value)} placeholder="e.g. Grilled Wings Prep" />
                                    </div>
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Target Type</label>
                                            <select disabled={!!editingRecipe} value={targetType} onChange={(e) => setTargetType(e.target.value as 'product' | 'variant' | 'modifier_option')} className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm">
                                                <option value="product">Product</option>
                                                <option value="variant">Product Variant</option>
                                                <option value="modifier_option">Modifier Option</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Target Product</label>
                                            <select disabled={!!editingRecipe} value={targetId} onChange={(e) => setTargetId(e.target.value)} className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm">
                                                {products.map((p) => (
                                                    <option key={p.id} value={p.id}>{p.name} ({p.sku})</option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>
                                </motion.div>
                            )}

                            {step === 2 && (
                                <motion.div key="s2" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="max-w-xs">
                                        <label className="text-sm font-medium">Portion Count</label>
                                        <Input type="number" min="1" className="mt-1 rounded-full" value={portionCount} onChange={(e) => setPortionCount(e.target.value)} />
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        Finished yield is kept distinct from raw input ingredient quantities.
                                    </p>
                                </motion.div>
                            )}

                            {step === 3 && (
                                <motion.div key="s3" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div>
                                        <h3 className="text-sm font-semibold">Ingredients & Exact Quantities</h3>
                                        <p className="text-xs text-muted-foreground">Select existing Ingredient Master records.</p>
                                    </div>
                                    <div className="space-y-3">
                                        {rows.map((row, idx) => (
                                            <div key={idx} className="grid grid-cols-1 gap-2 rounded-2xl border p-3 sm:grid-cols-[1fr_100px_90px_auto]">
                                                <select
                                                    value={row.ingredient_id}
                                                    onChange={(e) => {
                                                        const next = [...rows];
                                                        next[idx].ingredient_id = e.target.value;
                                                        setRows(next);
                                                    }}
                                                    className="rounded-full border bg-background px-3 py-1.5 text-xs"
                                                >
                                                    {ingredients.map((i) => (
                                                        <option key={i.id} value={i.id}>{i.name} — {i.code}</option>
                                                    ))}
                                                </select>
                                                <Input
                                                    type="number"
                                                    step="0.01"
                                                    min="0.01"
                                                    value={row.quantity}
                                                    onChange={(e) => {
                                                        const next = [...rows];
                                                        next[idx].quantity = e.target.value;
                                                        setRows(next);
                                                    }}
                                                />
                                                <select
                                                    value={row.unit_code}
                                                    onChange={(e) => {
                                                        const next = [...rows];
                                                        next[idx].unit_code = e.target.value;
                                                        setRows(next);
                                                    }}
                                                    className="rounded-full border bg-background px-2 py-1.5 text-xs"
                                                >
                                                    <option value="g">g</option>
                                                    <option value="kg">kg</option>
                                                    <option value="ml">ml</option>
                                                    <option value="l">L</option>
                                                    <option value="piece">piece</option>
                                                </select>
                                                <Button type="button" size="icon" variant="ghost" onClick={() => setRows(rows.filter((_, i) => i !== idx))}>
                                                    <Trash2 className="h-4 w-4 text-destructive" />
                                                </Button>
                                            </div>
                                        ))}
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="w-full rounded-xl bg-[#E5F0D2]/60 text-[#203D24] hover:bg-[#E5F0D2] dark:bg-[#263D24]/60 dark:text-[#DCECC1]"
                                        onClick={() =>
                                            ingredients[0] &&
                                            setRows([...rows, { ingredient_id: ingredients[0].id, quantity: '100', unit_code: ingredients[0].canonical_unit }])
                                        }
                                    >
                                        <Plus className="mr-1.5 h-4 w-4" /> Add Ingredient
                                    </Button>
                                </motion.div>
                            )}

                            {step === 4 && (
                                <motion.div key="s4" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <label className="text-sm font-medium">Preparation Notes</label>
                                    <Input className="rounded-full" value={prepNotes} onChange={(e) => setPrepNotes(e.target.value)} placeholder="Shared grill/fryer notes..." />
                                </motion.div>
                            )}

                            {step === 5 && (
                                <motion.div key="s5" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                    Modifier ingredient additions, removals, and substitutions are evaluated conservatively without assuming allergen absence.
                                </motion.div>
                            )}

                            {step === 6 && (
                                <motion.div key="s6" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-2">
                                    <div className="text-sm font-semibold">14-Group Allergen Propagation Preview</div>
                                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        {(editingRecipe?.propagated_allergens ?? []).map((a) => (
                                            <div key={a.allergen_group_id} className="flex justify-between rounded-xl border p-2.5 text-xs">
                                                <span>{a.name}</span>
                                                <span className="capitalize text-muted-foreground">{a.presence.replace('_', ' ')}</span>
                                            </div>
                                        ))}
                                    </div>
                                </motion.div>
                            )}

                            {step === 7 && (
                                <motion.div key="s7" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-3 text-sm">
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Recipe Name</span><span className="font-semibold">{name || '—'}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Ingredients</span><span>{rows.length}</span></div>
                                    <div className="flex justify-between"><span className="text-muted-foreground">Lifecycle</span><span>Draft</span></div>
                                </motion.div>
                            )}
                        </AnimatePresence>
                    </div>

                    <div className="hidden border-l bg-muted/20 p-5 lg:block">
                        <div className="mb-3 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Live Recipe Preview</div>
                        <div className="space-y-3">
                            <div className="rounded-2xl bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] p-4 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                <div className="text-[11px] font-semibold uppercase opacity-80">
                                    {editingRecipe ? `Draft Version ${editingRecipe.version_number}` : 'New Draft'}
                                </div>
                                <div className="mt-1 text-base font-bold">{name || 'Recipe Name'}</div>
                                <div className="mt-1 text-lg font-bold">{rows.length} ingredient{rows.length === 1 ? '' : 's'}</div>
                            </div>
                            <div className="rounded-2xl bg-[#FEF3C7] p-4 text-[#5C3D0E] dark:bg-[#493B18] dark:text-[#FEF3C7]">
                                <div className="text-[11px] font-semibold uppercase opacity-80">Unknown Findings</div>
                                <div className="mt-1 text-2xl font-bold">{unknownCount}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    <Button type="button" variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Cancel</Button>
                    <div className="flex items-center gap-2">
                        {step > 1 && <Button type="button" variant="outline" className="rounded-full" onClick={() => setStep(step - 1)}>Previous</Button>}
                        <Button type="button" variant="outline" className="rounded-full bg-[#E5F0D2]/70 text-[#203D24]" disabled={submitting} onClick={submit}>
                            {submitting ? 'Saving...' : 'Save Draft'}
                        </Button>
                        {step < 7 && (
                            <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => setStep(step + 1)}>
                                Next →
                            </Button>
                        )}
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
