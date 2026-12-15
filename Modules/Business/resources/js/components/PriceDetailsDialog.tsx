import { motion, AnimatePresence } from 'motion/react';
import { Pencil, Tags, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { PriceEntryItem } from './PriceFormWorkspace';

interface Props {
    entry: PriceEntryItem | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onEdit: (entry: PriceEntryItem) => void;
    onWithdraw: (entry: PriceEntryItem) => void;
}

const TABS = [
    { id: 'overview', label: 'Overview' },
    { id: 'schedule', label: 'Effective Schedule' },
    { id: 'resolution', label: 'Price Resolution' },
] as const;

type TabId = (typeof TABS)[number]['id'];

export function PriceDetailsDialog({ entry, open, onOpenChange, onEdit, onWithdraw }: Props) {
    const [tab, setTab] = useState<TabId>('overview');

    if (!entry) return null;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1150px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1150px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>Price Override — {entry.target_name}</DialogTitle>
                </DialogHeader>

                <div className="flex-1 space-y-6 overflow-y-auto p-6">
                    <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] p-6 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                        <div className="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full border border-white/30 bg-white/10" />
                        <div className="relative flex flex-wrap items-center justify-between gap-4">
                            <div className="flex items-center gap-4">
                                <div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/50 dark:bg-black/20">
                                    <Tags className="h-8 w-8" />
                                </div>
                                <div>
                                    <div className="text-xs font-medium uppercase opacity-85">
                                        {entry.target_type.replace('_', ' ')} · {entry.branch_name}
                                    </div>
                                    <h2 className="mt-1 text-2xl font-bold">{entry.target_name}</h2>
                                    <div className="mt-1 text-lg font-bold">£{(entry.price_pence / 100).toFixed(2)}</div>
                                </div>
                            </div>
                            {entry.status !== 'withdrawn' && (
                                <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => { onOpenChange(false); onEdit(entry); }}>
                                    <Pencil className="mr-1.5 h-4 w-4" /> Edit Price
                                </Button>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <ColorfulMetricCard title="Configured Price (p)" value={entry.price_pence} icon={Tags} variant="sage" />
                        <ColorfulMetricCard title="Price Version" value={entry.version} icon={Tags} variant="violet" />
                        <ColorfulMetricCard title="Currency" value={0} icon={Tags} variant="blue" subtitle={entry.currency_code} />
                        <ColorfulMetricCard title="Status" value={0} icon={Tags} variant="amber" subtitle={entry.status} />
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
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Branch</span><span>{entry.branch_name}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Channel</span><span>{[entry.order_origin, entry.fulfilment_method].filter(Boolean).join(' · ') || 'All Channels'}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Reason</span><span>{entry.reason || '—'}</span></div>
                            </motion.div>
                        )}
                        {tab === 'schedule' && (
                            <motion.div key="sc" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-2 rounded-2xl border p-4 text-sm">
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Effective From</span><span>{entry.effective_from || 'Immediate'}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Effective Until</span><span>{entry.effective_until || 'No end date'}</span></div>
                            </motion.div>
                        )}
                        {tab === 'resolution' && (
                            <motion.div key="rs" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border p-4 text-sm">
                                Deterministic precedence: <strong>Branch + Channel → Channel-wide → Branch-wide → Catalogue Base Price</strong>.
                            </motion.div>
                        )}
                    </AnimatePresence>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    {entry.status !== 'withdrawn' ? (
                        <Button variant="outline" className="rounded-full border-destructive/40 text-destructive" onClick={() => { onOpenChange(false); onWithdraw(entry); }}>
                            <Trash2 className="mr-1.5 h-4 w-4" /> Withdraw
                        </Button>
                    ) : <div />}
                    <Button variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Close</Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
