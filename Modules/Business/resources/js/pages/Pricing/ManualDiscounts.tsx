import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Clock, FileCheck, Percent, Plus, ShieldAlert, ShieldCheck, X, XCircle } from 'lucide-react';
import React, { useState } from 'react';
import { AnimatedEntityCard } from '@/components/shared/animated-entity-card';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface PolicyItem {
    id: number;
    policy_uid: string;
    name: string;
    description?: string | null;
    branch_id?: string | null;
    allow_percentage: boolean;
    cashier_max_percentage_bps?: number | null;
    allow_fixed_amount: boolean;
    cashier_max_fixed_pence?: number | null;
    supervisor_max_percentage_bps?: number | null;
    supervisor_max_fixed_pence?: number | null;
    offline_enabled: boolean;
    version_number: number;
    status: string;
}

interface RequestItem {
    id: number;
    request_uid: string;
    cart_reference: string;
    discount_type: string;
    requested_value: number;
    eligible_subtotal_pence: number;
    effective_discount_pence: number;
    reason_category: string;
    reason_text?: string | null;
    status: string;
    created_at: string;
}

interface AuditItem {
    id: number;
    audit_uid: string;
    event_type: string;
    decision: string;
    reason?: string | null;
    effective_discount_pence: number;
    occurred_at: string;
}

interface Props {
    policies: PolicyItem[];
    requests: RequestItem[];
    audits: AuditItem[];
    branches: Array<{ id: number | string; name: string }>;
    metrics: {
        active_policies: number;
        pending_approvals: number;
        approved_requests: number;
        denied_requests: number;
    };
}

