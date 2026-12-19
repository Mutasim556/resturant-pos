import { motion, AnimatePresence } from 'motion/react';
import { Package, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { ComboRecord } from './ComboFormWorkspace';

interface Props {
    combo: ComboRecord | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onEdit: (combo: ComboRecord) => void;
    onDelete: (combo: ComboRecord) => void;
}

const TABS = [
    { id: 'overview', label: 'Overview' },
    { id: 'serving', label: 'Serving Sizes' },
    { id: 'groups', label: 'Component Groups' },
    { id: 'assignments', label: 'Meal Upgrade Assignments' },
] as const;

type TabId = (typeof TABS)[number]['id'];

export function ComboDetailsDialog({ combo, open, onOpenChange, onEdit, onDelete }: Props) {
    const [tab, setTab] = useState<TabId>('overview');

    if (!combo) return null;

    const priceLabel = combo.combo_type === 'meal_upgrade'
        ? `+£${(combo.price_pence / 100).toFixed(2)}`
        : `£${(combo.price_pence / 100).toFixed(2)}`;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1150px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1150px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>Combo Meal — {combo.name}</DialogTitle>
                </DialogHeader>

                <div className="flex-1 space-y-6 overflow-y-auto p-6">
                    <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] p-6 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                        <div className="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full border border-white/30 bg-white/10" />
                        <div className="relative flex flex-wrap items-center justify-between gap-4">
                            <div className="flex items-center gap-4">
                                {combo.image_url ? (
                                    <img src={combo.image_url} alt={combo.name} className="h-16 w-16 rounded-2xl object-cover" />
                                ) : (
                                    <div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/50 dark:bg-black/20">
                                        <Package className="h-8 w-8" />
                                    </div>
                                )}
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 text-xs font-medium opacity-85">
                                        <span className="font-mono">{combo.code}</span>
                                        <span>· {combo.combo_type === 'fixed_combo' ? 'Fixed-Price Combo' : 'Meal Upgrade'}</span>
                                    </div>
                                    <h2 className="mt-1 text-2xl font-bold">{combo.name}</h2>
                                    <div className="mt-1 text-lg font-bold">{priceLabel}</div>
                                </div>
                            </div>
                            {combo.status !== 'archived' && (
                                <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => { onOpenChange(false); onEdit(combo); }}>
                                    <Pencil className="mr-1.5 h-4 w-4" /> Edit Combo
                                </Button>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <ColorfulMetricCard title="Price (p)" value={combo.price_pence} icon={Package} variant="sage" />
                        <ColorfulMetricCard title="Component Groups" value={combo.component_groups.length} icon={Package} variant="blue" />
                        <ColorfulMetricCard title="Total Choices" value={combo.component_groups.reduce((acc, g) => acc + g.options.length, 0)} icon={Package} variant="amber" />
                        <ColorfulMetricCard title="Assigned Products" value={combo.assignments.length} icon={Package} variant="violet" />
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
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Type</span><span>{combo.combo_type === 'fixed_combo' ? 'Fixed-Price Combo' : 'Meal Upgrade'}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Configured Price</span><span className="font-semibold">{priceLabel}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Lifecycle</span><span className="capitalize">{combo.status}</span></div>
                            </motion.div>
                        )}
                        {tab === 'serving' && (
                            <motion.div key="sv" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-3">
                                <div className="rounded-2xl border p-4 text-sm">
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Serving Mode</span>
                                        <span className="font-semibold capitalize">{combo.serving_mode.replace('_', ' ')}</span>
                                    </div>
                                    <div className="mt-2 flex justify-between">
                                        <span className="text-muted-foreground">Recommended People</span>
                                        <span className="font-semibold">{combo.min_people}{combo.max_people ? `–${combo.max_people}` : '+'}</span>
                                    </div>
                                </div>
                                {combo.serving_sizes.length > 0 && (
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        {combo.serving_sizes.map((sz, i) => (
                                            <div key={sz.id ?? i} className="rounded-2xl border p-4">
                                                <div className="font-semibold">{sz.name}</div>
                                                <div className="text-xs text-muted-foreground">Serves {sz.min_people}{sz.max_people && sz.max_people !== sz.min_people ? `–${sz.max_people}` : ''}</div>
                                                <div className="mt-2 text-lg font-bold text-primary">£{(sz.price_pence / 100).toFixed(2)}</div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </motion.div>
                        )}
                        {tab === 'groups' && (
                            <motion.div key="gr" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-3">
                                {combo.component_groups.length === 0 ? (
                                    <div className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">No component groups configured.</div>
                                ) : (
                                    combo.component_groups.map((g, i) => (
                                        <div key={g.id ?? i} className="rounded-2xl border p-4 text-sm">
                                            <div className="flex items-center justify-between font-semibold">
                                                <span>{g.name}</span>
                                                <span className="text-xs text-muted-foreground">Min {g.min_quantity} · Max {g.max_quantity} · {g.is_repeatable ? 'Repeatable' : 'Distinct'}</span>
                                            </div>
                                            <div className="mt-2 space-y-1">
                                                {g.options.map((o, j) => (
                                                    <div key={o.id ?? j} className="flex justify-between text-xs text-muted-foreground">
                                                        <span>{o.product_name}{o.variant_name ? ` (${o.variant_name})` : ''}</span>
                                                        <span>{o.substitution_price_pence === 0 ? 'Included' : `+£${(o.substitution_price_pence / 100).toFixed(2)}`}</span>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    ))
                                )}
                            </motion.div>
                        )}
                        {tab === 'assignments' && (
                            <motion.div key="as" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-2">
                                {combo.assignments.length === 0 ? (
                                    <div className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">No product assignments configured.</div>
                                ) : (
                                    combo.assignments.map((a, i) => (
                                        <div key={a.id ?? i} className="rounded-2xl border p-3 text-sm font-medium">
                                            {a.product_name}{a.variant_name ? ` (${a.variant_name})` : ''}
                                        </div>
                                    ))
                                )}
                            </motion.div>
                        )}
                    </AnimatePresence>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    {combo.status !== 'archived' ? (
                        <Button variant="outline" className="rounded-full border-destructive/40 text-destructive" onClick={() => { onOpenChange(false); onDelete(combo); }}>
                            <Trash2 className="mr-1.5 h-4 w-4" /> Delete
                        </Button>
                    ) : <div />}
                    <Button variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Close</Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
