import { router } from '@inertiajs/react';
import { motion, AnimatePresence } from 'motion/react';
import { Check } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export interface AllergenGroupItem {
    id: string;
    code: string;
    name: string;
    subtypes: string[] | null;
    sort_order: number;
    is_protected: boolean;
}

export interface IngredientOption {
    id: string;
    name: string;
    code: string;
    specifications: Array<{ id: string; supplier_name: string; spec_version: number }>;
}

export interface DeclarationItem {
    id: string;
    allergen_group_id: string;
    group_code: string;
    group_name: string;
    presence: 'contains' | 'absence_claimed' | 'verified_absence' | 'unknown';
    cross_contact: 'identified_risk' | 'no_risk_identified' | 'unknown';
    evidence_status: string;
    source_wording?: string | null;
    page_reference?: string | null;
}

export interface AssessmentItem {
    id: string;
    ingredient_id: string;
    ingredient_name: string;
    ingredient_code: string;
    specification_id?: string | null;
    supplier_name: string | null;
    status: string;
    version: number;
    notes?: string | null;
    declarations: DeclarationItem[];
}

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    groups: AllergenGroupItem[];
    ingredients: IngredientOption[];
    editingAssessment: AssessmentItem | null;
}

const STEPS = [
    { id: 1, label: 'Select Ingredient' },
    { id: 2, label: 'Supplier Specification' },
    { id: 3, label: 'Allergen Declarations' },
    { id: 4, label: 'Supporting Evidence' },
    { id: 5, label: 'Review & Save' },
];

