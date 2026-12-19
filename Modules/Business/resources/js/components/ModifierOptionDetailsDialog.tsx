import { motion, AnimatePresence } from 'motion/react';
import { Pencil, SlidersHorizontal, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { ModifierOptionRecord } from './ModifierOptionFormWorkspace';

interface Props {
    option: ModifierOptionRecord | null;
    allOptions: ModifierOptionRecord[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onEdit: (option: ModifierOptionRecord) => void;
    onDelete: (option: ModifierOptionRecord) => void;
}

const TABS = [
    { id: 'overview', label: 'Overview' },
    { id: 'pricing', label: 'Pricing & Quantities' },
    { id: 'overrides', label: 'Overrides' },
    { id: 'exclusions', label: 'Exclusions' },
    { id: 'display', label: 'Appearance & Display' },
] as const;

type TabId = (typeof TABS)[number]['id'];

export function ModifierOptionDetailsDialog({ option, allOptions, open, onOpenChange, onEdit, onDelete }: Props) {
    const [tab, setTab] = useState<TabId>('overview');

    if (!option) return null;

    const priceLabel = option.price_pence === 0 ? 'Free (£0.00)' : `+£${(option.price_pence / 100).toFixed(2)}`;
    const excludedOptions = allOptions.filter((o) => option.excluded_option_ids.includes(o.id));

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1150px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1150px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>Modifier Option — {option.name}</DialogTitle>
                </DialogHeader>

                <div className="flex-1 space-y-6 overflow-y-auto p-6">
                    <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] p-6 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                        <div className="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full border border-white/30 bg-white/10" />
                        <div className="relative flex flex-wrap items-center justify-between gap-4">
                            <div className="flex items-center gap-4">
                                {option.image_url ? (
                                    <img src={option.image_url} alt={option.name} className="h-16 w-16 rounded-2xl object-cover" />
                                ) : (
                                    <div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/50 dark:bg-black/20">
                                        <SlidersHorizontal className="h-8 w-8" />
                                    </div>
                                )}
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 text-xs font-medium opacity-85">
                                        <span className="rounded-full bg-white/50 px-2.5 py-0.5 dark:bg-black/20">{option.modifier_group_name}</span>
                                        <span className="font-mono">{option.code}</span>
                                        <span className="capitalize">· {option.classification.replace('_', ' ')}</span>
                                    </div>
                                    <h2 className="mt-1 text-2xl font-bold">{option.name}</h2>
                                    <div className="mt-1 text-lg font-bold">{priceLabel}</div>
                                </div>
                            </div>
                            {option.status !== 'archived' && (
                                <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => { onOpenChange(false); onEdit(option); }}>
                                    <Pencil className="mr-1.5 h-4 w-4" /> Edit Option
                                </Button>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <ColorfulMetricCard title="Additional Price (p)" value={option.price_pence} icon={SlidersHorizontal} variant="sage" />
                        <ColorfulMetricCard title="Max Quantity" value={option.max_quantity} icon={SlidersHorizontal} variant="blue" />
                        <ColorfulMetricCard title="Overrides" value={option.overrides.length} icon={SlidersHorizontal} variant="amber" />
                        <ColorfulMetricCard title="Exclusions" value={excludedOptions.length} icon={SlidersHorizontal} variant="violet" />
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
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Customer Name</span><span>{option.customer_name || option.name}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Kitchen Label</span><span>{option.kitchen_label || option.name}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Availability</span><span>{option.is_available ? 'Available' : 'Unavailable'}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Lifecycle</span><span className="capitalize">{option.status}</span></div>
                            </motion.div>
                        )}
                        {tab === 'pricing' && (
                            <motion.div key="pr" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-2 rounded-2xl border p-4 text-sm">
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Base Additional Price</span><span className="font-semibold">{priceLabel} ({option.price_pence}p)</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Max Quantity</span><span>{option.max_quantity}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Default Selection</span><span>{option.is_default ? `Yes (Qty ${option.default_quantity})` : 'No'}</span></div>
                            </motion.div>
                        )}
                        {tab === 'overrides' && (
                            <motion.div key="ov2" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-2">
                                {option.overrides.length === 0 ? (
                                    <div className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">No product or variant overrides configured.</div>
                                ) : (
                                    option.overrides.map((ov, i) => (
                                        <div key={i} className="flex items-center justify-between rounded-2xl border p-3 text-sm">
                                            <div>
                                                <div className="font-semibold">{ov.product_name}</div>
                                                <div className="text-xs text-muted-foreground">{ov.variant_name ? `Variant: ${ov.variant_name}` : 'All variants (Product-level)'}</div>
                                            </div>
                                            <div className="text-right">
                                                <div className="font-semibold">{ov.price_pence_override !== null ? `£${(ov.price_pence_override / 100).toFixed(2)}` : 'Inherit'}</div>
                                                <div className="text-xs text-muted-foreground">{ov.is_available_override === null ? 'Inherit availability' : ov.is_available_override ? 'Available' : 'Disabled'}</div>
                                            </div>
                                        </div>
                                    ))
                                )}
                            </motion.div>
                        )}
                        {tab === 'exclusions' && (
                            <motion.div key="ex" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-2">
                                {excludedOptions.length === 0 ? (
                                    <div className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">No mutual exclusions configured.</div>
                                ) : (
                                    excludedOptions.map((ex) => (
                                        <div key={ex.id} className="flex items-center justify-between rounded-2xl border p-3 text-sm">
                                            <span className="font-semibold">{ex.name}</span>
                                            <span className="text-xs text-muted-foreground">{ex.modifier_group_name}</span>
                                        </div>
                                    ))
                                )}
                            </motion.div>
                        )}
                        {tab === 'display' && (
                            <motion.div key="dp" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-2 rounded-2xl border p-4 text-sm">
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Show on Customer Receipt</span><span>{option.show_on_receipt ? 'Yes' : 'No'}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Show on Kitchen Ticket</span><span>{option.show_on_kitchen ? 'Yes' : 'No'}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Display Order</span><span>{option.sort_order}</span></div>
                            </motion.div>
                        )}
                    </AnimatePresence>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    {option.status !== 'archived' ? (
                        <Button variant="outline" className="rounded-full border-destructive/40 text-destructive" onClick={() => { onOpenChange(false); onDelete(option); }}>
                            <Trash2 className="mr-1.5 h-4 w-4" /> Delete
                        </Button>
                    ) : <div />}
                    <Button variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Close</Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
