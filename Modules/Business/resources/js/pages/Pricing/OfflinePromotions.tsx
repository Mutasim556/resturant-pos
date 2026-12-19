import { Head, router, useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, CloudOff, Layers, Plus, RefreshCw, ShieldCheck, X } from 'lucide-react';
import React, { useState } from 'react';
import { AnimatedEntityCard } from '@/components/shared/animated-entity-card';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface Props {
    policies: Array<{
        id: number;
        policy_uid: string;
        promotion_id: number;
        promotion_version_number: number;
        branch_id?: string | null;
        connectivity_mode: string;
        category: string;
        requires_quota_grant: boolean;
        status: string;
    }>;
    grants: Array<{
        id: number;
        grant_uid: string;
        scope_type: string;
        branch_id?: string | null;
        device_id?: string | null;
        issued_quantity: number;
        reserved_quantity: number;
        consumed_quantity: number;
        delegated_quantity: number;
        status: string;
        expires_at: string;
    }>;
    events: Array<{
        id: number;
        event_uid: string;
        event_type: string;
        quantity: number;
        status: string;
        occurred_at: string;
    }>;
    promotions: Array<{ id: number; code: string; internal_name: string; current_version_number: number }>;
    branches: Array<{ id: number | string; name: string }>;
    metrics: {
        offline_enabled_promotions: number;
        active_quota_grants: number;
        pending_sync_events: number;
        conflicts_requiring_review: number;
    };
}

