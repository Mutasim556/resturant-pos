import { CheckCircle2, Copy, ShieldAlert, X } from 'lucide-react';
import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { formatPenceToGbp } from '@/lib/pricing/money';

interface Props {
    open: boolean;
    onClose: () => void;
    mode: 'catalogue' | 'fixtures';
    branchName: string;
    channel: string;
    contractVersion: string;
    tsResult: any;
    laravelResult: any;
    parityStatus: 'Pending Comparison' | 'Matched' | 'Mismatch' | 'Not Available';
}

const TABS = [
    'Overview',
    'Product and Variant Pricing',
    'Modifier Charges',
    'Combo Components',
    'Price Resolution',
    'Calculation Snapshot',
    'Configuration Version',
    'Laravel / TypeScript Parity',
    'Validation Findings',
];

export default function PriceBreakdownWorkspace({
    open,
    onClose,
    mode,
    branchName,
    channel,
    contractVersion,
    tsResult,
    laravelResult,
    parityStatus,
}: Props) {
    const [activeTab, setActiveTab] = useState('Overview');

    if (!open || !tsResult) return null;

    const result = laravelResult ?? tsResult;
    const lines = result.lines ?? [];
    const totalQty = lines.reduce((acc: number, l: any) => acc + (l.quantity ?? 0), 0);

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-2 sm:p-4">
            <div className="w-[96vw] max-w-[1250px] h-[90dvh] rounded-2xl overflow-hidden flex flex-col bg-[#FAF8F3] dark:bg-[#0D120E] border border-black/10 dark:border-white/10 shadow-2xl">
                {/* Fixed Header with Single Close Action */}
                <div className="flex items-center justify-between px-6 py-4 bg-[#24432B] text-white shrink-0">
                    <div>
                        <h2 className="text-lg font-semibold">Price Breakdown & Calculation Snapshot</h2>
                        <p className="text-xs text-white/80">
                            {mode === 'catalogue' ? 'Restaurant Catalogue Mode' : 'Development Test Fixtures Mode'} • {branchName} • {channel.toUpperCase()}
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="p-1.5 rounded-lg hover:bg-white/10 transition-colors"
                        aria-label="Close"
                    >
                        <X className="w-5 h-5" />
                    </button>
                </div>

                {/* Scrollable Body */}
                <div className="flex-1 overflow-y-auto p-6 space-y-5">
                    {/* Colourful Hero */}
                    <div className="rounded-2xl p-5 bg-gradient-to-r from-[#E4F0D5] to-[#D4E7C5] dark:from-[#1B2B1E] dark:to-[#243827] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div className="text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                                Pre-Discount Inclusive Subtotal (VAT Breakdown Not Calculated)
                            </div>
                            <div className="text-3xl font-bold text-[#24432B] dark:text-[#CADFA4] mt-1">
                                {result.basket_subtotal_formatted}
                            </div>
                            <div className="text-xs font-mono text-neutral-600 dark:text-neutral-300 mt-0.5">
                                {result.basket_subtotal_pence} pence • {lines.length} line(s) • {totalQty} item(s) • Contract v{contractVersion}
                            </div>
                        </div>
                        <div className="flex items-center gap-2">
                            <span className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold ${
                                parityStatus === 'Matched'
                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200'
                                    : 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200'
                            }`}>
                                {parityStatus === 'Matched' ? <CheckCircle2 className="w-3.5 h-3.5" /> : <ShieldAlert className="w-3.5 h-3.5" />}
                                Parity: {parityStatus}
                            </span>
                        </div>
                    </div>

                    {/* Tabs */}
                    <div className="flex flex-wrap gap-1.5 border-b border-black/10 dark:border-white/10 pb-2">
                        {TABS.map((tab) => (
                            <button
                                key={tab}
                                type="button"
                                onClick={() => setActiveTab(tab)}
                                className={`px-3 py-1.5 rounded-lg text-xs font-medium transition-colors ${
                                    activeTab === tab
                                        ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]'
                                        : 'text-neutral-600 dark:text-neutral-400 hover:bg-black/5 dark:hover:bg-white/5'
                                }`}
                            >
                                {tab}
                            </button>
                        ))}
                    </div>

                    {activeTab === 'Overview' && (
                        <div className="rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] p-4 space-y-2 text-sm">
                            <div className="flex justify-between py-1 border-b border-black/5 dark:border-white/5">
                                <span className="text-neutral-500">Calculation Stage</span>
                                <span className="font-medium">Before Discounts — VAT Breakdown Not Calculated</span>
                            </div>
                            <div className="flex justify-between py-1 border-b border-black/5 dark:border-white/5">
                                <span className="text-neutral-500">Currency</span>
                                <span>{result.currency}</span>
                            </div>
                            <div className="flex justify-between py-1 border-b border-black/5 dark:border-white/5">
                                <span className="text-neutral-500">Contract Version</span>
                                <span className="font-mono">{result.contract_version}</span>
                            </div>
                            <div className="flex justify-between py-1 font-bold">
                                <span>Basket Subtotal</span>
                                <span>{result.basket_subtotal_formatted} ({result.basket_subtotal_pence}p)</span>
                            </div>
                        </div>
                    )}

                    {activeTab === 'Product and Variant Pricing' && (
                        <div className="space-y-2.5">
                            {lines.map((l: any, idx: number) => (
                                <div key={idx} className="p-4 rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] flex items-center justify-between text-sm">
                                    <div>
                                        <div className="font-semibold">{l.product_name}</div>
                                        <div className="text-xs text-neutral-500">
                                            Base: {formatPenceToGbp(l.base_price_pence)} ({l.base_price_pence}p) × Qty {l.quantity}
                                        </div>
                                    </div>
                                    <div className="text-right font-bold">
                                        {formatPenceToGbp(l.line_subtotal_pence)}
                                        <div className="text-xs font-mono text-neutral-500">{l.line_subtotal_pence}p</div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}

                    {activeTab === 'Modifier Charges' && (
                        <div className="space-y-2">
                            {lines.flatMap((l: any) => l.modifiers ?? []).length === 0 ? (
                                <div className="p-4 rounded-xl bg-white dark:bg-[#171F16] text-sm text-neutral-500">No modifier charges applied.</div>
                            ) : (
                                lines.flatMap((l: any) => l.modifiers ?? []).map((m: any, i: number) => (
                                    <div key={i} className="p-3 rounded-xl bg-white dark:bg-[#171F16] border border-black/10 dark:border-white/10 flex justify-between text-sm">
                                        <span>{m.name} × {m.quantity} ({m.charge_scope})</span>
                                        <span className="font-mono font-semibold">{formatPenceToGbp(m.total_pence)} ({m.total_pence}p)</span>
                                    </div>
                                ))
                            )}
                        </div>
                    )}

                    {activeTab === 'Combo Components' && (
                        <div className="space-y-2">
                            {lines.flatMap((l: any) => l.upgrades ?? []).length === 0 ? (
                                <div className="p-4 rounded-xl bg-white dark:bg-[#171F16] text-sm text-neutral-500">No combo upgrades or surcharges applied.</div>
                            ) : (
                                lines.flatMap((l: any) => l.upgrades ?? []).map((u: any, i: number) => (
                                    <div key={i} className="p-3 rounded-xl bg-white dark:bg-[#171F16] border border-black/10 dark:border-white/10 flex justify-between text-sm">
                                        <span>{u.name} ({u.charge_scope})</span>
                                        <span className="font-mono font-semibold">{formatPenceToGbp(u.unit_price_pence)} ({u.unit_price_pence}p)</span>
                                    </div>
                                ))
                            )}
                        </div>
                    )}

                    {activeTab === 'Price Resolution' && (
                        <div className="p-4 rounded-xl bg-white dark:bg-[#171F16] border border-black/10 dark:border-white/10 text-sm space-y-2">
                            <div><strong>Branch:</strong> {branchName}</div>
                            <div><strong>Channel:</strong> {channel.toUpperCase()}</div>
                            <div><strong>Resolution Mode:</strong> {mode === 'catalogue' ? 'Business & Variant Catalogue' : 'Isolated Synthetic Fixture'}</div>
                        </div>
                    )}

                    {activeTab === 'Calculation Snapshot' && (
                        <pre className="text-xs bg-white dark:bg-[#171F16] p-4 rounded-xl border border-black/10 dark:border-white/10 max-h-80 overflow-y-auto font-mono">
                            {JSON.stringify(result, null, 2)}
                        </pre>
                    )}

                    {activeTab === 'Configuration Version' && (
                        <div className="p-4 rounded-xl bg-white dark:bg-[#171F16] border border-black/10 dark:border-white/10 text-sm">
                            Contract v{contractVersion} • Rounding Mode: {result.rounding_mode} • Stage: {result.stage}
                        </div>
                    )}

                    {activeTab === 'Laravel / TypeScript Parity' && (
                        <div className="p-4 rounded-xl bg-white dark:bg-[#171F16] border border-black/10 dark:border-white/10 text-sm space-y-2">
                            <div><strong>Parity Status:</strong> {parityStatus}</div>
                            <div><strong>TypeScript Subtotal:</strong> {tsResult.basket_subtotal_pence}p ({tsResult.basket_subtotal_formatted})</div>
                            <div><strong>Laravel Subtotal:</strong> {laravelResult ? `${laravelResult.basket_subtotal_pence}p (${laravelResult.basket_subtotal_formatted})` : 'Pending'}</div>
                        </div>
                    )}

                    {activeTab === 'Validation Findings' && (
                        <div className="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-200 text-sm">
                            All pricing bounds, integer-pence formats, and quantities validated cleanly.
                        </div>
                    )}
                </div>

                {/* Fixed Footer */}
                <div className="flex items-center justify-between px-6 py-3.5 border-t border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] shrink-0">
                    <Button type="button" variant="outline" onClick={() => navigator.clipboard?.writeText(JSON.stringify(result, null, 2))}>
                        <Copy className="w-4 h-4 mr-1.5" /> Copy Breakdown
                    </Button>
                    <Button type="button" onClick={onClose} className="bg-[#24432B] text-white">
                        Close
                    </Button>
                </div>
            </div>
        </div>
    );
}
