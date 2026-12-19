import React, { useMemo, useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { normalizeCouponCode } from '@/lib/pricing/coupon';
import { CalendarClock, CheckCircle2, FileText, ShieldCheck, Sparkles, Tag, Ticket, Users } from 'lucide-react';

export interface CouponPromotionOption {
    id: number;
    name: string;
    code: string;
}

export interface EditableCoupon {
    id: number;
    promotion_id: number | null;
    display_code: string;
    normalized_code: string;
    name: string;
    description: string | null;
    code_mode: string;
    total_limit: number | null;
    per_customer_limit: number | null;
    requires_verified_identity: boolean;
    requires_first_order: boolean;
}

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    promotions: CouponPromotionOption[];
    editingCoupon?: EditableCoupon | null;
}

const STEPS = [
    { id: 1, title: 'Coupon Information', desc: 'Name, code & generation', icon: Ticket },
    { id: 2, title: 'Promotion & Reward', desc: 'Link campaign reward', icon: Tag },
    { id: 3, title: 'Usage Limits', desc: 'Total & per-customer', icon: Users },
    { id: 4, title: 'Customer Eligibility', desc: 'Identity & first-order', icon: ShieldCheck },
    { id: 5, title: 'Schedule & Scope', desc: 'Linked dates & channels', icon: CalendarClock },
    { id: 6, title: 'Review & Save', desc: 'Validation & draft save', icon: CheckCircle2 },
] as const;