export default function OfflinePromotions({ policies, grants, events, promotions, branches, metrics }: Props) {
    const [tab, setTab] = useState<'policies' | 'grants' | 'events'>('policies');
    const [modalOpen, setModalOpen] = useState(false);

    const form = useForm({
        promotion_id: promotions[0]?.id ?? '',
        promotion_version_number: promotions[0]?.current_version_number ?? 1,
        branch_id: '',
        connectivity_mode: 'BRANCH_OFFLINE_ALLOWED',
        category: 'DETERMINISTIC',
        max_snapshot_age_seconds: 3600,
        authority_expiry_seconds: 14400,
        requires_quota_grant: false,
        requires_customer_verification: false,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/restaurant/pricing/offline-promotions/policies', {
            onSuccess: () => setModalOpen(false),
        });
    };

    return (
        <>
            <Head title="Offline Promotion Policy" />

            <div className="p-6 space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div className="text-xs text-neutral-500">Restaurant / Pricing / Offline Promotions</div>
                        <h1 className="text-2xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                            Offline Promotion Policy
                        </h1>
                        <p className="text-sm text-neutral-600 dark:text-neutral-400">
                            Manage offline promotion availability, quota grants and reconciliation.
                        </p>
                    </div>
                    <Button type="button" onClick={() => setModalOpen(true)} className="bg-[#24432B] text-white">
                        <Plus className="w-4 h-4 mr-2" /> New Offline Policy
                    </Button>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <ColorfulMetricCard title="Offline-Enabled Promotions" value={metrics.offline_enabled_promotions} icon={CloudOff} variant="sage" />
                    <ColorfulMetricCard title="Active Quota Grants" value={metrics.active_quota_grants} icon={Layers} variant="emerald" />
                    <ColorfulMetricCard title="Pending Sync Events" value={metrics.pending_sync_events} icon={RefreshCw} variant="blue" />
                    <ColorfulMetricCard title="Conflicts Requiring Review" value={metrics.conflicts_requiring_review} icon={AlertTriangle} variant="coral" />
                </div>

                <div className="flex items-center gap-2 border-b border-black/10 dark:border-white/10 pb-2">
                    <Button type="button" size="sm" variant={tab === 'policies' ? 'default' : 'ghost'} onClick={() => setTab('policies')}>
                        Offline Policies ({policies.length})
                    </Button>
                    <Button type="button" size="sm" variant={tab === 'grants' ? 'default' : 'ghost'} onClick={() => setTab('grants')}>
                        Quota Grants ({grants.length})
                    </Button>
                    <Button type="button" size="sm" variant={tab === 'events' ? 'default' : 'ghost'} onClick={() => setTab('events')}>
                        Sync &amp; Reconciliation ({events.length})
                    </Button>
                </div>

                {tab === 'policies' && (
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        {policies.length === 0 ? (
                            <div className="col-span-full p-6 rounded-2xl border text-sm text-neutral-500 text-center">
                                No offline promotion policies configured. Promotions default to online-only.
                            </div>
                        ) : (
                            policies.map((p) => (
                                <AnimatedEntityCard key={p.id} variant="sage" className="p-5 space-y-3">
                                    <div className="flex items-start justify-between">
                                        <div>
                                            <div className="text-xs font-mono text-neutral-500">Promo #{p.promotion_id} • v{p.promotion_version_number}</div>
                                            <h3 className="text-base font-bold mt-0.5">{p.connectivity_mode}</h3>
                                        </div>
                                        <span className="text-xs px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/10">{p.status}</span>
                                    </div>
                                    <div className="text-xs text-neutral-600 dark:text-neutral-400">
                                        Category: {p.category} • Quota Grant: {p.requires_quota_grant ? 'Required' : 'Not Required'}
                                    </div>
                                    {p.status === 'draft' && (
                                        <Button type="button" size="sm" variant="outline" onClick={() => router.post(`/restaurant/pricing/offline-promotions/policies/${p.id}/activate`)}>
                                            <ShieldCheck className="w-3.5 h-3.5 mr-1.5" /> Activate
                                        </Button>
                                    )}
                                </AnimatedEntityCard>
                            ))
                        )}
                    </div>
                )}

                {tab === 'grants' && (
                    <div className="space-y-3">
                        {grants.length === 0 ? (
                            <div className="p-6 rounded-2xl border text-sm text-neutral-500 text-center">No quota grants issued.</div>
                        ) : (
                            grants.map((g) => (
                                <div key={g.id} className="p-4 rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] flex items-center justify-between text-sm">
                                    <div>
                                        <div className="font-mono text-xs text-neutral-500">{g.grant_uid} • {g.scope_type}</div>
                                        <div className="font-semibold">
                                            Issued: {g.issued_quantity} • Consumed: {g.consumed_quantity} • Delegated: {g.delegated_quantity}
                                        </div>
                                    </div>
                                    <span className="text-xs px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/10">{g.status}</span>
                                </div>
                            ))
                        )}
                    </div>
                )}

                {tab === 'events' && (
                    <div className="space-y-2">
                        {events.length === 0 ? (
                            <div className="p-6 rounded-2xl border text-sm text-neutral-500 text-center">No quota events recorded.</div>
                        ) : (
                            events.map((ev) => (
                                <div key={ev.id} className="p-3 rounded-xl border text-xs flex items-center justify-between">
                                    <div><span className="font-semibold">{ev.event_type}</span> • Qty {ev.quantity} • {ev.status}</div>
                                    <div className="font-mono text-neutral-500">{ev.event_uid}</div>
                                </div>
                            ))
                        )}
                    </div>
                )}
            </div>

            {modalOpen && (
                <div className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                    <div className="w-full max-w-lg rounded-2xl bg-[#FAF8F3] dark:bg-[#0D120E] border p-6 space-y-4">
                        <div className="flex items-center justify-between">
                            <h2 className="text-lg font-bold">New Offline Promotion Policy</h2>
                            <Button type="button" size="sm" variant="ghost" onClick={() => setModalOpen(false)}><X className="w-4 h-4" /></Button>
                        </div>
                        <form onSubmit={handleSubmit} className="space-y-3">
                            <div>
                                <Label>Promotion</Label>
                                <select className="mt-1 w-full rounded-md border px-3 py-2 text-sm bg-white dark:bg-[#171F16]" value={form.data.promotion_id} onChange={(e) => form.setData('promotion_id', Number(e.target.value))}>
                                    {promotions.map((p) => (
                                        <option key={p.id} value={p.id}>{p.code} — {p.internal_name}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <Label>Connectivity Mode</Label>
                                <select className="mt-1 w-full rounded-md border px-3 py-2 text-sm bg-white dark:bg-[#171F16]" value={form.data.connectivity_mode} onChange={(e) => form.setData('connectivity_mode', e.target.value)}>
                                    <option value="ONLINE_ONLY">ONLINE_ONLY</option>
                                    <option value="BRANCH_OFFLINE_ALLOWED">BRANCH_OFFLINE_ALLOWED</option>
                                    <option value="DEVICE_OFFLINE_ALLOWED">DEVICE_OFFLINE_ALLOWED</option>
                                    <option value="DISABLED">DISABLED</option>
                                </select>
                            </div>
                            <div>
                                <Label>Category</Label>
                                <select className="mt-1 w-full rounded-md border px-3 py-2 text-sm bg-white dark:bg-[#171F16]" value={form.data.category} onChange={(e) => form.setData('category', e.target.value)}>
                                    <option value="DETERMINISTIC">DETERMINISTIC</option>
                                    <option value="GLOBALLY_LIMITED">GLOBALLY_LIMITED</option>
                                    <option value="CUSTOMER_SPECIFIC">CUSTOMER_SPECIFIC</option>
                                    <option value="ONLINE_ONLY">ONLINE_ONLY</option>
                                </select>
                            </div>
                            <div className="flex justify-end gap-2 pt-2">
                                <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>Cancel</Button>
                                <Button type="submit" className="bg-[#24432B] text-white" disabled={form.processing}>Save Draft</Button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </>
    );
}
