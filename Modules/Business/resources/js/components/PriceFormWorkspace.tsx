import { router } from '@inertiajs/react';
import { motion, AnimatePresence } from 'motion/react';
import { Tags } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export interface PriceEntryItem {
    id: string;
    target_type: 'product' | 'variant' | 'modifier_option' | 'combo' | 'serving_size';
    target_id: string;
    target_name: string;
    branch_id: string | null;
    branch_name: string;
    order_origin: string | null;
    fulfilment_method: string | null;
    price_pence: number;
    currency_code: string;
    effective_from: string | null;
    effective_until: string | null;
    reason: string | null;
    status: 'draft' | 'published' | 'withdrawn' | 'archived';
    version: number;
}

export interface TargetChoice {
    id: string;
    label: string;
    base_price_pence: number;
}

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    editingEntry: PriceEntryItem | null;
    branches: Array<{ id: string; name: string; code: string }>;
    products: Array<{ id: string; name: string; sku: string; base_price_pence: number | null; variants: Array<{ id: string; name: string; sku: string; price_pence: number }> }>;
    combos: Array<{ id: string; name: string; code: string; price_pence: number }>;
    options: Array<{ id: string; name: string; code: string; price_pence: number }>;
}

const STEPS = [
    { id: 1, label: 'Price Target' },
    { id: 2, label: 'Pricing Scope' },
    { id: 3, label: 'Price Configuration' },
    { id: 4, label: 'Effective Dates' },
    { id: 5, label: 'Review & Save' },
];

