import { FileText, X } from 'lucide-react';
import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import type { ImportBatchItem } from './MenuImportWorkspace';

interface Props {
    open: boolean;
    onClose: () => void;
    batch: ImportBatchItem | null;
    onEdit: () => void;
}

const TABS = [
    'Overview',
    'Source Document',
    'Extracted Records',
    'Validation Issues',
    'Publication History',
];

export default function MenuImportDetailsDialog({ open, onClose, batch, onEdit }: Props) {
    const [activeTab, setActiveTab] = useState('Overview');

    if (!open || !batch) return null;

    const candidates = batch.candidates ?? [];
    const issues = batch.issues ?? [];
    const errorCount = issues.filter((i) => i.severity === 'error').length;
    const missingPrices = issues.filter((i) => i.issue_code === 'MISSING_PRICE').length;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-2 sm:p-4">
            <div className="max-w-[1220px] w-[96vw] h-[90dvh] rounded-2xl overflow-hidden flex flex-col bg-[#FAF8F3] dark:bg-[#0D120E] border border-black/10 dark:border-white/10 shadow-2xl">
            {/* Header */}
            <div className="flex items-center justify-between px-6 py-4 border-b border-black/10 dark:border-white/10 bg-[#FAF8F3] dark:bg-[#0D120E] shrink-0">
                <h2 className="text-lg font-semibold">Import Batch Details</h2>
                <button type="button" onClick={onClose} className="p-1.5 rounded-lg hover:bg-black/5 dark:hover:bg-white/5" aria-label="Close">
                    <X className="w-5 h-5" />
                </button>
            </div>

            <div className="flex-1 overflow-y-auto p-6 space-y-5 bg-[#FAF8F3] dark:bg-[#0D120E]">
                {/* Colourful Hero */}
                <div className="rounded-2xl p-5 bg-gradient-to-r from-[#E4F0D5] to-[#D4E7C5] dark:from-[#1B2B1E] dark:to-[#243827] flex items-center justify-between">
                    <div className="flex items-center gap-4">
                        <div className="w-12 h-12 rounded-2xl bg-[#24432B] text-white flex items-center justify-center">
                            <FileText className="w-6 h-6" />
                        </div>
                        <div>
                            <h3 className="text-xl font-bold text-[#24432B] dark:text-[#CADFA4]">{batch.import_name}</h3>
                            <p className="text-xs text-neutral-700 dark:text-neutral-300">
                                {batch.import_type.toUpperCase()} • {batch.batch_uid} • Status: {batch.status}
                            </p>
                        </div>
                    </div>
                </div>

                {/* Summary Cards */}
                <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div className="p-3.5 rounded-xl bg-[#E4F0D5] dark:bg-[#1B2B1E]">
                        <div className="text-xs font-semibold uppercase text-neutral-600 dark:text-neutral-300">Candidates</div>
                        <div className="text-2xl font-bold mt-1">{candidates.length}</div>
                    </div>
                    <div className="p-3.5 rounded-xl bg-[#E0ECFF] dark:bg-[#1A2538]">
                        <div className="text-xs font-semibold uppercase text-blue-700 dark:text-blue-300">Sources</div>
                        <div className="text-2xl font-bold mt-1">{batch.sources?.length ?? 0}</div>
                    </div>
                    <div className="p-3.5 rounded-xl bg-[#FDE8E8] dark:bg-[#381B1B]">
                        <div className="text-xs font-semibold uppercase text-red-700 dark:text-red-300">Blocking Errors</div>
                        <div className="text-2xl font-bold mt-1">{errorCount}</div>
                    </div>
                    <div className="p-3.5 rounded-xl bg-[#FEF3C7] dark:bg-[#382C16]">
                        <div className="text-xs font-semibold uppercase text-amber-700 dark:text-amber-300">Missing Prices</div>
                        <div className="text-2xl font-bold mt-1">{missingPrices}</div>
                    </div>
                </div>

                {/* Tabs */}
                <div className="flex flex-wrap gap-2 border-b border-black/10 dark:border-white/10 pb-2">
                    {TABS.map((tab) => (
                        <button
                            key={tab}
                            type="button"
                            onClick={() => setActiveTab(tab)}
                            className={`px-3.5 py-1.5 rounded-lg text-sm font-medium transition-colors ${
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
                            <span className="text-neutral-500">Batch UID</span>
                            <span className="font-mono">{batch.batch_uid}</span>
                        </div>
                        <div className="flex justify-between py-1 border-b border-black/5 dark:border-white/5">
                            <span className="text-neutral-500">Import Type</span>
                            <span>{batch.import_type.toUpperCase()}</span>
                        </div>
                        <div className="flex justify-between py-1">
                            <span className="text-neutral-500">Status</span>
                            <span className="font-semibold">{batch.status}</span>
                        </div>
                    </div>
                )}

                {activeTab === 'Source Document' && (
                    <div className="space-y-3">
                        {batch.sources?.map((s) => (
                            <div key={s.id} className="rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] p-4 space-y-2">
                                <div className="font-semibold text-sm">{s.original_filename}</div>
                                <pre className="text-xs bg-[#FAF8F3] dark:bg-[#0D120E] p-3 rounded-xl max-h-64 overflow-y-auto whitespace-pre-wrap font-mono">
                                    {s.raw_extracted_text || 'No extracted text.'}
                                </pre>
                            </div>
                        ))}
                    </div>
                )}

                {activeTab === 'Extracted Records' && (
                    <div className="space-y-2">
                        {candidates.map((c) => (
                            <div key={c.id} className="flex items-center justify-between p-3 rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] text-sm">
                                <div>
                                    <span className="font-medium">{c.effective_data?.name}</span>
                                    <span className="ml-2 text-xs text-neutral-500">({c.entity_type})</span>
                                </div>
                                <div className="font-semibold">
                                    {c.effective_data?.price_pence !== null && c.effective_data?.price_pence !== undefined
                                        ? `£${(c.effective_data.price_pence / 100).toFixed(2)}`
                                        : 'Missing'}
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {activeTab === 'Validation Issues' && (
                    <div className="space-y-2">
                        {issues.map((i) => (
                            <div key={i.id} className="p-3 rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] text-sm">
                                <span className="font-semibold mr-2">[{i.severity.toUpperCase()}] {i.issue_code}:</span>
                                <span>{i.message}</span>
                            </div>
                        ))}
                    </div>
                )}

                {activeTab === 'Publication History' && (
                    <div className="text-sm text-neutral-500">
                        View all published snapshots and rollback history in the Publications & Version History tabs on the main dashboard.
                    </div>
                )}
            </div>

            {/* Footer */}
            <div className="flex items-center justify-between px-6 py-3.5 border-t border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] shrink-0">
                <Button type="button" variant="outline" onClick={onClose}>Close</Button>
                <Button type="button" onClick={onEdit} className="bg-[#24432B] text-white">Edit Import</Button>
            </div>
            </div>
        </div>
    );
}
