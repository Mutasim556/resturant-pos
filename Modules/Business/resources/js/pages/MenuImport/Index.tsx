import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Archive,
    CheckCircle2,
    Eye,
    FileSpreadsheet,
    History,
    Pencil,
    Plus,
    Rocket,
    RotateCcw,
    Server,
    UploadCloud,
} from 'lucide-react';
import React, { useState } from 'react';
import { AnimatedEntityCard } from '@/components/shared/animated-entity-card';
import { Button } from '@/components/ui/button';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import MenuImportDetailsDialog from '../../components/MenuImportDetailsDialog';
import MenuImportWorkspace, { type ImportBatchItem } from '../../components/MenuImportWorkspace';

interface PublicationRecord {
    id: number;
    publication_uid: string;
    menu_version: number;
    snapshot_id: string;
    status: string;
    publication_reason: string;
    is_rollback: boolean;
    published_at: string;
    included_records?: unknown[];
    excluded_records?: unknown[];
}

interface Props {
    batches: ImportBatchItem[];
    publications: PublicationRecord[];
    branches: Array<{ id: number | string; name: string; code?: string }>;
    metrics: {
        total_batches: number;
        draft_imports: number;
        validation_errors: number;
        ready_for_publication: number;
        published_versions: number;
        branch_activations_pending: number;
    };
    csvTemplates: string[];
}

const DASHBOARD_TABS = [
    'Import Batches',
    'Validation Queue',
    'Publications',
    'Version History',
];

