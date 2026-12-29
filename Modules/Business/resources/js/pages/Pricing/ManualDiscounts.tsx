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

interface DiscountReason {
    id: number;
    name: string;
    description: string | null;
    notes_required: boolean;
    is_active: boolean;
    display_order: number;
}

interface Props {
    policies: PolicyItem[];
    requests: RequestItem[];
    audits: AuditItem[];
    branches: Array<{ id: number | string; name: string }>;
    reasons?: DiscountReason[];
    metrics: {
        active_policies: number;
        pending_approvals: number;
        approved_requests: number;
        denied_requests: number;
    };
}

export default function ManualDiscounts({ policies, requests, audits, branches, reasons = [], metrics }: Props) {
    const [tab, setTab] = useState<'policies' | 'requests' | 'audits'>('policies');
    const [workspaceOpen, setWorkspaceOpen] = useState(false);
    const [reasonsOpen, setReasonsOpen] = useState(false);
    const [viewingPolicy, setViewingPolicy] = useState<PolicyItem | null>(null);
    const [editingPolicyId, setEditingPolicyId] = useState<number | null>(null);
    const [viewingRequest, setViewingRequest] = useState<RequestItem | null>(null);
    const [reviewingRequest, setReviewingRequest] = useState<RequestItem | null>(null);
    const [reviewDecisionNotes, setReviewDecisionNotes] = useState('');
    const [requestSearch, setRequestSearch] = useState('');
    const [requestStatusFilter, setRequestStatusFilter] = useState('ALL');
    const [previewSubtotal, setPreviewSubtotal] = useState('50.00');
    const [previewPercent, setPreviewPercent] = useState('12');
    const [actionError, setActionError] = useState<string | null>(null);
    const [step, setStep] = useState(1);
    const [stepError, setStepError] = useState<string | null>(null);
    const reasonForm = useForm({
        name: '',
        description: '',
        notes_required: false,
        display_order: 0,
    });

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
                    <div className="flex items-center gap-2">
                        <Button type="button" variant="outline" onClick={() => setReasonsOpen(true)}>
                            Manage Reasons ({reasons.length})
                        </Button>
                        <Button type="button" onClick={() => { setEditingPolicyId(null); form.reset(); setStep(1); setStepError(null); setWorkspaceOpen(true); }} className="bg-[#24432B] text-white">
                            <Plus className="w-4 h-4 mr-2" /> New Discount Policy
                        </Button>
                    </div>
                </div>

                {/* 4 Colourful Metric Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <ColorfulMetricCard title="Active Policies" value={metrics.active_policies} icon={ShieldCheck} variant="emerald" />
                    <ColorfulMetricCard title="Pending Approvals" value={metrics.pending_approvals} icon={Clock} variant="amber" />
                    <ColorfulMetricCard title="Approved Requests" value={metrics.approved_requests} icon={CheckCircle2} variant="blue" />
                    <ColorfulMetricCard title="Denied Requests" value={metrics.denied_requests} icon={XCircle} variant="coral" />
                </div>

                {/* Tabs */}
                {actionError && (
                    <div className="rounded-xl border border-rose-300 bg-rose-50 px-4 py-2.5 text-xs text-rose-700 flex items-center justify-between dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                        <span>{actionError}</span>
                        <button type="button" className="underline ml-4" onClick={() => setActionError(null)}>Dismiss</button>
                    </div>
                )}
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
                                    <div className="flex items-center gap-2 flex-wrap pt-2 border-t border-black/10 dark:border-white/10">
                                        <Button type="button" size="sm" variant="outline" onClick={() => setViewingPolicy(p)}>
                                            View
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => {
                                                setEditingPolicyId(p.id);
                                                form.setData({
                                                    name: p.name ?? '',
                                                    description: (p as any).description ?? '',
                                                    branch_id: p.branch_id ? String(p.branch_id) : '',
                                                    cashier_max_percentage_bps: p.cashier_max_percentage_bps ?? 1000,
                                                    cashier_max_fixed_pence: p.cashier_max_fixed_pence ?? 500,
                                                    supervisor_max_percentage_bps: p.supervisor_max_percentage_bps ?? 2500,
                                                    supervisor_max_fixed_pence: p.supervisor_max_fixed_pence ?? 2000,
                                                    offline_enabled: Boolean(p.offline_enabled),
                                                    offline_max_percentage_bps: (p as any).offline_max_percentage_bps ?? 1000,
                                                    offline_max_fixed_pence: (p as any).offline_max_fixed_pence ?? 500,
                                                });
                                                setStep(1);
                                                setStepError(null);
                                                setWorkspaceOpen(true);
                                            }}
                                        >
                                            Edit
                                        </Button>
                                        {p.status === 'active' ? (
                                            <Button type="button" size="sm" variant="outline" onClick={() => router.post(`/restaurant/pricing/manual-discounts/policies/${p.id}/deactivate`, {}, { preserveScroll: true })}>
                                                Deactivate
                                            </Button>
                                        ) : (
                                            <Button type="button" size="sm" variant="outline" onClick={() => router.post(`/restaurant/pricing/manual-discounts/policies/${p.id}/activate`, {}, { preserveScroll: true })}>
                                                <FileCheck className="w-3.5 h-3.5 mr-1.5" /> Activate
                                            </Button>
                                        )}
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            className="text-red-600"
                                            onClick={() => {
                                                if (window.confirm(`Delete policy "${p.name}"?`)) {
                                                    router.delete(`/restaurant/pricing/manual-discounts/policies/${p.id}`, { preserveScroll: true });
                                                }
                                            }}
                                        >
                                            Delete
                                        </Button>
                                    </div>
                                </AnimatedEntityCard>
                            ))
                        )}
                    </div>
                )}

                {tab === 'requests' && (() => {
                    const formatStatus = (s: string) => ({
                        PENDING_APPROVAL: { label: 'Pending approval', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' },
                        APPROVED: { label: 'Approved', cls: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' },
                        APPLIED: { label: 'Applied', cls: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' },
                        DENIED: { label: 'Denied', cls: 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' },
                        EXPIRED: { label: 'Expired', cls: 'bg-neutral-200 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300' },
                        CANCELLED: { label: 'Cancelled', cls: 'bg-neutral-200 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300' },
                    }[s] ?? { label: s, cls: 'bg-black/5 dark:bg-white/10' });

                    const filteredRequests = requests.filter((r) => {
                        if (requestStatusFilter !== 'ALL' && r.status !== requestStatusFilter) return false;
                        if (requestSearch.trim()) {
                            const q = requestSearch.toLowerCase();
                            return (
                                (r.request_uid ?? '').toLowerCase().includes(q)
                                || (r.cart_reference ?? '').toLowerCase().includes(q)
                                || (r.reason_category ?? '').toLowerCase().includes(q)
                            );
                        }
                        return true;
                    });

                    return (
                        <div className="space-y-3">
                            <div className="flex flex-col sm:flex-row gap-2">
                                <Input
                                    value={requestSearch}
                                    onChange={(e) => setRequestSearch(e.target.value)}
                                    placeholder="Search by reference, cart, or reason..."
                                    className="sm:max-w-xs"
                                />
                                <select
                                    value={requestStatusFilter}
                                    onChange={(e) => setRequestStatusFilter(e.target.value)}
                                    className="rounded-md border bg-background px-3 py-2 text-sm sm:w-48"
                                >
                                    <option value="ALL">All statuses</option>
                                    <option value="PENDING_APPROVAL">Pending approval</option>
                                    <option value="APPLIED">Applied</option>
                                    <option value="APPROVED">Approved</option>
                                    <option value="DENIED">Denied</option>
                                </select>
                            </div>

                            {filteredRequests.length === 0 ? (
                                <div className="p-6 rounded-2xl border text-sm text-neutral-500 text-center">No matching manual discount requests.</div>
                            ) : (
                                filteredRequests.map((r) => {
                                    const badge = formatStatus(r.status);
                                    return (
                                        <div key={r.id} className="p-4 rounded-xl border border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                            <div className="space-y-1 text-sm">
                                                <div className="font-mono text-xs text-neutral-500">{r.request_uid} • Cart {r.cart_reference}</div>
                                                <div className="font-semibold">
                                                    {r.discount_type === 'percentage' ? `${r.requested_value / 100}%` : `£${(r.requested_value / 100).toFixed(2)}`}
                                                    {' '}— Effective £{(r.effective_discount_pence / 100).toFixed(2)} on £{(r.eligible_subtotal_pence / 100).toFixed(2)}
                                                </div>
                                                <div className="text-xs text-neutral-600 dark:text-neutral-400">Reason: {r.reason_category} {r.reason_text ? `— ${r.reason_text}` : ''}</div>
                                            </div>
                                            <div className="flex items-center gap-2 flex-wrap">
                                                <span className={`text-xs px-2.5 py-1 rounded-full font-medium ${badge.cls}`}>{badge.label}</span>
                                                <Button type="button" size="sm" variant="outline" onClick={() => setViewingRequest(r)}>
                                                    Details
                                                </Button>
                                                {r.status === 'PENDING_APPROVAL' && (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        className="bg-[#24432B] text-white"
                                                        onClick={() => { setReviewDecisionNotes(''); setReviewingRequest(r); }}
                                                    >
                                                        Review Request
                                                    </Button>
                                                )}
                                            </div>
                                        </div>
                                    );
                                })
                            )}
                        </div>
                    );
                })()}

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

            {/* 6-Step Policy Workspace Modal (Design A — Three-Column) */}
            {workspaceOpen && (() => {
                const steps = [
                    { id: 1, title: 'Basic Information' },
                    { id: 2, title: 'Cashier Authority' },
                    { id: 3, title: 'Supervisor Approval' },
                    { id: 4, title: 'Eligibility & Reasons' },
                    { id: 5, title: 'Offline Policy' },
                    { id: 6, title: 'Review & Save' },
                ];
                const testSubPence = Math.round((Number(previewSubtotal) || 0) * 100);
                const testPct = Math.min(100, Math.max(0, Number(previewPercent) || 0));
                const testSavingPence = Math.round((testSubPence * testPct) / 100);
                const testPctBps = testPct * 100;
                const exceedsCashier = testPctBps > form.data.cashier_max_percentage_bps || testSavingPence > form.data.cashier_max_fixed_pence;
                const exceedsSupervisor = testPctBps > form.data.supervisor_max_percentage_bps || testSavingPence > form.data.supervisor_max_fixed_pence;

                return (
                    <div className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                        <div className="w-full max-w-[1300px] w-[96vw] max-h-[90dvh] rounded-2xl bg-[#FAF8F3] dark:bg-[#0D120E] border border-black/15 dark:border-white/15 flex flex-col overflow-hidden">
                            {/* Forest-green Header */}
                            <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between shrink-0">
                                <div className="flex items-center gap-3">
                                    <div className="h-9 w-9 rounded-xl bg-white/10 flex items-center justify-center font-bold">%</div>
                                    <div>
                                        <h2 className="text-lg font-bold">{editingPolicyId ? 'Edit Manual Discount Policy' : 'New Manual Discount Policy'}</h2>
                                        <p className="text-xs text-white/75">Staff authority and discount governance</p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-3">
                                    <span className="text-xs px-2.5 py-1 rounded-full bg-white/15 font-medium">Draft</span>
                                    <Button type="button" size="sm" variant="ghost" className="text-white hover:bg-white/10" onClick={() => setWorkspaceOpen(false)}>
                                        <X className="w-4 h-4" />
                                    </Button>
                                </div>
                            </div>

                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    if (editingPolicyId) {
                                        form.put(`/restaurant/pricing/manual-discounts/policies/${editingPolicyId}`, {
                                            preserveScroll: true,
                                            onSuccess: () => {
                                                setWorkspaceOpen(false);
                                                setEditingPolicyId(null);
                                                form.reset();
                                                setStep(1);
                                            },
                                        });
                                    } else {
                                        handleCreatePolicy(e);
                                    }
                                }}
                                className="flex-1 flex flex-col min-h-0"
                            >
                                <div className="flex-1 grid grid-cols-1 lg:grid-cols-[220px_1fr_300px] min-h-0 overflow-hidden">
                                    {/* Left 220px Step Navigation */}
                                    <aside className="border-b lg:border-b-0 lg:border-r border-black/10 dark:border-white/10 bg-[#F3EFE6] dark:bg-[#131914] p-4 space-y-1.5 overflow-y-auto">
                                        <div className="text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-2">Policy configuration</div>
                                        {steps.map((s) => {
                                            const active = step === s.id;
                                            return (
                                                <button
                                                    key={s.id}
                                                    type="button"
                                                    onClick={() => {
                                                        if (s.id > 1 && !form.data.name.trim()) {
                                                            setStepError('Policy Name is required before continuing.');
                                                            return;
                                                        }
                                                        setStepError(null);
                                                        setStep(s.id);
                                                    }}
                                                    className={`w-full flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-left transition ${
                                                        active
                                                            ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]'
                                                            : 'hover:bg-black/5 dark:hover:bg-white/5 text-foreground'
                                                    }`}
                                                >
                                                    <span className={`h-5 w-5 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0 ${
                                                        active ? 'bg-white/20' : 'bg-black/10 dark:bg-white/10'
                                                    }`}>{s.id}</span>
                                                    <span className="truncate">{s.title}</span>
                                                </button>
                                            );
                                        })}
                                    </aside>

                                    {/* Center Scrollable Form */}
                                    <div className="p-6 overflow-y-auto space-y-4">
                                        {step === 1 && (
                                            <div className="space-y-4">
                                                <h3 className="text-base font-bold">Basic Information</h3>
                                                <div>
                                                    <Label>Policy Name</Label>
                                                    <Input required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="e.g. Standard Branch Discount Policy" />
                                                </div>
                                                <div>
                                                    <Label>Description</Label>
                                                    <Input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} placeholder="Scope and governance notes" />
                                                </div>
                                                <div>
                                                    <Label>Branch Scope</Label>
                                                    <select className="mt-1 w-full rounded-md border px-3 py-2 text-sm bg-white dark:bg-[#171F16]" value={form.data.branch_id} onChange={(e) => form.setData('branch_id', e.target.value)}>
                                                        <option value="">All Branches</option>
                                                        {branches.map((b) => (
                                                            <option key={b.id} value={String(b.id)}>{b.name}</option>
                                                        ))}
                                                    </select>
                                                </div>
                                            </div>
                                        )}

                                        {step === 2 && (
                                            <div className="space-y-4">
                                                <h3 className="text-base font-bold">Cashier Authority</h3>
                                                <div>
                                                    <Label>Maximum cashier percentage discount: {form.data.cashier_max_percentage_bps / 100}%</Label>
                                                    <input
                                                        type="range"
                                                        min={0}
                                                        max={3000}
                                                        step={100}
                                                        value={form.data.cashier_max_percentage_bps}
                                                        onChange={(e) => form.setData('cashier_max_percentage_bps', Number(e.target.value))}
                                                        className="w-full mt-2 accent-[#24432B]"
                                                    />
                                                </div>
                                                <div>
                                                    <Label>Maximum fixed discount (pence, e.g. 500 = £5.00)</Label>
                                                    <Input type="number" min={0} value={form.data.cashier_max_fixed_pence} onChange={(e) => form.setData('cashier_max_fixed_pence', Number(e.target.value))} />
                                                </div>
                                                <div className="rounded-xl bg-[#D5E8B7]/50 dark:bg-[#1E3823]/40 p-3 text-xs text-[#1E3823] dark:text-[#CADFA4]">
                                                    Requests exceeding applicable cashier authority require further approval or rejection.
                                                </div>
                                            </div>
                                        )}

                                        {step === 3 && (
                                            <div className="space-y-4">
                                                <h3 className="text-base font-bold">Supervisor Approval</h3>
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

                                        {step === 4 && (
                                            <div className="space-y-4">
                                                <h3 className="text-base font-bold">Eligibility &amp; Reasons</h3>
                                                <div className="rounded-xl border bg-white dark:bg-[#171F16] p-4 text-xs text-muted-foreground">
                                                    Configured discount reasons ({reasons.length}) are enforced in the POS Manual Discount dialog.
                                                </div>
                                            </div>
                                        )}

                                        {step === 5 && (
                                            <div className="space-y-4">
                                                <h3 className="text-base font-bold">Offline Policy</h3>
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
                                            <div className="space-y-4">
                                                <h3 className="text-base font-bold">Review &amp; Save</h3>
                                                <div className="p-4 rounded-xl border bg-white dark:bg-[#171F16] text-sm space-y-1.5">
                                                    <div><strong>Name:</strong> {form.data.name || '—'}</div>
                                                    <div><strong>Cashier Limit:</strong> {form.data.cashier_max_percentage_bps / 100}% / £{(form.data.cashier_max_fixed_pence / 100).toFixed(2)}</div>
                                                    <div><strong>Supervisor Ceiling:</strong> {form.data.supervisor_max_percentage_bps / 100}% / £{(form.data.supervisor_max_fixed_pence / 100).toFixed(2)}</div>
                                                    <div><strong>Offline:</strong> {form.data.offline_enabled ? 'Enabled (Bounded)' : 'Disabled'}</div>
                                                </div>
                                            </div>
                                        )}

                                        {stepError && (
                                            <div className="rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                                {stepError}
                                            </div>
                                        )}
                                    </div>

                                    {/* Right 300px Live Policy Preview */}
                                    <aside className="hidden lg:block border-l border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] p-5 space-y-4 overflow-y-auto">
                                        <div className="font-bold text-sm">Live Policy Preview</div>
                                        <div>
                                            <div className="text-xs text-muted-foreground">Test eligible subtotal</div>
                                            <div className="text-xl font-bold mt-0.5">£{(testSubPence / 100).toFixed(2)}</div>
                                            <Input type="number" min="1" step="0.01" value={previewSubtotal} onChange={(e) => setPreviewSubtotal(e.target.value)} className="mt-1.5 h-8 text-xs" />
                                        </div>
                                        <div>
                                            <div className="text-xs text-muted-foreground">Requested discount: {testPct}%</div>
                                            <input type="range" min={0} max={30} value={testPct} onChange={(e) => setPreviewPercent(e.target.value)} className="w-full mt-1.5 accent-[#24432B]" />
                                        </div>
                                        <div className="flex justify-between items-center text-sm pt-2 border-t">
                                            <span className="text-muted-foreground">Requested saving</span>
                                            <span className="font-bold">£{(testSavingPence / 100).toFixed(2)}</span>
                                        </div>
                                        <div className={`text-xs px-2.5 py-1 rounded-full font-medium inline-block ${
                                            exceedsSupervisor
                                                ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300'
                                                : exceedsCashier
                                                    ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
                                                    : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                                        }`}>
                                            {exceedsSupervisor ? 'Exceeds supervisor ceiling' : exceedsCashier ? 'Supervisor approval required' : 'Within cashier authority'}
                                        </div>
                                        <div className="space-y-2 pt-2 border-t text-xs">
                                            <div>
                                                <div className="text-muted-foreground">Cashier limit</div>
                                                <div className="font-semibold">{form.data.cashier_max_percentage_bps / 100}% / £{(form.data.cashier_max_fixed_pence / 100).toFixed(2)}</div>
                                            </div>
                                            <div>
                                                <div className="text-muted-foreground">Supervisor ceiling</div>
                                                <div className="font-semibold">{form.data.supervisor_max_percentage_bps / 100}% / £{(form.data.supervisor_max_fixed_pence / 100).toFixed(2)}</div>
                                            </div>
                                        </div>
                                    </aside>
                                </div>

                                {/* Fixed Footer */}
                                <div className="px-6 py-3.5 border-t border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] flex items-center justify-between shrink-0">
                                    <Button type="button" variant="outline" disabled={step === 1} onClick={() => { setStepError(null); setStep((s) => Math.max(1, s - 1)); }}>
                                        Back
                                    </Button>
                                    <span className="text-xs text-muted-foreground">Step {step} of 6</span>
                                    {step < 6 ? (
                                        <Button
                                            key="continue-btn"
                                            type="button"
                                            className="bg-[#24432B] text-white"
                                            onClick={(e) => {
                                                e.preventDefault();
                                                if (step === 1 && !form.data.name.trim()) {
                                                    setStepError('Policy Name is required before continuing.');
                                                    return;
                                                }
                                                setStepError(null);
                                                setStep((s) => Math.min(6, s + 1));
                                            }}
                                        >
                                            Continue →
                                        </Button>
                                    ) : (
                                        <Button key="submit-btn" type="submit" className="bg-[#24432B] text-white" disabled={form.processing}>
                                            Save Draft Policy
                                        </Button>
                                    )}
                                </div>
                            </form>
                        </div>
                    </div>
                );
            })()}
            {/* Manage Discount Reasons Modal */}
            {reasonsOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-xl rounded-2xl bg-[#FAF8F3] dark:bg-[#0D120E] border p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
                        <div className="flex items-center justify-between">
                            <div>
                                <h2 className="text-lg font-bold">Manage Discount Reasons</h2>
                                <p className="text-xs text-muted-foreground">Configure reasons required when cashiers apply manual discounts.</p>
                            </div>
                            <Button type="button" variant="ghost" size="sm" onClick={() => setReasonsOpen(false)}>Close</Button>
                        </div>

                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                reasonForm.post('/restaurant/pricing/manual-discounts/reasons', {
                                    preserveScroll: true,
                                    onSuccess: () => reasonForm.reset(),
                                });
                            }}
                            className="rounded-xl border bg-white dark:bg-[#171F16] p-4 space-y-3"
                        >
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <Label>Reason Name</Label>
                                    <Input
                                        required
                                        value={reasonForm.data.name}
                                        onChange={(e) => reasonForm.setData('name', e.target.value)}
                                        placeholder="e.g. Customer Goodwill"
                                    />
                                </div>
                                <div>
                                    <Label>Description (optional)</Label>
                                    <Input
                                        value={reasonForm.data.description}
                                        onChange={(e) => reasonForm.setData('description', e.target.value)}
                                        placeholder="Short explanation"
                                    />
                                </div>
                            </div>
                            <div className="flex items-center justify-between">
                                <label className="flex items-center gap-2 text-xs font-medium">
                                    <input
                                        type="checkbox"
                                        checked={reasonForm.data.notes_required}
                                        onChange={(e) => reasonForm.setData('notes_required', e.target.checked)}
                                    />
                                    Require additional notes
                                </label>
                                <Button type="submit" size="sm" className="bg-[#24432B] text-white" disabled={reasonForm.processing}>
                                    Add Reason
                                </Button>
                            </div>
                        </form>

                        <div className="space-y-2">
                            {reasons.length === 0 ? (
                                <div className="text-center text-xs text-muted-foreground py-6 border rounded-xl">
                                    No discount reasons configured yet.
                                </div>
                            ) : (
                                reasons.map((r) => (
                                    <div key={r.id} className="flex items-center justify-between rounded-xl border bg-white dark:bg-[#171F16] p-3 text-sm">
                                        <div>
                                            <div className="font-semibold flex items-center gap-2">
                                                {r.name}
                                                {r.notes_required && (
                                                    <span className="text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                                        Notes required
                                                    </span>
                                                )}
                                            </div>
                                            {r.description && <div className="text-xs text-muted-foreground">{r.description}</div>}
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => router.post(`/restaurant/pricing/manual-discounts/reasons/${r.id}/toggle`, {}, { preserveScroll: true })}
                                        >
                                            {r.is_active ? 'Active' : 'Inactive'}
                                        </Button>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>
            )}
            {/* View Policy Modal */}
            {viewingPolicy && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-xl rounded-2xl bg-[#FAF8F3] dark:bg-[#0D120E] border p-6 space-y-4">
                        <div className="flex items-center justify-between">
                            <div>
                                <div className="text-xs font-mono text-muted-foreground">v{viewingPolicy.version_number} • {viewingPolicy.status}</div>
                                <h2 className="text-lg font-bold">{viewingPolicy.name}</h2>
                            </div>
                            <Button type="button" variant="ghost" size="sm" onClick={() => setViewingPolicy(null)}>Close</Button>
                        </div>
                        <div className="rounded-xl border bg-white dark:bg-[#171F16] p-4 space-y-2 text-sm">
                            <div><strong>Branch Scope:</strong> {viewingPolicy.branch_id ? `Branch #${viewingPolicy.branch_id}` : 'All Branches'}</div>
                            <div><strong>Cashier Limit:</strong> {viewingPolicy.cashier_max_percentage_bps != null ? `${viewingPolicy.cashier_max_percentage_bps / 100}%` : '—'} / {viewingPolicy.cashier_max_fixed_pence != null ? `£${(viewingPolicy.cashier_max_fixed_pence / 100).toFixed(2)}` : '—'}</div>
                            <div><strong>Supervisor Ceiling:</strong> {viewingPolicy.supervisor_max_percentage_bps != null ? `${viewingPolicy.supervisor_max_percentage_bps / 100}%` : '—'} / {viewingPolicy.supervisor_max_fixed_pence != null ? `£${(viewingPolicy.supervisor_max_fixed_pence / 100).toFixed(2)}` : '—'}</div>
                            <div><strong>Offline Policy:</strong> {viewingPolicy.offline_enabled ? 'Enabled (Bounded)' : 'Disabled'}</div>
                        </div>
                        <div className="flex justify-end">
                            <Button type="button" variant="outline" onClick={() => setViewingPolicy(null)}>Close</Button>
                        </div>
                    </div>
                </div>
            )}
            {/* Request Details Modal (R060.1) */}
            {viewingRequest && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-lg rounded-2xl bg-[#FAF8F3] dark:bg-[#0D120E] border p-6 space-y-4">
                        <div className="flex items-center justify-between">
                            <div>
                                <div className="text-xs font-mono text-muted-foreground">{viewingRequest.request_uid}</div>
                                <h2 className="text-lg font-bold">Discount Request Details</h2>
                            </div>
                            <Button type="button" variant="ghost" size="sm" onClick={() => setViewingRequest(null)}>Close</Button>
                        </div>
                        <div className="rounded-xl border bg-white dark:bg-[#171F16] p-4 space-y-2 text-sm">
                            <div><strong>Cart Reference:</strong> {viewingRequest.cart_reference}</div>
                            <div><strong>Status:</strong> {viewingRequest.status}</div>
                            <div><strong>Requested:</strong> {viewingRequest.discount_type === 'percentage' ? `${viewingRequest.requested_value / 100}%` : `£${(viewingRequest.requested_value / 100).toFixed(2)}`}</div>
                            <div><strong>Eligible Subtotal:</strong> £{(viewingRequest.eligible_subtotal_pence / 100).toFixed(2)}</div>
                            <div><strong>Effective Saving:</strong> £{(viewingRequest.effective_discount_pence / 100).toFixed(2)}</div>
                            <div><strong>Reason:</strong> {viewingRequest.reason_category}</div>
                            {viewingRequest.reason_text && <div><strong>Notes:</strong> {viewingRequest.reason_text}</div>}
                        </div>
                        <div className="flex justify-end">
                            <Button type="button" variant="outline" onClick={() => setViewingRequest(null)}>Close</Button>
                        </div>
                    </div>
                </div>
            )}
            {/* Supervisor Review Workspace Modal (Design 4) */}
            {reviewingRequest && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-lg rounded-2xl bg-[#FAF8F3] dark:bg-[#0D120E] border overflow-hidden">
                        <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between">
                            <div>
                                <h2 className="text-base font-bold">Review Discount Request</h2>
                                <p className="text-xs text-white/75 font-mono">{reviewingRequest.request_uid}</p>
                            </div>
                            <Button type="button" size="sm" variant="ghost" className="text-white hover:bg-white/10" onClick={() => setReviewingRequest(null)}>
                                <X className="w-4 h-4" />
                            </Button>
                        </div>
                        <div className="p-6 space-y-4">
                            <div className="grid grid-cols-2 gap-3 text-sm">
                                <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3">
                                    <div className="text-xs text-muted-foreground">Eligible subtotal</div>
                                    <div className="text-lg font-bold">£{(reviewingRequest.eligible_subtotal_pence / 100).toFixed(2)}</div>
                                </div>
                                <div className="rounded-xl border bg-amber-50 dark:bg-amber-950/30 p-3">
                                    <div className="text-xs text-amber-800 dark:text-amber-300">Requested saving</div>
                                    <div className="text-lg font-bold text-amber-900 dark:text-amber-200">£{(reviewingRequest.effective_discount_pence / 100).toFixed(2)}</div>
                                </div>
                                <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3">
                                    <div className="text-xs text-muted-foreground">Requested discount</div>
                                    <div className="text-lg font-bold">{reviewingRequest.discount_type === 'percentage' ? `${reviewingRequest.requested_value / 100}%` : `£${(reviewingRequest.requested_value / 100).toFixed(2)}`}</div>
                                </div>
                                <div className="rounded-xl border bg-emerald-50 dark:bg-emerald-950/30 p-3">
                                    <div className="text-xs text-emerald-800 dark:text-emerald-300">Proposed payable</div>
                                    <div className="text-lg font-bold text-emerald-900 dark:text-emerald-200">£{((reviewingRequest.eligible_subtotal_pence - reviewingRequest.effective_discount_pence) / 100).toFixed(2)}</div>
                                </div>
                            </div>

                            <div className="text-xs flex justify-between">
                                <span className="text-muted-foreground">Reason</span>
                                <span className="font-semibold">{reviewingRequest.reason_category}</span>
                            </div>

                            <div className="rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 px-3 py-2 text-xs text-amber-800 dark:text-amber-300">
                                Independent supervisor authorisation is required.
                            </div>

                            <div>
                                <Label>Supervisor decision notes</Label>
                                <Input value={reviewDecisionNotes} onChange={(e) => setReviewDecisionNotes(e.target.value)} placeholder="Enter the required decision reason..." />
                            </div>

                            <div className="grid grid-cols-2 gap-2 pt-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="text-red-600"
                                    onClick={() => {
                                        router.post(`/restaurant/pricing/manual-discounts/requests/${reviewingRequest.id}/deny`, {
                                            denial_reason: reviewDecisionNotes.trim() || 'Denied by supervisor',
                                        }, {
                                            preserveScroll: true,
                                            onSuccess: () => setReviewingRequest(null),
                                            onError: (errs) => {
                                                setActionError(Object.values(errs).flat().join(' ') || 'Denial failed.');
                                                setReviewingRequest(null);
                                            },
                                        });
                                    }}
                                >
                                    Deny Request
                                </Button>
                                <Button
                                    type="button"
                                    className="bg-[#24432B] text-white"
                                    onClick={() => {
                                        router.post(`/restaurant/pricing/manual-discounts/requests/${reviewingRequest.id}/approve`, {
                                            notes: reviewDecisionNotes.trim(),
                                        }, {
                                            preserveScroll: true,
                                            onSuccess: () => setReviewingRequest(null),
                                            onError: (errs) => {
                                                setActionError(Object.values(errs).flat().join(' ') || 'Approval failed.');
                                                setReviewingRequest(null);
                                            },
                                        });
                                    }}
                                >
                                    Approve Request
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
