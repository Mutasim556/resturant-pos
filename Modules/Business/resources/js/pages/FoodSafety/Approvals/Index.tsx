import { Head, router } from '@inertiajs/react';
import { motion } from 'motion/react';
import { AlertTriangle, CheckCircle2, ClipboardList, Eye, Plus, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { ReviewSubmissionWorkspace } from '../../../components/ReviewSubmissionWorkspace';
import { ManagerReviewWorkspace, type ReviewItem } from '../../../components/ManagerReviewWorkspace';

interface AlertItem {
    id: string;
    recipe_name: string;
    trigger_reason: string;
    severity: string;
    is_acknowledged: boolean;
    created_at: string | null;
}

interface Props {
    reviews: ReviewItem[];
    recipes: Array<{ id: string; name: string; target_type: string }>;
    alerts: AlertItem[];
    metrics: {
        pending_review: number;
        approved: number;
        blocked: number;
        alerts_count: number;
    };
}

export default function AllergenApprovalsIndex({ reviews, recipes, alerts, metrics }: Props) {
    const [tab, setTab] = useState<'reviews' | 'alerts' | 'handover'>('reviews');
    const [submitOpen, setSubmitOpen] = useState(false);
    const [activeReview, setActiveReview] = useState<ReviewItem | null>(null);

    return (
        <>
            <Head title="Allergen Approvals" />
            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Allergen Approvals & Presentation</h1>
                        <p className="text-sm text-muted-foreground">
                            Manager review gate, unknown-state publication block, food safety alerts, and distance-sale handover preview.
                        </p>
                    </div>
                    <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => setSubmitOpen(true)}>
                        <Plus className="mr-1.5 h-4 w-4" /> Submit for Review
                    </Button>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Pending Review" value={metrics.pending_review} icon={ClipboardList} variant="amber" />
                    <ColorfulMetricCard title="Approved Information" value={metrics.approved} icon={CheckCircle2} variant="emerald" />
                    <ColorfulMetricCard title="Publication Blocked" value={metrics.blocked} icon={ShieldAlert} variant="coral" />
                    <ColorfulMetricCard title="Food Safety Alerts" value={metrics.alerts_count} icon={AlertTriangle} variant="violet" />
                </div>

                <div className="flex flex-wrap gap-2 border-b pb-2">
                    {[
                        { id: 'reviews', label: `Review Requests (${reviews.length})` },
                        { id: 'alerts', label: `Food Safety Alerts (${alerts.length})` },
                        { id: 'handover', label: 'Customer & Kitchen Handover Preview' },
                    ].map((t) => (
                        <button
                            key={t.id}
                            type="button"
                            onClick={() => setTab(t.id as 'reviews' | 'alerts' | 'handover')}
                            className={`rounded-full px-4 py-1.5 text-xs font-medium transition ${
                                tab === t.id ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'text-muted-foreground hover:bg-muted'
                            }`}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>

                {tab === 'reviews' && (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {reviews.length === 0 ? (
                            <div className="col-span-full rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                                No allergen review requests submitted yet.
                            </div>
                        ) : (
                            reviews.map((r) => (
                                <motion.div key={r.id} whileHover={{ y: -2 }} className="flex flex-col overflow-hidden rounded-2xl border bg-card shadow-sm">
                                    <div className="flex items-center justify-between bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] px-5 py-4 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                        <div>
                                            <div className="text-xs opacity-80">Recipe v{r.version_number}</div>
                                            <div className="text-base font-bold">{r.recipe_name}</div>
                                        </div>
                                        <span className="rounded-full bg-white/70 px-2.5 py-0.5 text-xs font-medium capitalize dark:bg-black/25">
                                            {r.status.replace('_', ' ')}
                                        </span>
                                    </div>
                                    <div className="flex-1 space-y-2.5 p-4 text-xs">
                                        {r.blocking_reasons.length > 0 && (
                                            <div className="rounded-xl bg-destructive/10 p-2.5 text-destructive">
                                                {r.blocking_reasons[0]}
                                            </div>
                                        )}
                                        <div className="flex items-center gap-2 border-t pt-3">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                className="flex-1 rounded-xl"
                                                onClick={() => setActiveReview(r)}
                                            >
                                                <Eye className="mr-1.5 h-3.5 w-3.5" /> Manager Review
                                            </Button>
                                        </div>
                                    </div>
                                </motion.div>
                            ))
                        )}
                    </div>
                )}

                {tab === 'alerts' && (
                    <div className="space-y-2">
                        {alerts.length === 0 ? (
                            <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                                No active food safety alerts.
                            </div>
                        ) : (
                            alerts.map((a) => (
                                <div key={a.id} className="flex items-center justify-between rounded-2xl border p-4 text-sm">
                                    <div>
                                        <div className="font-semibold">{a.recipe_name}</div>
                                        <div className="text-xs text-muted-foreground">{a.trigger_reason}</div>
                                    </div>
                                    {!a.is_acknowledged && (
                                        <Button size="sm" variant="outline" className="rounded-full" onClick={() => router.post(`/restaurant/food-safety/alerts/${a.id}/acknowledge`)}>
                                            Acknowledge
                                        </Button>
                                    )}
                                </div>
                            ))
                        )}
                    </div>
                )}

                {tab === 'handover' && (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div className="rounded-2xl border p-5 text-sm">
                            <div className="font-bold">Customer & Distance-Sale Handover Contract</div>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Pre-purchase and delivery handover payloads include approved allergen declarations, specific cereal/nut subtypes, and information version. Unapproved or unknown items are blocked from online sale.
                            </p>
                        </div>
                        <div className="rounded-2xl border p-5 text-sm">
                            <div className="font-bold">Kitchen Allergy Warning Contract</div>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Distinguishes customer-declared allergies (e.g. Milk Allergy) from preference removals (e.g. No Cheese) and displays cross-contact risks.
                            </p>
                        </div>
                    </div>
                )}
            </div>

            <ReviewSubmissionWorkspace
                open={submitOpen}
                onOpenChange={setSubmitOpen}
                recipes={recipes}
            />

            <ManagerReviewWorkspace
                review={activeReview}
                open={!!activeReview}
                onOpenChange={(open) => !open && setActiveReview(null)}
            />
        </>
    );
}
