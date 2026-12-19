import { Head, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    ClipboardList,
    FileCheck,
    Percent,
    Plus,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';
import React, { useState } from 'react';
import { AnimatedEntityCard } from '@/components/shared/animated-entity-card';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import TaxClassificationWorkspace from '../../components/TaxClassificationWorkspace';

interface Props {
    registration: {
        legal_business_name: string;
        registration_status: string;
        vat_number?: string | null;
        evidence_reference?: string | null;
        review_status: string;
        version_number: number;
    } | null;
    rates: Array<{
        id: number;
        code: string;
        name: string;
        treatment_category: string;
        rate_bps: number;
        effective_from: string;
        effective_to?: string | null;
        status: string;
    }>;
    classifications: Array<{
        id: number;
        code: string;
        name: string;
        eat_in_treatment: string;
        takeaway_treatment: string;
        delivery_treatment: string;
        supply_type: string;
        review_status: string;
        version_number: number;
    }>;
    products: Array<{ id: number; name: string; sku: string; product_type: string }>;
    metrics: {
        standard_rate_bps: number | null;
        reduced_rate_bps: number | null;
        zero_rate_bps: number | null;
        registration_status: string;
        registration_status_label: string;
        reviewed_rules: number;
        pending_reviews: number;
    };
}

const TABS = [
    'Tax Rules & Classifications',
    'VAT Registration',
    'Effective-Dated Rates',
    'Product Assignments',
    'Accountant Review',
    'Tax Policy Simulator',
    'Version History',
];

export default function VatManagement({ registration, rates, classifications, products, metrics }: Props) {
    const [activeTab, setActiveTab] = useState('Tax Rules & Classifications');
    const [workspaceOpen, setWorkspaceOpen] = useState(false);
    const [simClassId, setSimClassId] = useState<string>(classifications[0] ? String(classifications[0].id) : '');
    const [simContext, setSimContext] = useState<'eat_in' | 'takeaway' | 'collection' | 'delivery'>('eat_in');
    const [simProduct, setSimProduct] = useState<string>(products[0]?.name ?? 'Cold Sandwich (Fixture)');
    const [simResult, setSimResult] = useState<any>(null);

    const regForm = useForm({
        legal_business_name: registration?.legal_business_name ?? '',
        registration_status: registration?.registration_status ?? 'unknown',
        vat_number: registration?.vat_number ?? '',
        evidence_reference: registration?.evidence_reference ?? '',
    });

    const handleRunSim = async () => {
        const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';
        const res = await fetch('/restaurant/pricing/vat/simulate', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({
                classification_id: simClassId ? Number(simClassId) : null,
                supply_context: simContext,
            }),
        });
        if (res.ok) {
            setSimResult(await res.json());
        }
    };

    const stdLabel = metrics.standard_rate_bps !== null ? `${(metrics.standard_rate_bps / 100).toFixed(0)}%` : 'Not Configured';
    const redLabel = metrics.reduced_rate_bps !== null ? `${(metrics.reduced_rate_bps / 100).toFixed(0)}%` : 'Not Configured';
    const zeroLabel = metrics.zero_rate_bps !== null ? `${(metrics.zero_rate_bps / 100).toFixed(0)}%` : 'Not Configured';

    return (
        <>
            <Head title="VAT Management" />

            <div className="p-6 space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                            UK VAT Policy & Tax Management
                        </h1>
                        <p className="text-sm text-neutral-600 dark:text-neutral-400">
                            Effective-dated VAT rates, registration status, eat-in/takeaway supply context & accountant review.
                        </p>
                    </div>
                    <Button type="button" onClick={() => setWorkspaceOpen(true)} className="bg-[#24432B] text-white">
                        <Plus className="w-4 h-4 mr-2" /> Add Tax Classification
                    </Button>
                </div>

                {/* 6 Colourful Metric Cards (No numeric 0 or NaN for Registration Status or unconfigured rates) */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                    <div className="rounded-2xl p-4 bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] dark:from-[#263D24] dark:to-[#405C32] flex flex-col justify-between">
                        <div className="flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-neutral-700 dark:text-neutral-200">
                            <span>Standard VAT Rate</span>
                            <Percent className="w-4 h-4" />
                        </div>
                        <div className="text-2xl font-bold text-[#24432B] dark:text-[#CADFA4] mt-2">{stdLabel}</div>
                        <div className="text-xs text-neutral-600 dark:text-neutral-300 mt-0.5">{metrics.standard_rate_bps !== null ? `${metrics.standard_rate_bps} bps` : 'Reference 20%'}</div>
                    </div>
                    <div className="rounded-2xl p-4 bg-gradient-to-br from-[#DBEAFE] to-[#93C5FD] dark:from-[#1D3557] dark:to-[#294D78] flex flex-col justify-between">
                        <div className="flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-blue-900 dark:text-blue-200">
                            <span>Reduced VAT Rate</span>
                            <Percent className="w-4 h-4" />
                        </div>
                        <div className="text-2xl font-bold text-blue-950 dark:text-white mt-2">{redLabel}</div>
                        <div className="text-xs text-blue-800 dark:text-blue-200 mt-0.5">{metrics.reduced_rate_bps !== null ? `${metrics.reduced_rate_bps} bps` : 'Reference 5%'}</div>
                    </div>
                    <div className="rounded-2xl p-4 bg-gradient-to-br from-[#D1FAE5] to-[#86D7B5] dark:from-[#143D32] dark:to-[#205C47] flex flex-col justify-between">
                        <div className="flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-emerald-900 dark:text-emerald-200">
                            <span>Zero VAT Rate</span>
                            <Percent className="w-4 h-4" />
                        </div>
                        <div className="text-2xl font-bold text-emerald-950 dark:text-white mt-2">{zeroLabel}</div>
                        <div className="text-xs text-emerald-800 dark:text-emerald-200 mt-0.5">{metrics.zero_rate_bps !== null ? `${metrics.zero_rate_bps} bps` : 'Reference 0%'}</div>
                    </div>
                    <div className="rounded-2xl p-4 bg-gradient-to-br from-[#FEF3C7] to-[#F5D477] dark:from-[#493B18] dark:to-[#675321] flex flex-col justify-between">
                        <div className="flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-amber-900 dark:text-amber-200">
                            <span>Registration Status</span>
                            <ShieldCheck className="w-4 h-4" />
                        </div>
                        <div className="text-xl font-bold text-amber-950 dark:text-white mt-2">{metrics.registration_status_label}</div>
                        <div className="text-xs text-amber-800 dark:text-amber-200 mt-0.5">{registration?.vat_number ?? 'No VAT number'}</div>
                    </div>
                    <ColorfulMetricCard title="Reviewed Tax Rules" value={metrics.reviewed_rules} icon={FileCheck} variant="violet" />
                    <ColorfulMetricCard title="Pending Reviews" value={metrics.pending_reviews} icon={ClipboardList} variant="coral" />
                </div>

                {/* Tabs */}
                <div className="flex flex-wrap gap-2 border-b border-black/10 dark:border-white/10 pb-2">
                    {TABS.map((tab) => (
                        <button
                            key={tab}
                            type="button"
                            onClick={() => setActiveTab(tab)}
                            className={`px-4 py-2 rounded-xl text-sm font-medium transition-colors ${
                                activeTab === tab
                                    ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]'
                                    : 'text-neutral-600 dark:text-neutral-400 hover:bg-black/5 dark:hover:bg-white/5'
                            }`}
                        >
                            {tab}
                        </button>
                    ))}
                </div>

                {activeTab === 'Tax Rules & Classifications' && (
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        {classifications.length === 0 ? (
                            <div className="col-span-full p-6 rounded-2xl border border-black/10 dark:border-white/10 text-sm text-neutral-500 text-center">
                                No tax classifications created yet. Click <strong>Add Tax Classification</strong> to create a draft.
                            </div>
                        ) : (
                            classifications.map((c) => (
                                <AnimatedEntityCard key={c.id} className="p-5 space-y-3">
                                    <div className="flex items-start justify-between">
                                        <div>
                                            <div className="text-xs font-mono text-neutral-500">{c.code} • v{c.version_number}</div>
                                            <h3 className="text-lg font-bold mt-0.5">{c.name}</h3>
                                        </div>
                                        <span className="text-xs px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/10">{c.review_status}</span>
                                    </div>
                                    <div className="text-xs space-y-1 text-neutral-600 dark:text-neutral-300">
                                        <div>Eat-in: <strong>{c.eat_in_treatment}</strong></div>
                                        <div>Takeaway: <strong>{c.takeaway_treatment}</strong></div>
                                        <div>Delivery: <strong>{c.delivery_treatment}</strong></div>
                                        <div>Supply Type: <strong>{c.supply_type}</strong></div>
                                    </div>
                                </AnimatedEntityCard>
                            ))
                        )}
                    </div>
                )}

                {activeTab === 'VAT Registration' && (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            regForm.post('/restaurant/pricing/vat/registration');
                        }}
                        className="max-w-2xl p-6 rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] space-y-4"
                    >
                        <h3 className="text-base font-semibold">Legal Business VAT Registration</h3>
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <Label>Legal Business Name</Label>
                                <Input value={regForm.data.legal_business_name} onChange={(e) => regForm.setData('legal_business_name', e.target.value)} required />
                            </div>
                            <div>
                                <Label>Registration Status</Label>
                                <select
                                    value={regForm.data.registration_status}
                                    onChange={(e) => regForm.setData('registration_status', e.target.value)}
                                    className="w-full h-10 rounded-xl border border-black/15 dark:border-white/15 bg-white dark:bg-[#0D120E] px-3 text-sm"
                                >
                                    <option value="unknown">Not Assessed (Unknown)</option>
                                    <option value="not_registered">Not Registered (Below Threshold)</option>
                                    <option value="required_pending">Registration Required / Pending</option>
                                    <option value="registered">VAT Registered</option>
                                    <option value="deregistered">Deregistered</option>
                                    <option value="exempt">Exempt</option>
                                </select>
                            </div>
                            <div>
                                <Label>UK VAT Number (9 or 12 digits)</Label>
                                <Input value={regForm.data.vat_number} onChange={(e) => regForm.setData('vat_number', e.target.value)} placeholder="e.g. GB123456789" />
                            </div>
                            <div>
                                <Label>Evidence Reference</Label>
                                <Input value={regForm.data.evidence_reference} onChange={(e) => regForm.setData('evidence_reference', e.target.value)} />
                            </div>
                        </div>
                        <Button type="submit" disabled={regForm.processing} className="bg-[#24432B] text-white">
                            Save Registration Draft
                        </Button>
                    </form>
                )}

                {activeTab === 'Effective-Dated Rates' && (
                    <div className="space-y-3">
                        {rates.length === 0 ? (
                            <div className="p-6 rounded-2xl border border-black/10 dark:border-white/10 text-sm text-neutral-500 text-center">
                                No effective-dated VAT rates configured for this business yet.
                            </div>
                        ) : (
                            rates.map((r) => (
                                <div key={r.id} className="p-4 rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] flex items-center justify-between text-sm">
                                    <div>
                                        <div className="font-bold">{r.name} ({r.code})</div>
                                        <div className="text-xs text-neutral-500">{r.treatment_category} • Effective from {r.effective_from}</div>
                                    </div>
                                    <div className="font-bold text-[#24432B] dark:text-[#CADFA4]">{(r.rate_bps / 100).toFixed(2)}% ({r.rate_bps} bps)</div>
                                </div>
                            ))
                        )}
                    </div>
                )}

                {activeTab === 'Product Assignments' && (
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        {products.map((p) => (
                            <div key={p.id} className="p-4 rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] flex items-center justify-between text-sm">
                                <div>
                                    <div className="font-semibold">{p.name}</div>
                                    <div className="text-xs text-neutral-500">{p.sku} • {p.product_type}</div>
                                </div>
                                <span className="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Unassigned</span>
                            </div>
                        ))}
                    </div>
                )}

                {activeTab === 'Accountant Review' && (
                    <div className="p-6 rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] text-sm text-neutral-600 dark:text-neutral-300">
                        Accountant review is required before any tax classification or VAT registration becomes operationally ready for real sales.
                    </div>
                )}

                {activeTab === 'Tax Policy Simulator' && (
                    <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <div className="lg:col-span-4 p-4 rounded-2xl border border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] space-y-2">
                            <div className="text-xs font-semibold uppercase text-neutral-500">1. Product Selection</div>
                            <select value={simProduct} onChange={(e) => setSimProduct(e.target.value)} className="w-full h-10 rounded-xl border px-3 text-sm bg-white dark:bg-[#0D120E]">
                                {products.map((p) => (
                                    <option key={p.id} value={p.name}>{p.name} ({p.sku})</option>
                                ))}
                                <option value="Cold Sandwich (Fixture)">Cold Sandwich (Fixture)</option>
                            </select>
                        </div>
                        <div className="lg:col-span-4 p-4 rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] space-y-3">
                            <div className="text-xs font-semibold uppercase text-neutral-500">2. Supply Context & Classification</div>
                            <select value={simClassId} onChange={(e) => setSimClassId(e.target.value)} className="w-full h-10 rounded-xl border px-3 text-sm bg-white dark:bg-[#0D120E]">
                                <option value="">-- Unresolved / Missing --</option>
                                {classifications.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                            <select value={simContext} onChange={(e) => setSimContext(e.target.value as any)} className="w-full h-10 rounded-xl border px-3 text-sm bg-white dark:bg-[#0D120E]">
                                <option value="eat_in">Eat-in</option>
                                <option value="takeaway">Takeaway</option>
                                <option value="collection">Collection</option>
                                <option value="delivery">Delivery</option>
                            </select>
                            <Button type="button" onClick={handleRunSim} className="w-full bg-[#24432B] text-white">
                                <Sparkles className="w-4 h-4 mr-2" /> Resolve Tax Policy
                            </Button>
                        </div>
                        <div className="lg:col-span-4 p-4 rounded-2xl border border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] space-y-2">
                            <div className="text-xs font-semibold uppercase text-neutral-500">3. Tax Resolution</div>
                            {!simResult ? (
                                <p className="text-xs text-neutral-500">Run resolution to inspect applicable tax treatment and blockers.</p>
                            ) : (
                                <div className="space-y-2 text-sm">
                                    <div className="flex items-center gap-2 font-semibold">
                                        {simResult.operationally_ready ? <CheckCircle2 className="w-4 h-4 text-emerald-600" /> : <ShieldAlert className="w-4 h-4 text-amber-600" />}
                                        {simResult.tax_treatment} ({simResult.rate_bps !== null ? `${simResult.rate_bps / 100}%` : 'Unresolved'})
                                    </div>
                                    <div className="text-xs text-neutral-500">Registration: {simResult.registration_status}</div>
                                    {simResult.blocking_reasons?.length > 0 && (
                                        <div className="text-xs text-red-600">{simResult.blocking_reasons.join(' • ')}</div>
                                    )}
                                    <div className="text-xs text-neutral-500">{simResult.stage_note}</div>
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {activeTab === 'Version History' && (
                    <div className="p-6 rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] text-sm text-neutral-500">
                        Immutable historical rate and classification versions are preserved for audit and R048 VAT calculations.
                    </div>
                )}
            </div>

            <TaxClassificationWorkspace
                open={workspaceOpen}
                onClose={() => setWorkspaceOpen(false)}
                products={products}
            />
        </>
    );
}