export default function ManualDiscounts({ policies, requests, audits, branches, metrics }: Props) {
    const [tab, setTab] = useState<'policies' | 'requests' | 'audits'>('policies');
    const [workspaceOpen, setWorkspaceOpen] = useState(false);
    const [step, setStep] = useState(1);

    const form = useForm({
        name: '',
        description: '',
        branch_id: '',
        allow_percentage: true,
        cashier_max_percentage_bps: 1000,
        allow_fixed_amount: true,
        cashier_max_fixed_pence: 500,
        supervisor_max_percentage_bps: 2500,
        supervisor_max_fixed_pence: 2000,
        approval_expiry_seconds: 300,
        allow_self_approval: false,
        allow_promotion_stacking: false,
        offline_enabled: false,
        offline_max_percentage_bps: 500,
        offline_max_fixed_pence: 250,
    });

    const handleCreatePolicy = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/restaurant/pricing/manual-discounts/policies', {
            onSuccess: () => {
                form.reset();
                setStep(1);
                setWorkspaceOpen(false);
            },
        });
    };

    return (
        <>
            <Head title="Manual Discounts" />

            <div className="p-6 space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div className="text-xs text-neutral-500">Restaurant / Pricing / Manual Discounts</div>
                        <h1 className="text-2xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                            Manual Discounts
                        </h1>
                        <p className="text-sm text-neutral-600 dark:text-neutral-400">
                            Manage staff discount authority, supervisor approvals and discount history.
                        </p>
                    </div>
                    <Button type="button" onClick={() => setWorkspaceOpen(true)} className="bg-[#24432B] text-white">
                        <Plus className="w-4 h-4 mr-2" /> New Discount Policy
                    </Button>
                </div>

                {/* 4 Colourful Metric Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <ColorfulMetricCard title="Active Policies" value={metrics.active_policies} icon={ShieldCheck} variant="emerald" />
                    <ColorfulMetricCard title="Pending Approvals" value={metrics.pending_approvals} icon={Clock} variant="amber" />
                    <ColorfulMetricCard title="Approved Requests" value={metrics.approved_requests} icon={CheckCircle2} variant="blue" />
                    <ColorfulMetricCard title="Denied Requests" value={metrics.denied_requests} icon={XCircle} variant="coral" />
                </div>

                {/* Tabs */}
                <div className="flex items-center gap-2 border-b border-black/10 dark:border-white/10 pb-2">
                    <Button type="button" size="sm" variant={tab === 'policies' ? 'default' : 'ghost'} onClick={() => setTab('policies')}>
                        Discount Policies ({policies.length})
                    </Button>
                    <Button type="button" size="sm" variant={tab === 'requests' ? 'default' : 'ghost'} onClick={() => setTab('requests')}>
                        Approval Requests ({requests.length})
                    </Button>
                    <Button type="button" size="sm" variant={tab === 'audits' ? 'default' : 'ghost'} onClick={() => setTab('audits')}>
                        Audit History ({audits.length})
                    </Button>
                </div>

                {tab === 'policies' && (
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        {policies.length === 0 ? (
                            <div className="col-span-full p-6 rounded-2xl border border-black/10 dark:border-white/10 text-sm text-neutral-500 text-center">
                                No manual discount policies configured. Manual discounting is disabled until an authorised policy is active.
                            </div>
                        ) : (
                            policies.map((p) => (
                                <AnimatedEntityCard key={p.id} variant="sage" className="p-5 flex flex-col justify-between gap-4">
                                    <div className="space-y-2">
                                        <div className="flex items-start justify-between">
                                            <div>
                                                <div className="text-xs font-mono text-neutral-500">v{p.version_number} • {p.branch_id ? `Branch #${p.branch_id}` : 'All Branches'}</div>
                                                <h3 className="text-lg font-bold mt-0.5">{p.name}</h3>
                                            </div>
                                            <span className="text-xs px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/10">{p.status}</span>
                                        </div>
                                        <div className="text-xs text-neutral-600 dark:text-neutral-400 space-y-1">
                                            <div>Cashier Limit: {p.cashier_max_percentage_bps != null ? `${p.cashier_max_percentage_bps / 100}%` : '—'} / {p.cashier_max_fixed_pence != null ? `£${(p.cashier_max_fixed_pence / 100).toFixed(2)}` : '—'}</div>
                                            <div>Supervisor Ceiling: {p.supervisor_max_percentage_bps != null ? `${p.supervisor_max_percentage_bps / 100}%` : '—'} / {p.supervisor_max_fixed_pence != null ? `£${(p.supervisor_max_fixed_pence / 100).toFixed(2)}` : '—'}</div>
                                            <div>Offline: {p.offline_enabled ? 'Enabled (Bounded)' : 'Disabled'}</div>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2 pt-2 border-t border-black/10 dark:border-white/10">
                                        {p.status === 'draft' && (
                                            <Button type="button" size="sm" variant="outline" onClick={() => router.post(`/restaurant/pricing/manual-discounts/policies/${p.id}/activate`)}>
                                                <FileCheck className="w-3.5 h-3.5 mr-1.5" /> Activate
                                            </Button>
                                        )}
                                        {p.status !== 'archived' && (
                                            <Button type="button" size="sm" variant="outline" className="text-red-600" onClick={() => router.post(`/restaurant/pricing/manual-discounts/policies/${p.id}/archive`)}>
                                                Archive
                                            </Button>
                                        )}
                                    </div>
                                </AnimatedEntityCard>
                            ))
                        )}
                    </div>
                )}

                {tab === 'requests' && (
                    <div className="space-y-3">
                        {requests.length === 0 ? (
                            <div className="p-6 rounded-2xl border text-sm text-neutral-500 text-center">No manual discount requests recorded.</div>
                        ) : (
                            requests.map((r) => (
                                <div key={r.id} className="p-4 rounded-xl border border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div className="space-y-1 text-sm">
                                        <div className="font-mono text-xs text-neutral-500">{r.request_uid} • Cart {r.cart_reference}</div>
                                        <div className="font-semibold">
                                            {r.discount_type === 'percentage' ? `${r.requested_value / 100}%` : `£${(r.requested_value / 100).toFixed(2)}`}
                                            {' '}— Effective £{(r.effective_discount_pence / 100).toFixed(2)} on £{(r.eligible_subtotal_pence / 100).toFixed(2)}
                                        </div>
                                        <div className="text-xs text-neutral-600 dark:text-neutral-400">Reason: {r.reason_category} {r.reason_text ? `— ${r.reason_text}` : ''}</div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <span className="text-xs px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/10 font-medium">{r.status}</span>
                                        {r.status === 'PENDING_APPROVAL' && (
                                            <>
                                                <Button type="button" size="sm" className="bg-[#24432B] text-white" onClick={() => router.post(`/restaurant/pricing/manual-discounts/requests/${r.id}/approve`)}>
                                                    Approve
                                                </Button>
                                                <Button type="button" size="sm" variant="outline" className="text-red-600" onClick={() => router.post(`/restaurant/pricing/manual-discounts/requests/${r.id}/deny`, { denial_reason: 'Denied by supervisor' })}>
                                                    Deny
                                                </Button>
                                            </>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                )}

                {tab === 'audits' && (
                    <div className="space-y-2">
                        {audits.length === 0 ? (
                            <div className="p-6 rounded-2xl border text-sm text-neutral-500 text-center">No audit events recorded yet.</div>
                        ) : (
                            audits.map((a) => (
                                <div key={a.id} className="p-3 rounded-xl border border-black/10 dark:border-white/10 text-xs flex items-center justify-between">
                                    <div>
                                        <span className="font-semibold">{a.event_type}</span> • {a.decision} • {a.reason ?? '—'}
                                    </div>
                                    <div className="font-mono text-neutral-500">£{(a.effective_discount_pence / 100).toFixed(2)}</div>
                                </div>
                            ))
                        )}
                    </div>
                )}
            </div>

            {/* 6-Step Policy Workspace Modal */}
            {workspaceOpen && (
                <div className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                    <div className="w-full max-w-[1100px] max-h-[90dvh] rounded-2xl bg-[#FAF8F3] dark:bg-[#0D120E] border border-black/15 dark:border-white/15 flex flex-col overflow-hidden">
                        <div className="px-6 py-4 border-b border-black/10 dark:border-white/10 flex items-center justify-between">
                            <div>
                                <h2 className="text-lg font-bold">New Manual Discount Policy</h2>
                                <p className="text-xs text-neutral-500">Step {step} of 6</p>
                            </div>
                            <Button type="button" size="sm" variant="ghost" onClick={() => setWorkspaceOpen(false)}>
                                <X className="w-4 h-4" />
                            </Button>
                        </div>

                        <form onSubmit={handleCreatePolicy} className="flex-1 overflow-y-auto p-6 space-y-4">
                            {step === 1 && (
                                <div className="space-y-3">
                                    <h3 className="font-semibold">Step 1 — Basic Information</h3>
                                    <div>
                                        <Label>Policy Name</Label>
                                        <Input required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="e.g. Standard Branch Discount Policy" />
                                    </div>
                                    <div>
                                        <Label>Description</Label>
                                        <Input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} placeholder="Scope and governance notes" />
                                    </div>
                                </div>
                            )}

                            {step === 2 && (
                                <div className="space-y-3">
                                    <h3 className="font-semibold">Step 2 — Staff & Branch Scope</h3>
                                    <div>
                                        <Label>Branch</Label>
                                        <select className="mt-1 w-full rounded-md border px-3 py-2 text-sm bg-white dark:bg-[#171F16]" value={form.data.branch_id} onChange={(e) => form.setData('branch_id', e.target.value)}>
                                            <option value="">All Branches</option>
                                            {branches.map((b) => (
                                                <option key={b.id} value={String(b.id)}>{b.name}</option>
                                            ))}
                                        </select>
                                    </div>
                                </div>
                            )}

                            {step === 3 && (
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <Label>Cashier Max Percentage (bps, e.g. 1000 = 10%)</Label>
                                        <Input type="number" min={0} max={10000} value={form.data.cashier_max_percentage_bps} onChange={(e) => form.setData('cashier_max_percentage_bps', Number(e.target.value))} />
                                    </div>
                                    <div>
                                        <Label>Cashier Max Fixed Amount (pence, e.g. 500 = £5.00)</Label>
                                        <Input type="number" min={0} value={form.data.cashier_max_fixed_pence} onChange={(e) => form.setData('cashier_max_fixed_pence', Number(e.target.value))} />
                                    </div>
                                </div>
                            )}

                            {step === 4 && (
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <Label>Supervisor Max Percentage (bps, e.g. 2500 = 25%)</Label>
                                        <Input type="number" min={0} max={10000} value={form.data.supervisor_max_percentage_bps} onChange={(e) => form.setData('supervisor_max_percentage_bps', Number(e.target.value))} />
                                    </div>
                                    <div>
                                        <Label>Supervisor Max Fixed Amount (pence, e.g. 2000 = £20.00)</Label>
                                        <Input type="number" min={0} value={form.data.supervisor_max_fixed_pence} onChange={(e) => form.setData('supervisor_max_fixed_pence', Number(e.target.value))} />
                                    </div>
                                </div>
                            )}

                            {step === 5 && (
                                <div className="space-y-3">
                                    <h3 className="font-semibold">Step 5 — Eligibility & Offline Rules</h3>
                                    <label className="flex items-center gap-2 text-sm">
                                        <input type="checkbox" checked={form.data.offline_enabled} onChange={(e) => form.setData('offline_enabled', e.target.checked)} />
                                        Allow bounded offline manual discounts
                                    </label>
                                    {form.data.offline_enabled && (
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <Label>Offline Max Percentage (bps)</Label>
                                                <Input type="number" min={0} max={10000} value={form.data.offline_max_percentage_bps} onChange={(e) => form.setData('offline_max_percentage_bps', Number(e.target.value))} />
                                            </div>
                                            <div>
                                                <Label>Offline Max Fixed (pence)</Label>
                                                <Input type="number" min={0} value={form.data.offline_max_fixed_pence} onChange={(e) => form.setData('offline_max_fixed_pence', Number(e.target.value))} />
                                            </div>
                                        </div>
                                    )}
                                </div>
                            )}

                            {step === 6 && (
                                <div className="p-4 rounded-xl border bg-white dark:bg-[#171F16] text-sm space-y-1">
                                    <div><strong>Name:</strong> {form.data.name || '—'}</div>
                                    <div><strong>Cashier Limit:</strong> {form.data.cashier_max_percentage_bps / 100}% / £{(form.data.cashier_max_fixed_pence / 100).toFixed(2)}</div>
                                    <div><strong>Supervisor Ceiling:</strong> {form.data.supervisor_max_percentage_bps / 100}% / £{(form.data.supervisor_max_fixed_pence / 100).toFixed(2)}</div>
                                    <div><strong>Offline:</strong> {form.data.offline_enabled ? 'Enabled (Bounded)' : 'Disabled'}</div>
                                </div>
                            )}

                            <div className="flex items-center justify-between pt-4 border-t border-black/10 dark:border-white/10">
                                <Button type="button" variant="outline" disabled={step === 1} onClick={() => setStep((s) => Math.max(1, s - 1))}>
                                    Back
                                </Button>
                                {step < 6 ? (
                                    <Button type="button" className="bg-[#24432B] text-white" onClick={() => setStep((s) => Math.min(6, s + 1))}>
                                        Continue
                                    </Button>
                                ) : (
                                    <Button type="submit" className="bg-[#24432B] text-white" disabled={form.processing}>
                                        Save Draft Policy
                                    </Button>
                                )}
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </>
    );
}