export function PriceFormWorkspace({
    open,
    onOpenChange,
    editingEntry,
    branches,
    products,
    combos,
    options,
}: Props) {
    const [step, setStep] = useState(1);
    const [targetType, setTargetType] = useState<'product' | 'variant' | 'modifier_option' | 'combo'>('product');
    const [targetId, setTargetId] = useState('');
    const [scopeMode, setScopeMode] = useState<'all' | 'branch' | 'channel' | 'branch_channel'>('all');
    const [branchId, setBranchId] = useState('');
    const [orderOrigin, setOrderOrigin] = useState('');
    const [fulfilmentMethod, setFulfilmentMethod] = useState('');
    const [pricePounds, setPricePounds] = useState('0.00');
    const [effectiveFrom, setEffectiveFrom] = useState('');
    const [effectiveUntil, setEffectiveUntil] = useState('');
    const [reason, setReason] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const getTargetsForType = (type: string): TargetChoice[] => {
        if (type === 'product') {
            return products.map((p) => {
                const variantPrices = p.variants.map((v) => v.price_pence).filter((pr) => pr > 0);
                const effectiveBase = p.base_price_pence ?? (variantPrices.length > 0 ? Math.min(...variantPrices) : 0);
                return { id: p.id, label: `${p.name} (${p.sku})`, base_price_pence: effectiveBase };
            });
        }
        if (type === 'variant') {
            return products.flatMap((p) => p.variants.map((v) => ({ id: v.id, label: `${p.name} — ${v.name} (${v.sku})`, base_price_pence: v.price_pence })));
        }
        if (type === 'combo') return combos.map((c) => ({ id: c.id, label: `${c.name} (${c.code})`, base_price_pence: c.price_pence }));
        return options.map((o) => ({ id: o.id, label: `${o.name} (${o.code})`, base_price_pence: o.price_pence }));
    };

    useEffect(() => {
        if (!open) return;
        setStep(1);
        if (editingEntry) {
            setTargetType(editingEntry.target_type === 'serving_size' ? 'combo' : editingEntry.target_type);
            setTargetId(editingEntry.target_id);
            const hasBranch = !!editingEntry.branch_id;
            const hasChannel = !!(editingEntry.order_origin || editingEntry.fulfilment_method);
            setScopeMode(hasBranch && hasChannel ? 'branch_channel' : hasBranch ? 'branch' : hasChannel ? 'channel' : 'all');
            setBranchId(editingEntry.branch_id ?? '');
            setOrderOrigin(editingEntry.order_origin ?? '');
            setFulfilmentMethod(editingEntry.fulfilment_method ?? '');
            setPricePounds((editingEntry.price_pence / 100).toFixed(2));
            setEffectiveFrom(editingEntry.effective_from ? editingEntry.effective_from.slice(0, 16) : '');
            setEffectiveUntil(editingEntry.effective_until ? editingEntry.effective_until.slice(0, 16) : '');
            setReason(editingEntry.reason ?? '');
        } else {
            setTargetType('product');
            setTargetId(products[0]?.id ?? '');
            setScopeMode('all');
            setBranchId('');
            setOrderOrigin('');
            setFulfilmentMethod('');
            setPricePounds('0.00');
            setEffectiveFrom('');
            setEffectiveUntil('');
            setReason('');
        }
    }, [open, editingEntry, products]);

    const targets = getTargetsForType(targetType);
    const selectedTarget = targets.find((t) => t.id === targetId) ?? targets[0];
    const basePence = selectedTarget?.base_price_pence ?? 0;
    const newPence = Math.max(0, Math.round((parseFloat(pricePounds) || 0) * 100));
    const diffPence = newPence - basePence;

    const submit = (status: 'draft' | 'published') => {
        setSubmitting(true);
        const payload = {
            target_type: targetType,
            target_id: targetId,
            branch_id: scopeMode === 'branch' || scopeMode === 'branch_channel' ? branchId || null : null,
            order_origin: scopeMode === 'channel' || scopeMode === 'branch_channel' ? orderOrigin || null : null,
            fulfilment_method: scopeMode === 'channel' || scopeMode === 'branch_channel' ? fulfilmentMethod || null : null,
            price_pence: newPence,
            effective_from: effectiveFrom || null,
            effective_until: effectiveUntil || null,
            reason: reason || null,
            status,
            version: editingEntry?.version ?? 1,
        };

        if (editingEntry) {
            router.patch(`/restaurant/branch-pricing/${editingEntry.id}`, payload, {
                onSuccess: () => onOpenChange(false),
                onFinish: () => setSubmitting(false),
            });
        } else {
            router.post('/restaurant/branch-pricing', payload, {
                onSuccess: () => onOpenChange(false),
                onFinish: () => setSubmitting(false),
            });
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1220px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1220px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>{editingEntry ? `Edit Price Override — v${editingEntry.version}` : 'Add Price Override'}</DialogTitle>
                    <p className="text-xs text-muted-foreground">
                        Configure branch/channel price overrides, effective date schedules, and immutable price versions.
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
                                            ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]'
                                            : 'text-muted-foreground hover:bg-muted'
                                    }`}
                                >
                                    <span className="flex h-5 w-5 items-center justify-center rounded-full border border-current text-[11px]">
                                        {s.id}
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
                                        <label className="text-sm font-medium">Target Type</label>
                                        <select
                                            disabled={!!editingEntry}
                                            value={targetType}
                                            onChange={(e) => {
                                                const nextType = e.target.value as 'product' | 'variant' | 'modifier_option' | 'combo';
                                                setTargetType(nextType);
                                                setTargetId(getTargetsForType(nextType)[0]?.id ?? '');
                                            }}
                                            className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm"
                                        >
                                            <option value="product">Product</option>
                                            <option value="variant">Product Variant</option>
                                            <option value="combo">Combo Meal</option>
                                            <option value="modifier_option">Modifier Option</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Target Item</label>
                                        <select
                                            disabled={!!editingEntry}
                                            value={targetId}
                                            onChange={(e) => setTargetId(e.target.value)}
                                            className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm"
                                        >
                                            {targets.map((t) => (
                                                <option key={t.id} value={t.id}>{t.label}</option>
                                            ))}
                                        </select>
                                    </div>
                                </motion.div>
                            )}

                            {step === 2 && (
                                <motion.div key="s2" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                        {[
                                            { id: 'all', title: 'All Branches & Channels', desc: 'Global scheduled or override price' },
                                            { id: 'branch', title: 'Branch Only', desc: 'Specific branch across all channels' },
                                            { id: 'channel', title: 'Channel Only', desc: 'Specific origin/fulfilment across all branches' },
                                            { id: 'branch_channel', title: 'Branch + Channel', desc: 'Highest priority specific override' },
                                        ].map((sc) => (
                                            <button
                                                key={sc.id}
                                                type="button"
                                                onClick={() => setScopeMode(sc.id as 'all' | 'branch' | 'channel' | 'branch_channel')}
                                                className={`rounded-2xl border p-3.5 text-left transition ${
                                                    scopeMode === sc.id ? 'border-primary bg-primary/5 ring-1 ring-primary/30' : 'hover:bg-muted/40'
                                                }`}
                                            >
                                                <div className="text-sm font-semibold">{sc.title}</div>
                                                <div className="text-xs text-muted-foreground">{sc.desc}</div>
                                            </button>
                                        ))}
                                    </div>

                                    {(scopeMode === 'branch' || scopeMode === 'branch_channel') && (
                                        <div>
                                            <label className="text-sm font-medium">Branch</label>
                                            <select value={branchId} onChange={(e) => setBranchId(e.target.value)} className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm">
                                                <option value="">Select Branch</option>
                                                {branches.map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}
                                            </select>
                                        </div>
                                    )}

                                    {(scopeMode === 'channel' || scopeMode === 'branch_channel') && (
                                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            <div>
                                                <label className="text-sm font-medium">Order Origin</label>
                                                <select value={orderOrigin} onChange={(e) => setOrderOrigin(e.target.value)} className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm">
                                                    <option value="">All Origins</option>
                                                    <option value="pos">POS Counter</option>
                                                    <option value="website">Website</option>
                                                    <option value="third_party">Third-Party</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label className="text-sm font-medium">Fulfilment Method</label>
                                                <select value={fulfilmentMethod} onChange={(e) => setFulfilmentMethod(e.target.value)} className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm">
                                                    <option value="">All Methods</option>
                                                    <option value="dine_in">Dine-in</option>
                                                    <option value="takeaway">Takeaway</option>
                                                    <option value="collection">Collection</option>
                                                    <option value="delivery">Delivery</option>
                                                </select>
                                            </div>
                                        </div>
                                    )}
                                </motion.div>
                            )}

                            {step === 3 && (
                                <motion.div key="s3" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="rounded-2xl border bg-muted/30 p-3 text-xs">
                                        Catalogue Base Price: <strong>£{(basePence / 100).toFixed(2)}</strong>
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">New Override Price (£)</label>
                                        <Input type="number" step="0.01" min="0" className="mt-1 max-w-xs rounded-full" value={pricePounds} onChange={(e) => setPricePounds(e.target.value)} />
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Reason</label>
                                        <Input className="mt-1 rounded-full" value={reason} onChange={(e) => setReason(e.target.value)} placeholder="e.g. Delivery pricing adjustment" />
                                    </div>
                                </motion.div>
                            )}

                            {step === 4 && (
                                <motion.div key="s4" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Effective From (optional)</label>
                                            <Input type="datetime-local" className="mt-1 rounded-full" value={effectiveFrom} onChange={(e) => setEffectiveFrom(e.target.value)} />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Effective Until (optional)</label>
                                            <Input type="datetime-local" className="mt-1 rounded-full" value={effectiveUntil} onChange={(e) => setEffectiveUntil(e.target.value)} />
                                        </div>
                                    </div>
                                    <p className="text-xs text-muted-foreground">Half-open interval [Effective From, Effective Until) stored in UTC.</p>
                                </motion.div>
                            )}

                            {step === 5 && (
                                <motion.div key="s5" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-3 text-sm">
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Target</span><span className="font-semibold">{selectedTarget?.label ?? '—'}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Scope</span><span className="capitalize">{scopeMode.replace('_', ' + ')}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">New Price</span><span className="font-bold">£{(newPence / 100).toFixed(2)}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Difference</span><span>{diffPence >= 0 ? `+£${(diffPence / 100).toFixed(2)}` : `-£${(Math.abs(diffPence) / 100).toFixed(2)}`}</span></div>
                                </motion.div>
                            )}
                        </AnimatePresence>
                    </div>

                    <div className="hidden border-l bg-muted/20 p-5 lg:block">
                        <div className="mb-3 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Live Price Preview</div>
                        <div className="overflow-hidden rounded-2xl border bg-card shadow-sm">
                            <div className="relative flex h-24 items-center justify-center bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                <Tags className="h-8 w-8 opacity-80" />
                            </div>
                            <div className="space-y-1.5 p-4">
                                <div className="text-xs text-muted-foreground capitalize">{scopeMode.replace('_', ' + ')}</div>
                                <div className="truncate font-bold">{selectedTarget?.label ?? 'Target'}</div>
                                <div className="text-lg font-bold text-[#24432B] dark:text-[#CADFA4]">£{(newPence / 100).toFixed(2)}</div>
                                <div className="text-xs text-muted-foreground">
                                    Base: £{(basePence / 100).toFixed(2)} ({diffPence >= 0 ? `+£${(diffPence / 100).toFixed(2)}` : `-£${(Math.abs(diffPence) / 100).toFixed(2)}`})
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    <Button type="button" variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Cancel</Button>
                    <div className="flex items-center gap-2">
                        {step > 1 && <Button type="button" variant="outline" className="rounded-full" onClick={() => setStep(step - 1)}>Back</Button>}
                        {step < 5 ? (
                            <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => setStep(step + 1)}>Next</Button>
                        ) : (
                            <>
                                <Button type="button" variant="outline" className="rounded-full" disabled={submitting} onClick={() => submit('draft')}>Save Draft</Button>
                                <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" disabled={submitting} onClick={() => submit('published')}>
                                    {submitting ? 'Publishing...' : 'Publish Price'}
                                </Button>
                            </>
                        )}
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
