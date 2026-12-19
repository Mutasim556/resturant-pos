import { motion, AnimatePresence } from 'motion/react';
import { Pencil, ShieldAlert, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { AssessmentItem } from './AllergenAssessmentWorkspace';

interface Props {
    assessment: AssessmentItem | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onEdit: (assessment: AssessmentItem) => void;
}

const TABS = [
    { id: 'overview', label: 'Overview' },
    { id: 'matrix', label: 'Allergen Matrix' },
    { id: 'evidence', label: 'Supplier Evidence' },
] as const;

type TabId = (typeof TABS)[number]['id'];

export function AllergenAssessmentDetailsDialog({ assessment, open, onOpenChange, onEdit }: Props) {
    const [tab, setTab] = useState<TabId>('overview');

    if (!assessment) return null;

    const containsCount = assessment.declarations.filter((d) => d.presence === 'contains').length;
    const unknownCount = assessment.declarations.filter((d) => d.presence === 'unknown').length;
    const crossRiskCount = assessment.declarations.filter((d) => d.cross_contact === 'identified_risk').length;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1150px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1150px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>Allergen Assessment — {assessment.ingredient_name}</DialogTitle>
                </DialogHeader>

                <div className="flex-1 space-y-6 overflow-y-auto p-6">
                    <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] p-6 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                        <div className="flex items-center gap-4">
                            <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/50 dark:bg-black/20">
                                <ShieldCheck className="h-7 w-7" />
                            </div>
                            <div>
                                <div className="font-mono text-xs opacity-85">{assessment.ingredient_code} · v{assessment.version}</div>
                                <h2 className="mt-1 text-2xl font-bold">{assessment.ingredient_name}</h2>
                                <div className="text-xs capitalize opacity-85">{assessment.status} assessment</div>
                            </div>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <ColorfulMetricCard title="Regulated Groups" value={assessment.declarations.length} icon={ShieldCheck} variant="sage" />
                        <ColorfulMetricCard title="Contains Declared" value={containsCount} icon={ShieldAlert} variant="coral" />
                        <ColorfulMetricCard title="Unknown Presence" value={unknownCount} icon={ShieldAlert} variant="amber" />
                        <ColorfulMetricCard title="Cross-Contact Risks" value={crossRiskCount} icon={ShieldAlert} variant="violet" />
                    </div>

                    <div className="flex flex-wrap gap-2 border-b pb-2">
                        {TABS.map((t) => (
                            <button
                                key={t.id}
                                type="button"
                                onClick={() => setTab(t.id)}
                                className={`rounded-full px-4 py-1.5 text-xs font-medium transition ${
                                    tab === t.id ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'text-muted-foreground hover:bg-muted'
                                }`}
                            >
                                {t.label}
                            </button>
                        ))}
                    </div>

                    <AnimatePresence mode="wait">
                        {tab === 'overview' && (
                            <motion.div key="ov" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-2 rounded-2xl border p-4 text-sm">
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Ingredient</span><span className="font-semibold">{assessment.ingredient_name}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Supplier</span><span>{assessment.supplier_name || 'Not linked'}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Status</span><span className="capitalize">{assessment.status}</span></div>
                            </motion.div>
                        )}
                        {tab === 'matrix' && (
                            <motion.div key="mx" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                {assessment.declarations.map((d) => (
                                    <div key={d.id} className="flex items-center justify-between rounded-xl border p-2.5 text-xs">
                                        <span className="font-medium">{d.group_name}</span>
                                        <span className="capitalize text-muted-foreground">{d.presence.replace('_', ' ')} · {d.cross_contact.replace('_', ' ')}</span>
                                    </div>
                                ))}
                            </motion.div>
                        )}
                        {tab === 'evidence' && (
                            <motion.div key="ev" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border p-4 text-sm">
                                {assessment.notes || 'No supporting evidence notes recorded.'}
                            </motion.div>
                        )}
                    </AnimatePresence>
                </div>

                <div className="flex items-center justify-end gap-2 border-t bg-background px-6 py-3.5">
                    <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => { onOpenChange(false); onEdit(assessment); }}>
                        <Pencil className="mr-1.5 h-4 w-4" /> Edit Draft
                    </Button>
                    <Button variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Close</Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