export default function Index({ batches, publications, branches, metrics, csvTemplates }: Props) {
    const [activeTab, setActiveTab] = useState('Import Batches');
    const [workspaceOpen, setWorkspaceOpen] = useState(false);
    const [editingBatch, setEditingBatch] = useState<ImportBatchItem | null>(null);
    const [viewingBatch, setViewingBatch] = useState<ImportBatchItem | null>(null);

    const handleRollback = (pub: PublicationRecord) => {
        const reason = window.prompt(`Enter rollback reason for v${pub.menu_version}:`);
        if (!reason) return;
        router.post(`/restaurant/menu-import/publications/${pub.id}/rollback`, {
            rollback_reason: reason,
        });
    };

    const handleArchive = (batch: ImportBatchItem) => {
        router.post(`/restaurant/menu-import/${batch.id}/archive`);
    };

    return (
        <>
            <Head title="Menu Import & Publishing" />

            <div className="p-6 space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                            Menu Import & Publishing
                        </h1>
                        <p className="text-sm text-neutral-600 dark:text-neutral-400">
                            Staged PDF/CSV extraction, row validation, catalogue mapping, atomic publication & protected rollback.
                        </p>
                    </div>
                    <Button
                        type="button"
                        onClick={() => {
                            setEditingBatch(null);
                            setWorkspaceOpen(true);
                        }}
                        className="bg-[#24432B] hover:bg-[#1b3320] text-white"
                    >
                        <Plus className="w-4 h-4 mr-2" />
                        New Menu Import
                    </Button>
                </div>

                {/* 6 Colourful Metric Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                    <ColorfulMetricCard title="Total Import Batches" value={metrics.total_batches} icon={UploadCloud} variant="sage" />
                    <ColorfulMetricCard title="Draft Imports" value={metrics.draft_imports} icon={FileSpreadsheet} variant="blue" />
                    <ColorfulMetricCard title="Validation Errors" value={metrics.validation_errors} icon={AlertTriangle} variant="coral" />
                    <ColorfulMetricCard title="Ready for Publication" value={metrics.ready_for_publication} icon={CheckCircle2} variant="emerald" />
                    <ColorfulMetricCard title="Published Versions" value={metrics.published_versions} icon={Rocket} variant="violet" />
                    <ColorfulMetricCard title="Activations Pending" value={metrics.branch_activations_pending} icon={Server} variant="amber" />
                </div>

                {/* Tabs */}
                <div className="flex flex-wrap gap-2 border-b border-black/10 dark:border-white/10 pb-2">
                    {DASHBOARD_TABS.map((tab) => (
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

                {/* Import Batches Grid */}
                {activeTab === 'Import Batches' && (
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        {batches.map((batch) => {
                            const errCount = batch.summary_metrics?.error_count ?? 0;
                            const missingCount = batch.summary_metrics?.missing_price_count ?? 0;
                            const candCount = batch.summary_metrics?.candidate_count ?? batch.candidates?.length ?? 0;

                            return (
                                <AnimatedEntityCard key={batch.id} variant="sage" className="p-5 flex flex-col justify-between gap-4">
                                    <div className="space-y-3">
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <div className="text-xs font-semibold uppercase tracking-wider text-neutral-500">
                                                    {batch.import_type.toUpperCase()} • {batch.status}
                                                </div>
                                                <h3 className="text-lg font-bold text-neutral-900 dark:text-neutral-100 mt-0.5">
                                                    {batch.import_name}
                                                </h3>
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-3 gap-2 text-center">
                                            <div className="p-2 rounded-xl bg-[#E4F0D5] dark:bg-[#1B2B1E]">
                                                <div className="text-[11px] text-neutral-600 dark:text-neutral-300">Candidates</div>
                                                <div className="text-base font-bold">{candCount}</div>
                                            </div>
                                            <div className="p-2 rounded-xl bg-[#FEF3C7] dark:bg-[#382C16]">
                                                <div className="text-[11px] text-amber-700 dark:text-amber-300">Missing Price</div>
                                                <div className="text-base font-bold">{missingCount}</div>
                                            </div>
                                            <div className="p-2 rounded-xl bg-[#FDE8E8] dark:bg-[#381B1B]">
                                                <div className="text-[11px] text-red-700 dark:text-red-300">Errors</div>
                                                <div className="text-base font-bold">{errCount}</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-2 pt-2 border-t border-black/10 dark:border-white/10">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            className="flex-1"
                                            onClick={() => setViewingBatch(batch)}
                                        >
                                            <Eye className="w-3.5 h-3.5 mr-1.5" /> View
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            className="flex-1 bg-[#24432B] text-white"
                                            onClick={() => {
                                                setEditingBatch(batch);
                                                setWorkspaceOpen(true);
                                            }}
                                        >
                                            <Pencil className="w-3.5 h-3.5 mr-1.5" /> Edit Import
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            className="text-red-600 border-red-200 hover:bg-red-50"
                                            onClick={() => handleArchive(batch)}
                                        >
                                            <Archive className="w-3.5 h-3.5" />
                                        </Button>
                                    </div>
                                </AnimatedEntityCard>
                            );
                        })}
                    </div>
                )}

                {/* Validation Queue */}
                {activeTab === 'Validation Queue' && (
                    <div className="space-y-3">
                        {batches.filter((b) => (b.summary_metrics?.error_count ?? 0) > 0).map((batch) => (
                            <div key={batch.id} className="p-4 rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] flex items-center justify-between">
                                <div>
                                    <div className="font-semibold">{batch.import_name}</div>
                                    <div className="text-xs text-red-600">
                                        {batch.summary_metrics?.error_count ?? 0} blocking error(s) • {batch.summary_metrics?.missing_price_count ?? 0} missing price(s)
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={() => {
                                        setEditingBatch(batch);
                                        setWorkspaceOpen(true);
                                    }}
                                    className="bg-[#24432B] text-white"
                                >
                                    Open Validation Editor
                                </Button>
                            </div>
                        ))}
                    </div>
                )}

                {/* Publications & Version History */}
                {(activeTab === 'Publications' || activeTab === 'Version History') && (
                    <div className="space-y-3">
                        {publications.length === 0 ? (
                            <div className="p-6 rounded-2xl border border-black/10 dark:border-white/10 text-sm text-neutral-500 text-center">
                                No menu versions have been published yet.
                            </div>
                        ) : (
                            publications.map((pub) => (
                                <div key={pub.id} className="p-4 rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <History className="w-4 h-4 text-[#24432B] dark:text-[#CADFA4]" />
                                            <span className="font-bold">Menu Version v{pub.menu_version}</span>
                                            <span className="text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                                {pub.status}
                                            </span>
                                            {pub.is_rollback && (
                                                <span className="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Rollback</span>
                                            )}
                                        </div>
                                        <div className="text-xs text-neutral-500 mt-1">
                                            {pub.publication_reason} • Included: {pub.included_records?.length ?? 0} • Excluded: {pub.excluded_records?.length ?? 0}
                                        </div>
                                    </div>
                                    <Button type="button" size="sm" variant="outline" onClick={() => handleRollback(pub)}>
                                        <RotateCcw className="w-3.5 h-3.5 mr-1.5" /> Rollback to v{pub.menu_version}
                                    </Button>
                                </div>
                            ))
                        )}
                    </div>
                )}
            </div>

            <MenuImportWorkspace
                open={workspaceOpen}
                onClose={() => setWorkspaceOpen(false)}
                batch={editingBatch}
                branches={branches}
                csvTemplates={csvTemplates}
            />

            <MenuImportDetailsDialog
                open={viewingBatch !== null}
                onClose={() => setViewingBatch(null)}
                batch={viewingBatch}
                onEdit={() => {
                    if (viewingBatch) {
                        setEditingBatch(viewingBatch);
                        setViewingBatch(null);
                        setWorkspaceOpen(true);
                    }
                }}
            />
        </>
    );
}
