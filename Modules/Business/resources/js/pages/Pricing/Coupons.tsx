import React, { useMemo, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { AnimatedEntityCard } from '@/components/shared/animated-entity-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Archive, Check, Copy, Eye, Pencil, Plus, ShieldCheck, Ticket, Users } from 'lucide-react';
import CouponWorkspace, { type EditableCoupon } from '../../components/CouponWorkspace';

interface CouponRecord {
    id: number;
    uuid: string;
    promotion_id: number | null;
    display_code: string;
    normalized_code: string;
    name: string;
    description: string | null;
    code_mode: string;
    lifecycle_status: string;
    total_limit: number | null;
    per_customer_limit: number | null;
    requires_verified_identity: boolean;
    requires_first_order: boolean;
    committed_count: number;
    reserved_count: number;
    version: number;
    deleted_at: string | null;
}

interface PromotionOption {
    id: number;
    name: string;
    code: string;
}

interface Props {
    coupons: CouponRecord[];
    promotions: PromotionOption[];
    reservations: Array<Record<string, unknown>>;
    metrics: {
        total: number;
        draft: number;
        committed: number;
        reserved: number;
        archived: number;
    };
}

export default function Coupons({ coupons = [], promotions = [], reservations = [], metrics }: Props) {
    const [search, setSearch] = useState('');
    const [viewingCoupon, setViewingCoupon] = useState<CouponRecord | null>(null);
    const [viewTab, setViewTab] = useState<'overview' | 'conditions' | 'limits' | 'reservations' | 'history' | 'validation'>('overview');
    const [createOpen, setCreateOpen] = useState(false);
    const [editingCoupon, setEditingCoupon] = useState<EditableCoupon | null>(null);
    const [copiedCode, setCopiedCode] = useState<string | null>(null);

    const form = useForm({
        name: '',
        display_code: '',
        description: '',
        promotion_id: '' as string | number,
        code_mode: 'manual',
        total_limit: '' as string | number,
        per_customer_limit: '' as string | number,
        requires_verified_identity: false,
        requires_first_order: false,
    });

    const filtered = useMemo(() => {
        const q = search.trim().toLowerCase();
        return coupons.filter((c) => !c.deleted_at && (!q || c.normalized_code.toLowerCase().includes(q) || c.name.toLowerCase().includes(q)));
    }, [coupons, search]);

    const copyCode = (code: string) => {
        navigator.clipboard?.writeText(code);
        setCopiedCode(code);
        setTimeout(() => setCopiedCode(null), 1500);
    };

    const submitCreate = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            promotion_id: data.promotion_id === '' ? null : Number(data.promotion_id),
            total_limit: data.total_limit === '' ? null : Number(data.total_limit),
            per_customer_limit: data.per_customer_limit === '' ? null : Number(data.per_customer_limit),
        }));
        form.post('/restaurant/pricing/coupons', {
            onSuccess: () => {
                setCreateOpen(false);
                form.reset();
            },
        });
    };

    const linkedPromoName = (promoId: number | null) => {
        if (!promoId) return 'Unlinked';
        return promotions.find((p) => p.id === promoId)?.name ?? `Campaign #${promoId}`;
    };

    return (
        <>
            <Head title="Coupons" />
            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight text-[#24432B] dark:text-[#CADFA4]">Coupons & Redemptions</h1>
                        <p className="text-sm text-muted-foreground">Manage promotional codes, linked campaign rewards, usage limits & atomic reservations.</p>
                    </div>
                    <Button onClick={() => setCreateOpen(true)} className="bg-[#24432B] text-white hover:bg-[#1c3522] dark:bg-[#CADFA4] dark:text-[#0D120E]">
                        <Plus className="mr-2 h-4 w-4" /> New Coupon
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <ColorfulMetricCard title="Total Coupons" value={metrics?.total ?? 0} icon={Ticket} variant="violet" />
                    <ColorfulMetricCard title="Draft Coupons" value={metrics?.draft ?? 0} icon={ShieldCheck} variant="blue" />
                    <ColorfulMetricCard title="Committed Redemptions" value={metrics?.committed ?? 0} icon={Check} variant="sage" />
                    <ColorfulMetricCard title="Outstanding Reservations" value={metrics?.reserved ?? 0} icon={Users} variant="amber" />
                </div>

                <div className="flex items-center gap-3">
                    <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search coupon code or name..." className="max-w-sm" />
                </div>

                {filtered.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                        No coupons created yet. Click <strong>New Coupon</strong> to create a normalised draft coupon.
                    </div>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {filtered.map((coupon) => (
                            <AnimatedEntityCard key={coupon.id} className="flex flex-col justify-between p-5">
                                <div className="space-y-3">
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <span className="rounded-lg bg-violet-100 px-2.5 py-1 font-mono text-sm font-bold text-violet-800 dark:bg-violet-950 dark:text-violet-200">
                                                {coupon.normalized_code}
                                            </span>
                                            <span className="rounded-full bg-muted px-2 py-0.5 text-xs capitalize">{coupon.lifecycle_status}</span>
                                        </div>
                                        <Button variant="ghost" size="icon" onClick={() => copyCode(coupon.normalized_code)} title="Copy Coupon Code">
                                            {copiedCode === coupon.normalized_code ? <Check className="h-4 w-4 text-emerald-600" /> : <Copy className="h-4 w-4" />}
                                        </Button>
                                    </div>
                                    <div>
                                        <h3 className="font-semibold">{coupon.name}</h3>
                                        <p className="text-xs text-muted-foreground">Campaign: {linkedPromoName(coupon.promotion_id)}</p>
                                    </div>
                                    <div className="grid grid-cols-2 gap-2 text-xs">
                                        <div className="rounded-lg bg-muted/50 p-2">Total Limit: <strong>{coupon.total_limit ?? 'Unlimited'}</strong></div>
                                        <div className="rounded-lg bg-muted/50 p-2">Per Customer: <strong>{coupon.per_customer_limit ?? 'Unlimited'}</strong></div>
                                        <div className="rounded-lg bg-muted/50 p-2">Redeemed: <strong>{coupon.committed_count}</strong></div>
                                        <div className="rounded-lg bg-muted/50 p-2">Reserved: <strong>{coupon.reserved_count}</strong></div>
                                    </div>
                                </div>
                                <div className="mt-4 flex gap-2 border-t pt-3">
                                    <Button variant="outline" size="sm" className="flex-1" onClick={() => { setViewingCoupon(coupon); setViewTab('overview'); }}>
                                        <Eye className="mr-1.5 h-3.5 w-3.5" /> View
                                    </Button>
                                    <Button variant="default" size="sm" className="flex-1 bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]" onClick={() => { setEditingCoupon(coupon); setCreateOpen(true); }}>
                                        <Pencil className="mr-1.5 h-3.5 w-3.5" /> Edit Draft
                                    </Button>
                                    <Button variant="outline" size="sm" className="text-rose-600" onClick={() => router.post(`/restaurant/pricing/coupons/${coupon.id}/archive`)}>
                                        <Archive className="mr-1.5 h-3.5 w-3.5" /> Archive
                                    </Button>
                                </div>
                            </AnimatedEntityCard>
                        ))}
                    </div>
                )}
            </div>

            {/* View Coupon Workspace */}
            <Dialog open={Boolean(viewingCoupon)} onOpenChange={(o) => !o && setViewingCoupon(null)}>
                <DialogContent className="max-w-3xl">
                    {viewingCoupon && (
                        <div className="space-y-4">
                            <div className="rounded-2xl bg-gradient-to-br from-violet-100 to-purple-50 p-5 dark:from-violet-950/60 dark:to-purple-900/30">
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-3">
                                        <Ticket className="h-7 w-7 text-violet-700 dark:text-violet-300" />
                                        <div>
                                            <div className="text-xl font-bold text-violet-900 dark:text-violet-100">{viewingCoupon.normalized_code}</div>
                                            <div className="text-xs text-violet-700 dark:text-violet-300">{viewingCoupon.name} · Version {viewingCoupon.version}</div>
                                        </div>
                                    </div>
                                    <span className="rounded-full bg-white/80 px-3 py-1 text-xs font-semibold capitalize text-violet-800">{viewingCoupon.lifecycle_status}</span>
                                </div>
                                <Button variant="outline" size="sm" className="mt-4 w-full bg-white/70 dark:bg-black/20" onClick={() => copyCode(viewingCoupon.normalized_code)}>
                                    <Copy className="mr-2 h-3.5 w-3.5" /> {copiedCode === viewingCoupon.normalized_code ? 'Copied!' : 'Copy Coupon Code'}
                                </Button>
                            </div>

                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div className="rounded-xl bg-blue-50 p-3 dark:bg-blue-950/40"><div className="text-[11px] font-semibold uppercase text-blue-700">Total Limit</div><div className="text-xl font-bold">{viewingCoupon.total_limit ?? '∞'}</div></div>
                                <div className="rounded-xl bg-violet-50 p-3 dark:bg-violet-950/40"><div className="text-[11px] font-semibold uppercase text-violet-700">Per Customer</div><div className="text-xl font-bold">{viewingCoupon.per_customer_limit ?? '∞'}</div></div>
                                <div className="rounded-xl bg-emerald-50 p-3 dark:bg-emerald-950/40"><div className="text-[11px] font-semibold uppercase text-emerald-700">Redeemed</div><div className="text-xl font-bold">{viewingCoupon.committed_count}</div></div>
                                <div className="rounded-xl bg-amber-50 p-3 dark:bg-amber-950/40"><div className="text-[11px] font-semibold uppercase text-amber-700">Reserved</div><div className="text-xl font-bold">{viewingCoupon.reserved_count}</div></div>
                            </div>

                            <div className="flex flex-wrap gap-1 border-b pb-2">
                                {(['overview', 'conditions', 'limits', 'reservations', 'history', 'validation'] as const).map((t) => (
                                    <button key={t} type="button" onClick={() => setViewTab(t)} className={`rounded-full px-3 py-1 text-xs font-medium capitalize ${viewTab === t ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]' : 'text-muted-foreground hover:bg-muted'}`}>
                                        {t}
                                    </button>
                                ))}
                            </div>

                            {viewTab === 'overview' && (
                                <div className="divide-y rounded-xl border p-4 text-sm">
                                    <div className="flex justify-between py-2"><span className="text-muted-foreground">Coupon code</span><strong>{viewingCoupon.normalized_code}</strong></div>
                                    <div className="flex justify-between py-2"><span className="text-muted-foreground">Linked campaign</span><strong>{linkedPromoName(viewingCoupon.promotion_id)}</strong></div>
                                    <div className="flex justify-between py-2"><span className="text-muted-foreground">Code mode</span><strong className="capitalize">{viewingCoupon.code_mode}</strong></div>
                                    <div className="flex justify-between py-2"><span className="text-muted-foreground">Lifecycle</span><strong className="capitalize">{viewingCoupon.lifecycle_status}</strong></div>
                                </div>
                            )}
                            {viewTab === 'conditions' && (
                                <div className="rounded-xl border p-4 text-sm space-y-2">
                                    <div>Verified Customer Identity Required: <strong>{viewingCoupon.requires_verified_identity ? 'Yes' : 'No'}</strong></div>
                                    <div>First-Order Only: <strong>{viewingCoupon.requires_first_order ? 'Yes' : 'No'}</strong></div>
                                </div>
                            )}
                            {viewTab === 'limits' && (
                                <div className="rounded-xl border p-4 text-sm space-y-2">
                                    <div>Total Limit: <strong>{viewingCoupon.total_limit ?? 'Unlimited (null)'}</strong></div>
                                    <div>Per-Customer Limit: <strong>{viewingCoupon.per_customer_limit ?? 'Unlimited (null)'}</strong></div>
                                </div>
                            )}
                            {viewTab === 'reservations' && (
                                <div className="rounded-xl border p-4 text-sm text-muted-foreground">
                                    {reservations.filter((r) => r.coupon_id === viewingCoupon.id).length === 0
                                        ? 'No reservations recorded for this coupon.'
                                        : `${reservations.filter((r) => r.coupon_id === viewingCoupon.id).length} reservation(s) recorded.`}
                                </div>
                            )}
                            {viewTab === 'history' && <div className="rounded-xl border p-4 text-sm text-muted-foreground">Version {viewingCoupon.version} · Draft created.</div>}
                            {viewTab === 'validation' && <div className="rounded-xl border p-4 text-sm text-emerald-700">Normalised code {viewingCoupon.normalized_code} is structurally valid.</div>}
                        </div>
                    )}
                </DialogContent>
            </Dialog>

            {/* Six-Step Coupon Workspace (Add / Edit) */}
            <CouponWorkspace
                open={createOpen}
                onOpenChange={(open) => {
                    setCreateOpen(open);
                    if (!open) setEditingCoupon(null);
                }}
                promotions={promotions}
                editingCoupon={editingCoupon}
            />
        </>
    );
}