export function AllergenAssessmentWorkspace({
    open,
    onOpenChange,
    groups,
    ingredients,
    editingAssessment,
}: Props) {
    const [step, setStep] = useState(1);
    const [ingredientId, setIngredientId] = useState('');
    const [specificationId, setSpecificationId] = useState('');
    const [notes, setNotes] = useState('');
    const [declFilter, setDeclFilter] = useState<'all' | 'unknown' | 'recorded'>('all');
    const [declarations, setDeclarations] = useState<Record<string, { presence: string; cross_contact: string; source_wording: string; page_reference: string }>>({});
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        if (!open) return;
        setStep(1);
        setDeclFilter('all');
        if (editingAssessment) {
            setIngredientId(editingAssessment.ingredient_id);
            setSpecificationId(editingAssessment.specification_id ?? '');
            setNotes(editingAssessment.notes ?? '');
            const map: Record<string, { presence: string; cross_contact: string; source_wording: string; page_reference: string }> = {};
            for (const g of groups) {
                const existing = editingAssessment.declarations.find((d) => d.allergen_group_id === g.id);
                map[g.id] = {
                    presence: existing?.presence ?? 'unknown',
                    cross_contact: existing?.cross_contact ?? 'unknown',
                    source_wording: existing?.source_wording ?? '',
                    page_reference: existing?.page_reference ?? '',
                };
            }
            setDeclarations(map);
        } else {
            setIngredientId(ingredients[0]?.id ?? '');
            setSpecificationId(ingredients[0]?.specifications[0]?.id ?? '');
            setNotes('');
            const map: Record<string, { presence: string; cross_contact: string; source_wording: string; page_reference: string }> = {};
            for (const g of groups) {
                map[g.id] = { presence: 'unknown', cross_contact: 'unknown', source_wording: '', page_reference: '' };
            }
            setDeclarations(map);
        }
    }, [open, editingAssessment, groups, ingredients]);

    const selectedIngredient = ingredients.find((i) => i.id === ingredientId);
    const declValues = Object.values(declarations);
    const containsCount = declValues.filter((d) => d.presence === 'contains').length;
    const unknownPresenceCount = declValues.filter((d) => d.presence === 'unknown').length;
    const crossRiskCount = declValues.filter((d) => d.cross_contact === 'identified_risk').length;
    const unknownCrossCount = declValues.filter((d) => d.cross_contact === 'unknown').length;

    const filteredGroups = groups.filter((g) => {
        const d = declarations[g.id];
        if (declFilter === 'unknown') return (d?.presence ?? 'unknown') === 'unknown';
        if (declFilter === 'recorded') return (d?.presence ?? 'unknown') !== 'unknown';
        return true;
    });

    const submit = () => {
        setSubmitting(true);
        router.post(
            '/restaurant/food-safety/assessments',
            {
                ingredient_id: ingredientId,
                specification_id: specificationId || null,
                status: 'draft',
                notes: notes || null,
                declarations: groups.map((g) => ({
                    allergen_group_id: g.id,
                    presence: declarations[g.id]?.presence ?? 'unknown',
                    cross_contact: declarations[g.id]?.cross_contact ?? 'unknown',
                    source_wording: declarations[g.id]?.source_wording || null,
                    page_reference: declarations[g.id]?.page_reference || null,
                })),
            },
            {
                onSuccess: () => onOpenChange(false),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1220px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1220px]">
                <DialogHeader className="border-b bg-[#24432B] px-6 py-4 text-white dark:bg-[#1A2E1E]">
                    <DialogTitle className="text-white">
                        {editingAssessment ? `Edit Assessment — ${editingAssessment.ingredient_name}` : 'New Ingredient Allergen Assessment'}
                    </DialogTitle>
                    <p className="text-xs text-white/80">14 Regulated UK Allergen Groups · Independent Presence & Cross-Contact</p>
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
                            {step === 1 && (
                                <motion.div key="s1" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <label className="text-sm font-medium">Ingredient Master Record</label>
                                    <select
                                        disabled={!!editingAssessment}
                                        value={ingredientId}
                                        onChange={(e) => {
                                            setIngredientId(e.target.value);
                                            const ing = ingredients.find((i) => i.id === e.target.value);
                                            setSpecificationId(ing?.specifications[0]?.id ?? '');
                                        }}
                                        className="w-full rounded-full border bg-background px-3 py-2 text-sm"
                                    >
                                        {ingredients.map((i) => (
                                            <option key={i.id} value={i.id}>{i.name} ({i.code})</option>
                                        ))}
                                    </select>
                                </motion.div>
                            )}

                            {step === 2 && (
                                <motion.div key="s2" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <label className="text-sm font-medium">Supplier Specification Version</label>
                                    <select value={specificationId} onChange={(e) => setSpecificationId(e.target.value)} className="w-full rounded-full border bg-background px-3 py-2 text-sm">
                                        <option value="">No specification selected (Unknown)</option>
                                        {(selectedIngredient?.specifications ?? []).map((sp) => (
                                            <option key={sp.id} value={sp.id}>{sp.supplier_name} — v{sp.spec_version}</option>
                                        ))}
                                    </select>
                                    {!specificationId && (
                                        <div className="rounded-2xl bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-300">
                                            Missing supplier specification: declarations cannot be marked as verified absence without supporting evidence.
                                        </div>
                                    )}
                                </motion.div>
                            )}

                            {step === 3 && (
                                <motion.div key="s3" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-3">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="text-sm font-semibold">14 Regulated Allergen Groups</span>
                                        <div className="flex gap-1">
                                            {(['all', 'unknown', 'recorded'] as const).map((f) => (
                                                <button
                                                    key={f}
                                                    type="button"
                                                    onClick={() => setDeclFilter(f)}
                                                    className={`rounded-full px-3 py-1 text-xs capitalize ${
                                                        declFilter === f ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'bg-muted text-muted-foreground'
                                                    }`}
                                                >
                                                    {f}
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                    {filteredGroups.map((g) => (
                                        <div key={g.id} className="grid grid-cols-1 gap-2 rounded-2xl border p-3 sm:grid-cols-[1fr_170px_170px]">
                                            <div>
                                                <div className="text-xs font-semibold">{g.name}</div>
                                                {g.subtypes && <div className="text-[10px] text-muted-foreground">{g.subtypes.join(', ')}</div>}
                                            </div>
                                            <select
                                                value={declarations[g.id]?.presence ?? 'unknown'}
                                                onChange={(e) =>
                                                    setDeclarations((prev) => ({
                                                        ...prev,
                                                        [g.id]: { ...prev[g.id], presence: e.target.value },
                                                    }))
                                                }
                                                className="rounded-full border bg-background px-2.5 py-1 text-xs"
                                            >
                                                <option value="unknown">Presence: Unknown</option>
                                                <option value="contains">Contains</option>
                                                <option value="absence_claimed">Absence Claimed</option>
                                            </select>
                                            <select
                                                value={declarations[g.id]?.cross_contact ?? 'unknown'}
                                                onChange={(e) =>
                                                    setDeclarations((prev) => ({
                                                        ...prev,
                                                        [g.id]: { ...prev[g.id], cross_contact: e.target.value },
                                                    }))
                                                }
                                                className="rounded-full border bg-background px-2.5 py-1 text-xs"
                                            >
                                                <option value="unknown">Cross-Contact: Unknown</option>
                                                <option value="identified_risk">Identified Risk</option>
                                                <option value="no_risk_identified">No Risk Identified</option>
                                            </select>
                                        </div>
                                    ))}
                                </motion.div>
                            )}

                            {step === 4 && (
                                <motion.div key="s4" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <label className="text-sm font-medium">Assessment Notes & Evidence Limitations</label>
                                    <Input className="rounded-full" value={notes} onChange={(e) => setNotes(e.target.value)} placeholder="Page references, supplier wording, or limitations..." />
                                </motion.div>
                            )}

                            {step === 5 && (
                                <motion.div key="s5" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-3 text-sm">
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Ingredient</span><span className="font-semibold">{selectedIngredient?.name ?? '—'}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Contains Declared</span><span>{containsCount}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Unknown Presence</span><span>{unknownPresenceCount}</span></div>
                                    <div className="flex justify-between"><span className="text-muted-foreground">Cross-Contact Risks</span><span>{crossRiskCount}</span></div>
                                </motion.div>
                            )}
                    </div>

                    <div className="hidden border-l bg-muted/20 p-5 lg:block">
                        <div className="mb-3 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Live Assessment Summary</div>
                        <div className="space-y-2.5 text-xs">
                            <div className="rounded-2xl bg-[#E5F0D2] p-3 text-[#203D24] dark:bg-[#263D24] dark:text-[#DCECC1]">
                                <div className="font-semibold">{selectedIngredient?.name ?? 'Ingredient'}</div>
                                <div className="opacity-80">{selectedIngredient?.code}</div>
                            </div>
                            <div className="rounded-2xl bg-destructive/10 p-3 text-destructive">
                                <div className="font-bold text-base">{containsCount}</div>
                                <div>Contains Declared</div>
                            </div>
                            <div className="rounded-2xl bg-amber-500/10 p-3 text-amber-800 dark:text-amber-300">
                                <div className="font-bold text-base">{unknownPresenceCount}</div>
                                <div>Presence Unknown</div>
                            </div>
                            <div className="rounded-2xl bg-violet-500/10 p-3 text-violet-800 dark:text-violet-300">
                                <div className="font-bold text-base">{crossRiskCount} / {unknownCrossCount}</div>
                                <div>Cross-Contact Risk / Unknown</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    <Button type="button" variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Cancel</Button>
                    <div className="flex items-center gap-2">
                        {step > 1 && <Button type="button" variant="outline" className="rounded-full" onClick={() => setStep(step - 1)}>Previous</Button>}
                        {step < 5 ? (
                            <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => setStep(step + 1)}>Next →</Button>
                        ) : (
                            <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" disabled={submitting} onClick={submit}>
                                {submitting ? 'Saving...' : 'Save Draft Assessment'}
                            </Button>
                        )}
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
