import { motion, AnimatePresence } from 'motion/react';
import { Pencil, Trash2, Wheat } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { IngredientItem } from './IngredientFormWorkspace';

interface Props {
    item: IngredientItem | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onEdit: (item: IngredientItem) => void;
    onDelete: (item: IngredientItem) => void;
}

const TABS = [
    { id: 'overview', label: 'Overview' },
    { id: 'units', label: 'Units' },
    { id: 'packaging', label: 'Packaging' },
    { id: 'specifications', label: 'Specifications' },
    { id: 'recipes', label: 'Recipes' },
    { id: 'sync', label: 'Sync' },
] as const;

type TabId = (typeof TABS)[number]['id'];

export function IngredientDetailsDialog({ item, open, onOpenChange, onEdit, onDelete }: Props) {
    const [tab, setTab] = useState<TabId>('overview');

    if (!item) return null;

    const factor = item.purchase_unit_code === 'kg' || item.purchase_unit_code === 'l' ? 1000 : 1;
    const baseQty = (item.purchase_unit_quantity ?? 0) * factor;
    const verifiedCount = item.specifications.filter((s) => s.verification_status === 'verified').length;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1150px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1150px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>Ingredient Details — {item.name}</DialogTitle>
                </DialogHeader>

                <div className="flex-1 space-y-6 overflow-y-auto p-6">
                    <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] p-6 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                        <div className="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full border border-white/30 bg-white/10" />
                        <div className="relative flex flex-wrap items-center justify-between gap-4">
                            <div className="flex items-center gap-4">
                                <div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/50 dark:bg-black/20">
                                    <Wheat className="h-8 w-8" />
                                </div>
                                <div>
                                    <div className="font-mono text-xs opacity-85">{item.code} · {item.dimension} ({item.canonical_unit})</div>
                                    <h2 className="mt-1 text-2xl font-bold">{item.name}</h2>
                                    <div className="mt-0.5 text-xs capitalize opacity-85">{item.status} administrative record</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <ColorfulMetricCard title="Package Qty" value={item.purchase_unit_quantity ?? 0} icon={Wheat} variant="sage" />
                        <ColorfulMetricCard title={`Base Qty (${item.canonical_unit})`} value={baseQty} icon={Wheat} variant="blue" />
                        <ColorfulMetricCard title="Specifications" value={item.specifications.length} icon={Wheat} variant="violet" />
                        <ColorfulMetricCard title="Verified Specs" value={verifiedCount} icon={Wheat} variant="amber" />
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
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Ingredient Name</span><span className="font-semibold">{item.name}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Code</span><span className="font-mono">{item.code}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Dimension</span><span className="capitalize">{item.dimension}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Canonical Unit</span><span>{item.canonical_unit}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Status</span><span className="capitalize">{item.status}</span></div>
                            </motion.div>
                        )}
                        {tab === 'units' && (
                            <motion.div key="un" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border p-4 text-sm">
                                Canonical unit: <strong>{item.canonical_unit}</strong> ({item.dimension} dimension). Cross-dimensional conversions are blocked.
                            </motion.div>
                        )}
                        {tab === 'packaging' && (
                            <motion.div key="pk" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border p-4 text-sm">
                                {item.purchase_unit_name && item.purchase_unit_quantity
                                    ? `1 ${item.purchase_unit_name} = ${item.purchase_unit_quantity} ${item.purchase_unit_code} (${baseQty.toLocaleString()} ${item.canonical_unit})`
                                    : 'No purchase packaging configured.'}
                            </motion.div>
                        )}
                        {tab === 'specifications' && (
                            <motion.div key="sp" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-2">
                                {item.specifications.length === 0 ? (
                                    <div className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">No supplier specifications uploaded.</div>
                                ) : (
                                    item.specifications.map((s) => (
                                        <div key={s.id} className="flex items-center justify-between rounded-2xl border p-3 text-sm">
                                            <div>
                                                <div className="font-semibold">{s.supplier_name}</div>
                                                <div className="text-xs text-muted-foreground">Version v{s.spec_version}</div>
                                            </div>
                                            <span className="rounded-full bg-muted px-2.5 py-0.5 text-xs capitalize">{s.verification_status}</span>
                                        </div>
                                    ))
                                )}
                            </motion.div>
                        )}
                        {tab === 'recipes' && (
                            <motion.div key="rc" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                Recipe usage relationships will appear here when linked to products or variants.
                            </motion.div>
                        )}
                        {tab === 'sync' && (
                            <motion.div key="sy" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border p-4 text-sm">
                                Entity version: <strong>v{item.version}</strong>
                            </motion.div>
                        )}
                    </AnimatePresence>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    {item.status !== 'archived' ? (
                        <Button variant="outline" className="rounded-full border-destructive/40 text-destructive" onClick={() => { onOpenChange(false); onDelete(item); }}>
                            <Trash2 className="mr-1.5 h-4 w-4" /> Delete
                        </Button>
                    ) : <div />}
                    <div className="flex items-center gap-2">
                        {item.status !== 'archived' && (
                            <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => { onOpenChange(false); onEdit(item); }}>
                                <Pencil className="mr-1.5 h-4 w-4" /> Edit
                            </Button>
                        )}
                        <Button variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Close</Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
