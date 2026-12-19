import { router } from '@inertiajs/react';
import { Check, ShieldAlert } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';

interface RecipeChoice {
    id: string;
    name: string;
    target_type: string;
}

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    recipes: RecipeChoice[];
}

const STEPS = [
    { id: 1, label: 'Select Target' },
    { id: 2, label: 'Ingredients & Components' },
    { id: 3, label: 'Allergen Findings' },
    { id: 4, label: 'Supporting Evidence' },
    { id: 5, label: 'Preparation & Coverage' },
    { id: 6, label: 'Review & Submit' },
];

export function ReviewSubmissionWorkspace({ open, onOpenChange, recipes }: Props) {
    const [step, setStep] = useState(1);
    const [recipeId, setRecipeId] = useState(recipes[0]?.id ?? '');
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        if (open) {
            setStep(1);
            setRecipeId(recipes[0]?.id ?? '');
        }
    }, [open, recipes]);

    const selected = recipes.find((r) => r.id === recipeId);

    const submit = () => {
        setSubmitting(true);
        router.post(
            '/restaurant/food-safety/approvals/submit',
            { recipe_id: recipeId },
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
                    <DialogTitle className="text-white">Submit Recipe for Allergen Review</DialogTitle>
                    <p className="text-xs text-white/80">Pre-submission dependency & evidence inspection</p>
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

                    <div className="overflow-y-auto p-6 text-sm">
                        {step === 1 && (
                            <div className="space-y-4">
                                <label className="font-medium">Preparation Target / Recipe</label>
                                <select value={recipeId} onChange={(e) => setRecipeId(e.target.value)} className="w-full rounded-full border bg-background px-3 py-2">
                                    {recipes.map((r) => (
                                        <option key={r.id} value={r.id}>{r.name} ({r.target_type})</option>
                                    ))}
                                </select>
                            </div>
                        )}
                        {step === 2 && <div className="rounded-2xl border p-4 text-muted-foreground">Configured ingredient quantities and supplier specification versions will be inspected by the reviewer.</div>}
                        {step === 3 && <div className="rounded-2xl border p-4 text-muted-foreground">All 14 UK regulated allergen groups are evaluated conservatively. Any Unknown declarations will block final approval.</div>}
                        {step === 4 && <div className="rounded-2xl border p-4 text-muted-foreground">Supporting supplier specification documents and page references are linked from Ingredient Master.</div>}
                        {step === 5 && <div className="rounded-2xl border p-4 text-muted-foreground">Preparation cross-contact risks and customisation coverage are reviewed independently.</div>}
                        {step === 6 && (
                            <div className="space-y-3">
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Target</span><span className="font-semibold">{selected?.name ?? '—'}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Submission State</span><span>Pending Manager Review</span></div>
                            </div>
                        )}
                    </div>

                    <div className="hidden border-l bg-muted/20 p-5 lg:block">
                        <div className="mb-3 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Live Review Summary</div>
                        <div className="space-y-2.5 text-xs">
                            <div className="rounded-2xl bg-[#E5F0D2] p-3 text-[#203D24] dark:bg-[#263D24] dark:text-[#DCECC1]">
                                <div className="font-semibold">{selected?.name ?? 'Recipe'}</div>
                                <div className="capitalize opacity-80">{selected?.target_type}</div>
                            </div>
                            <div className="flex items-start gap-2 rounded-2xl bg-amber-500/10 p-3 text-amber-800 dark:text-amber-300">
                                <ShieldAlert className="mt-0.5 h-4 w-4 shrink-0" />
                                <span>Submitting for review does not approve or publish allergen information.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    <Button type="button" variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Cancel</Button>
                    <div className="flex items-center gap-2">
                        {step > 1 && <Button type="button" variant="outline" className="rounded-full" onClick={() => setStep(step - 1)}>Previous</Button>}
                        {step < 6 ? (
                            <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => setStep(step + 1)}>Next →</Button>
                        ) : (
                            <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" disabled={submitting || !recipeId} onClick={submit}>
                                {submitting ? 'Submitting...' : 'Submit for Review'}
                            </Button>
                        )}
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