export default function CouponWorkspace({ open, onOpenChange, promotions, editingCoupon }: Props) {
    const [step, setStep] = useState(1);
    const [promoSearch, setPromoSearch] = useState('');

    const form = useForm({
        name: editingCoupon?.name ?? '',
        display_code: editingCoupon?.display_code ?? '',
        description: editingCoupon?.description ?? '',
        promotion_id: editingCoupon?.promotion_id ?? ('' as string | number),
        code_mode: editingCoupon?.code_mode ?? 'manual',
        total_unlimited: editingCoupon ? editingCoupon.total_limit === null : true,
        total_limit: editingCoupon?.total_limit ?? (100 as number | string),
        per_customer_unlimited: editingCoupon ? editingCoupon.per_customer_limit === null : true,
        per_customer_limit: editingCoupon?.per_customer_limit ?? (1 as number | string),
        requires_verified_identity: editingCoupon?.requires_verified_identity ?? false,
        requires_first_order: editingCoupon?.requires_first_order ?? false,
    });

    const normalizedPreview = useMemo(() => {
        if (!form.data.display_code.trim()) return { valid: false, code: '—', error: 'Enter a coupon code' };
        try {
            return { valid: true, code: normalizeCouponCode(form.data.display_code), error: null };
        } catch (e) {
            return { valid: false, code: 'INVALID', error: e instanceof Error ? e.message : 'Invalid code' };
        }
    }, [form.data.display_code]);

    const selectedPromo = useMemo(
        () => promotions.find((p) => String(p.id) === String(form.data.promotion_id)) ?? null,
        [promotions, form.data.promotion_id],
    );

    const filteredPromos = useMemo(() => {
        const q = promoSearch.trim().toLowerCase();
        return promotions.filter((p) => !q || p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q));
    }, [promotions, promoSearch]);

    const generateSecureCode = () => {
        const bytes = new Uint8Array(4);
        crypto.getRandomValues(bytes);
        const hex = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('').toUpperCase();
        form.setData('display_code', `PROMO-${hex}`);
        form.setData('code_mode', 'generated');
    };

    const handleSave = () => {
        form.transform((data) => ({
            name: data.name,
            display_code: data.display_code,
            description: data.description,
            promotion_id: data.promotion_id === '' ? null : Number(data.promotion_id),
            code_mode: data.code_mode,
            total_limit: data.total_unlimited ? null : Number(data.total_limit),
            per_customer_limit: data.per_customer_unlimited ? null : Number(data.per_customer_limit),
            requires_verified_identity: data.requires_verified_identity || !data.per_customer_unlimited || data.requires_first_order,
            requires_first_order: data.requires_first_order,
        }));

        if (editingCoupon) {
            form.patch(`/restaurant/pricing/coupons/${editingCoupon.id}`, {
                onSuccess: () => onOpenChange(false),
            });
        } else {
            form.post('/restaurant/pricing/coupons', {
                onSuccess: () => {
                    onOpenChange(false);
                    form.reset();
                    setStep(1);
                },
            });
        }
    };

    const identityEnforced = !form.data.per_customer_unlimited || form.data.requires_first_order;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-[1320px] max-w-[1320px] w-[96vw] max-h-[90dvh] p-0 overflow-hidden flex flex-col">
                <DialogHeader className="border-b px-6 py-4 bg-[#24432B] text-white dark:bg-[#171F16]">
                    <DialogTitle className="text-lg font-bold text-white">
                        {editingCoupon ? `Edit Coupon — ${editingCoupon.normalized_code}` : 'Create Coupon Workspace'}
                    </DialogTitle>
                    <p className="text-xs text-white/80">
                        Six-step coupon configuration with linked promotion rewards, atomic quotas & verified identity
                    </p>
                </DialogHeader>
            <div className="flex flex-col lg:flex-row h-[72dvh] min-h-[520px] overflow-hidden">
                {/* Left Step Navigation */}
                <aside className="w-full lg:w-[240px] shrink-0 border-b lg:border-b-0 lg:border-r bg-muted/20 p-3 space-y-1 overflow-y-auto">
                    {STEPS.map((s) => {
                        const Icon = s.icon;
                        const active = step === s.id;
                        return (
                            <button
                                key={s.id}
                                type="button"
                                onClick={() => setStep(s.id)}
                                className={`w-full flex items-start gap-2.5 rounded-xl px-3 py-2.5 text-left transition ${
                                    active
                                        ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]'
                                        : 'hover:bg-muted text-foreground'
                                }`}
                            >
                                <Icon className="h-4 w-4 mt-0.5 shrink-0" />
                                <div className="min-w-0">
                                    <div className="text-xs font-semibold leading-tight">{s.id}. {s.title}</div>
                                    <div className={`text-[11px] truncate ${active ? 'opacity-85' : 'text-muted-foreground'}`}>{s.desc}</div>
                                </div>
                            </button>
                        );
                    })}
                </aside>

                {/* Central Scrollable Editor */}
                <main className="flex-1 overflow-y-auto p-6 space-y-5">
                    {step === 1 && (
                        <div className="space-y-4">
                            <h2 className="text-lg font-semibold">Step 1 — Coupon Information</h2>
                            <div>
                                <Label>Internal Coupon Name</Label>
                                <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="e.g. First 100 Customers £5 Off" />
                                {form.errors.name && <p className="mt-1 text-xs text-rose-600">{form.errors.name}</p>}
                            </div>
                            <div>
                                <Label>Coupon Code</Label>
                                <div className="flex gap-2">
                                    <Input value={form.data.display_code} onChange={(e) => form.setData('display_code', e.target.value)} placeholder="e.g. FIRST100" />
                                    <Button type="button" variant="outline" onClick={generateSecureCode}>
                                        <Sparkles className="mr-1.5 h-4 w-4" /> Generate Code
                                    </Button>
                                </div>
                                <div className="mt-1.5 text-xs">
                                    Normalised Preview: <strong className={normalizedPreview.valid ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600'}>{normalizedPreview.code}</strong>
                                    {normalizedPreview.error && <span className="ml-2 text-rose-600">({normalizedPreview.error})</span>}
                                </div>
                                {form.errors.display_code && <p className="mt-1 text-xs text-rose-600">{form.errors.display_code}</p>}
                            </div>
                            <div>
                                <Label>Description</Label>
                                <Input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} placeholder="Internal & customer-facing summary" />
                            </div>
                        </div>
                    )}

                    {step === 2 && (
                        <div className="space-y-4">
                            <div className="flex items-center justify-between">
                                <h2 className="text-lg font-semibold">Step 2 — Promotion & Reward</h2>
                                <Link href="/restaurant/pricing/promotions" className="text-xs font-medium text-[#24432B] underline dark:text-[#CADFA4]">
                                    Create New Promotion →
                                </Link>
                            </div>
                            <Input value={promoSearch} onChange={(e) => setPromoSearch(e.target.value)} placeholder="Search saved promotion campaigns..." />
                            {filteredPromos.length === 0 ? (
                                <div className="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                    No promotion campaigns available. Create a promotion to define the discount or reward for this coupon.
                                </div>
                            ) : (
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {filteredPromos.map((p) => {
                                        const selected = String(form.data.promotion_id) === String(p.id);
                                        return (
                                            <button
                                                key={p.id}
                                                type="button"
                                                onClick={() => form.setData('promotion_id', p.id)}
                                                className={`rounded-xl border p-4 text-left transition ${
                                                    selected ? 'border-[#24432B] bg-emerald-50/70 dark:border-[#CADFA4] dark:bg-emerald-950/30' : 'hover:bg-muted/50'
                                                }`}
                                            >
                                                <div className="font-mono text-xs text-muted-foreground">{p.code}</div>
                                                <div className="font-semibold">{p.name}</div>
                                            </button>
                                        );
                                    })}
                                </div>
                            )}
                        </div>
                    )}

                    {step === 3 && (
                        <div className="space-y-5">
                            <h2 className="text-lg font-semibold">Step 3 — Usage Limits</h2>
                            <div className="rounded-xl border p-4 space-y-3">
                                <label className="flex items-center gap-2 text-sm font-medium">
                                    <input type="checkbox" checked={form.data.total_unlimited} onChange={(e) => form.setData('total_unlimited', e.target.checked)} />
                                    Unlimited Total Redemptions (null)
                                </label>
                                {!form.data.total_unlimited && (
                                    <div>
                                        <Label>Maximum Total Redemptions (0 = no permitted uses)</Label>
                                        <Input type="number" min={0} value={form.data.total_limit} onChange={(e) => form.setData('total_limit', e.target.value)} />
                                    </div>
                                )}
                            </div>
                            <div className="rounded-xl border p-4 space-y-3">
                                <label className="flex items-center gap-2 text-sm font-medium">
                                    <input type="checkbox" checked={form.data.per_customer_unlimited} onChange={(e) => form.setData('per_customer_unlimited', e.target.checked)} />
                                    Unlimited Uses Per Customer (null)
                                </label>
                                {!form.data.per_customer_unlimited && (
                                    <div>
                                        <Label>Maximum Uses Per Verified Customer</Label>
                                        <Input type="number" min={0} value={form.data.per_customer_limit} onChange={(e) => form.setData('per_customer_limit', e.target.value)} />
                                    </div>
                                )}
                            </div>
                        </div>
                    )}

                    {step === 4 && (
                        <div className="space-y-4">
                            <h2 className="text-lg font-semibold">Step 4 — Customer Eligibility</h2>
                            <div className="rounded-xl border p-4 space-y-3">
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={form.data.requires_verified_identity || identityEnforced}
                                        disabled={identityEnforced}
                                        onChange={(e) => form.setData('requires_verified_identity', e.target.checked)}
                                    />
                                    Require Verified Customer Identity
                                </label>
                                {identityEnforced && (
                                    <p className="text-xs text-amber-700 dark:text-amber-400">
                                        Automatically enforced because per-customer limit or first-order restriction is enabled.
                                    </p>
                                )}
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={form.data.requires_first_order}
                                        onChange={(e) => form.setData('requires_first_order', e.target.checked)}
                                    />
                                    First Completed Order Only (requires authoritative order history)
                                </label>
                            </div>
                        </div>
                    )}

                    {step === 5 && (
                        <div className="space-y-4">
                            <h2 className="text-lg font-semibold">Step 5 — Schedule & Scope</h2>
                            <div className="rounded-xl border p-4 text-sm space-y-2">
                                <div>Restaurant Timezone: <strong>Europe/London</strong></div>
                                <div>Linked Campaign: <strong>{selectedPromo ? `${selectedPromo.name} (${selectedPromo.code})` : 'None (incomplete draft)'}</strong></div>
                                <p className="text-xs text-muted-foreground">
                                    Coupons inherit the linked campaign&apos;s one-time or recurring schedule, branch scope, and channel restrictions.
                                </p>
                            </div>
                        </div>
                    )}

                    {step === 6 && (
                        <div className="space-y-4">
                            <h2 className="text-lg font-semibold">Step 6 — Review & Save</h2>
                            <div className="divide-y rounded-xl border p-4 text-sm">
                                <div className="flex justify-between py-2"><span className="text-muted-foreground">Internal Name</span><strong>{form.data.name || '—'}</strong></div>
                                <div className="flex justify-between py-2"><span className="text-muted-foreground">Normalised Code</span><strong>{normalizedPreview.code}</strong></div>
                                <div className="flex justify-between py-2"><span className="text-muted-foreground">Linked Promotion</span><strong>{selectedPromo ? selectedPromo.name : 'Unlinked (Draft Only)'}</strong></div>
                                <div className="flex justify-between py-2"><span className="text-muted-foreground">Total Limit</span><strong>{form.data.total_unlimited ? 'Unlimited' : form.data.total_limit}</strong></div>
                                <div className="flex justify-between py-2"><span className="text-muted-foreground">Per-Customer Limit</span><strong>{form.data.per_customer_unlimited ? 'Unlimited' : form.data.per_customer_limit}</strong></div>
                                <div className="flex justify-between py-2"><span className="text-muted-foreground">Verified Identity</span><strong>{form.data.requires_verified_identity || identityEnforced ? 'Required' : 'Not Required'}</strong></div>
                                <div className="flex justify-between py-2"><span className="text-muted-foreground">First Order Only</span><strong>{form.data.requires_first_order ? 'Yes' : 'No'}</strong></div>
                            </div>
                        </div>
                    )}
                </main>

                {/* Persistent Right Live Summary */}
                <aside className="w-full lg:w-[300px] shrink-0 border-t lg:border-t-0 lg:border-l bg-muted/15 p-4 space-y-3 overflow-y-auto">
                    <div className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Coupon Summary</div>
                    <div className="rounded-xl bg-gradient-to-br from-violet-100 to-purple-50 p-4 dark:from-violet-950/50 dark:to-purple-900/20">
                        <div className="font-mono text-lg font-bold text-violet-900 dark:text-violet-100">{normalizedPreview.code}</div>
                        <div className="text-xs text-violet-700 dark:text-violet-300 mt-0.5">{form.data.name || 'Untitled Coupon'}</div>
                        <div className="mt-2 inline-block rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-semibold text-violet-800">
                            {selectedPromo ? `Linked: ${selectedPromo.name}` : 'Reward Not Configured'}
                        </div>
                    </div>
                    <div className="space-y-1.5 text-xs">
                        <div className="flex justify-between"><span className="text-muted-foreground">Total Limit</span><strong>{form.data.total_unlimited ? 'Unlimited' : form.data.total_limit}</strong></div>
                        <div className="flex justify-between"><span className="text-muted-foreground">Per Customer</span><strong>{form.data.per_customer_unlimited ? 'Unlimited' : form.data.per_customer_limit}</strong></div>
                        <div className="flex justify-between"><span className="text-muted-foreground">Identity</span><strong>{form.data.requires_verified_identity || identityEnforced ? 'Verified' : 'Guest OK'}</strong></div>
                        <div className="flex justify-between"><span className="text-muted-foreground">Lifecycle</span><strong>Draft</strong></div>
                    </div>
                </aside>
            </div>

            {/* Fixed Footer */}
            <div className="flex items-center justify-between border-t px-6 py-3 bg-background">
                <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>Cancel</Button>
                <div className="flex items-center gap-2">
                    <Button type="button" variant="outline" disabled={step <= 1} onClick={() => setStep((s) => Math.max(1, s - 1))}>Previous</Button>
                    <Button type="button" variant="secondary" disabled={form.processing || !normalizedPreview.valid || !form.data.name.trim()} onClick={handleSave}>
                        Save Draft
                    </Button>
                    {step < 6 && (
                        <Button type="button" onClick={() => setStep((s) => Math.min(6, s + 1))} className="bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]">
                            Next →
                        </Button>
                    )}
                </div>
            </div>
            </DialogContent>
        </Dialog>
    );
}
