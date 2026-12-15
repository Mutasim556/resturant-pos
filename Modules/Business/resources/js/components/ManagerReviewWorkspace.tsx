import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export interface ReviewItem {
    id: string;
    recipe_id: string;
    recipe_name: string;
    version_number: number;
    status: string;
    blocking_reasons: string[];
    decision_notes: string | null;
    reviewed_at: string | null;
    propagated_allergens: Array<{
        allergen_group_id: string;
        name: string;
        presence: string;
        cross_contact: string;
    }>;
}

interface Props {
    review: ReviewItem | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}

export function ManagerReviewWorkspace({ review, open, onOpenChange }: Props) {
    const [tab, setTab] = useState<'matrix' | 'checklist' | 'decision'>('matrix');
    const [decisionNotes, setDecisionNotes] = useState('');
    const [errorMsg, setErrorMsg] = useState<string | null>(null);
    const [submitting, setSubmitting] = useState(false);

    if (!review) return null;

    const hasBlockers = review.blocking_reasons.length > 0;

    const sendDecision = (decision: 'approved' | 'changes_requested' | 'rejected') => {
        setSubmitting(true);
        setErrorMsg(null);
        router.post(
            `/restaurant/food-safety/approvals/${review.id}/decide`,
            { decision, decision_notes: decisionNotes || null },
            {
                onError: (errs) => setErrorMsg((errs as Record<string, string>).approval ?? 'Cannot approve.'),
                onSuccess: () => onOpenChange(false),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1220px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1220px]">
                <DialogHeader className="border-b bg-[#24432B] px-6 py-4 text-white dark:bg-[#1A2E1E]">
                    <DialogTitle className="text-white">Manager Review — {review.recipe_name} (v{review.version_number})</DialogTitle>
                    <p className="text-xs capitalize text-white/80">Status: {review.status.replace('_', ' ')}</p>
                </DialogHeader>

                <div className="flex-1 space-y-4 overflow-y-auto p-6 text-sm">
                    {errorMsg && (
                        <div className="rounded-xl border border-destructive/40 bg-destructive/10 p-3 text-xs text-destructive">
                            {errorMsg}
                        </div>
                    )}

                    {hasBlockers && (
                        <div className="rounded-2xl border border-amber-500/40 bg-amber-500/10 p-4 text-xs text-amber-800 dark:text-amber-300">
                            <div className="font-semibold">Publication Blockers Detected (Approval Disabled):</div>
                            {review.blocking_reasons.map((b, i) => <div key={i}>• {b}</div>)}
                        </div>
                    )}

                    <div className="flex flex-wrap gap-2 border-b pb-2">
                        {[
                            { id: 'matrix', label: 'Allergen Matrix (14 Groups)' },
                            { id: 'checklist', label: 'Human Review Checklist' },
                            { id: 'decision', label: 'Decision Notes' },
                        ].map((t) => (
                            <button
                                key={t.id}
                                type="button"
                                onClick={() => setTab(t.id as 'matrix' | 'checklist' | 'decision')}
                                className={`rounded-full px-4 py-1.5 text-xs font-medium ${
                                    tab === t.id ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'text-muted-foreground hover:bg-muted'
                                }`}
                            >
                                {t.label}
                            </button>
                        ))}
                    </div>

                    {tab === 'matrix' && (
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            {review.propagated_allergens.map((a) => (
                                <div key={a.allergen_group_id} className="flex items-center justify-between rounded-xl border p-2.5 text-xs">
                                    <span className="font-medium">{a.name}</span>
                                    <span className="capitalize text-muted-foreground">{a.presence.replace('_', ' ')}</span>
                                </div>
                            ))}
                        </div>
                    )}

                    {tab === 'checklist' && (
                        <div className="space-y-2 rounded-2xl border p-4 text-xs">
                            <label className="flex items-center gap-2"><input type="checkbox" /> Recipe composition & quantities inspected</label>
                            <label className="flex items-center gap-2"><input type="checkbox" /> Supplier specification applicability inspected</label>
                            <label className="flex items-center gap-2"><input type="checkbox" /> All 14 regulated allergen groups inspected</label>
                            <label className="flex items-center gap-2"><input type="checkbox" /> Cross-contact & preparation context inspected</label>
                        </div>
                    )}

                    {tab === 'decision' && (
                        <div>
                            <label className="font-medium">Decision Notes</label>
                            <Input className="mt-1 rounded-full" value={decisionNotes} onChange={(e) => setDecisionNotes(e.target.value)} placeholder="Reason for approval, changes requested, or rejection..." />
                        </div>
                    )}
                </div>

                <div className="flex flex-wrap justify-between gap-2 border-t bg-background px-6 py-3.5">
                    <Button variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Close</Button>
                    <div className="flex gap-2">
                        <Button variant="outline" className="rounded-full" disabled={submitting} onClick={() => sendDecision('changes_requested')}>Request Changes</Button>
                        <Button variant="destructive" className="rounded-full" disabled={submitting} onClick={() => sendDecision('rejected')}>Reject</Button>
                        <Button
                            className="rounded-full bg-[#24432B] text-white disabled:opacity-50 dark:bg-[#CADFA4] dark:text-[#203324]"
                            disabled={submitting || hasBlockers}
                            title={hasBlockers ? 'Resolve all publication blockers before approving' : 'Approve allergen information'}
                            onClick={() => sendDecision('approved')}
                        >
                            Approve Information
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
