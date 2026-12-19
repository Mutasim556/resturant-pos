import { useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    Eye,
    FileText,
    Layers,
    Package,
    Rocket,
    ShieldAlert,
    Sparkles,
    UploadCloud,
    X,
} from 'lucide-react';
import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Dialog, DialogContent } from '@/components/ui/dialog';

interface BranchItem {
    id: number | string;
    name: string;
    code?: string;
}

interface CandidateItem {
    id: number;
    candidate_uid: string;
    entity_type: string;
    source_page?: number | null;
    source_row?: number | null;
    source_text?: string | null;
    effective_data: Record<string, any>;
    mapping_action: string;
    change_type: string;
    validation_status: string;
    is_price_verified: boolean;
    food_safety_status: string;
}

interface IssueItem {
    id: number;
    candidate_id?: number | null;
    severity: 'error' | 'warning' | 'information';
    issue_code: string;
    field_name?: string | null;
    message: string;
    corrective_action?: string | null;
    source_reference?: string | null;
}

export interface ImportBatchItem {
    id: number;
    batch_uid: string;
    import_name: string;
    import_type: string;
    status: string;
    branch_scope?: (string | number)[];
    summary_metrics?: {
        candidate_count?: number;
        error_count?: number;
        warning_count?: number;
        missing_price_count?: number;
    };
    created_at: string;
    sources?: Array<{
        id: number;
        original_filename: string;
        source_type: string;
        page_count?: number | null;
        row_count?: number | null;
        raw_extracted_text?: string | null;
    }>;
    candidates?: CandidateItem[];
    issues?: IssueItem[];
}

interface Props {
    open: boolean;
    onClose: () => void;
    batch?: ImportBatchItem | null;
    branches: BranchItem[];
    csvTemplates: string[];
}

const STEPS = [
    { id: 1, label: 'Upload Menu', icon: UploadCloud },
    { id: 2, label: 'Extract Information', icon: FileText },
    { id: 3, label: 'Map Catalogue', icon: Layers },
    { id: 4, label: 'Products & Options', icon: Package },
    { id: 5, label: 'Validate Records', icon: AlertTriangle },
    { id: 6, label: 'Menu Preview', icon: Eye },
    { id: 7, label: 'Review & Publish', icon: Rocket },
];

export default function MenuImportWorkspace({ open, onClose, batch, branches, csvTemplates }: Props) {
    const [step, setStep] = useState<number>(batch ? 2 : 1);
    const [previewMode, setPreviewMode] = useState<'desktop' | 'mobile'>('desktop');
    const [editingCandidate, setEditingCandidate] = useState<CandidateItem | null>(null);
    const [correctionPrice, setCorrectionPrice] = useState('');
    const [correctionNote, setCorrectionNote] = useState('');
    const [verifyPrice, setVerifyPrice] = useState(true);
    const [pubReason, setPubReason] = useState('Authorised menu publication');
    const [allowPartial, setAllowPartial] = useState(false);

    const uploadForm = useForm<{
        import_name: string;
        import_type: string;
        source_type: string;
        branch_scope: (string | number)[];
        file: File | null;
    }>({
        import_name: batch?.import_name ?? '',
        import_type: batch?.import_type ?? 'pdf',
        source_type: 'pdf',
        branch_scope: batch?.branch_scope ?? [],
        file: null,
    });

    const correctionForm = useForm({
        price_gbp: '',
        evidence_note: '',
        verify_price: true,
    });

    const publishForm = useForm({
        branch_ids: batch?.branch_scope ?? [],
        publication_reason: pubReason,
        allow_partial: allowPartial,
    });

    const candidates = batch?.candidates ?? [];
    const issues = batch?.issues ?? [];
    const errorCount = issues.filter((i) => i.severity === 'error').length;
    const warningCount = issues.filter((i) => i.severity === 'warning').length;
    const missingPrices = issues.filter((i) => i.issue_code === 'MISSING_PRICE').length;

    const handleUploadSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        uploadForm.post('/restaurant/menu-import', {
            forceFormData: true,
            onSuccess: () => {
                onClose();
            },
        });
    };

    const handleSaveCorrection = (candidate: CandidateItem) => {
        correctionForm.transform(() => ({
            price_gbp: correctionPrice,
            evidence_note: correctionNote,
            verify_price: verifyPrice,
        }));
        correctionForm.post(`/restaurant/menu-import/candidates/${candidate.id}/correct`, {
            preserveScroll: true,
            onSuccess: () => {
                setEditingCandidate(null);
                setCorrectionPrice('');
                setCorrectionNote('');
            },
        });
    };

    const handleApplyDraft = () => {
        if (!batch) return;
        publishForm.post(`/restaurant/menu-import/${batch.id}/apply-draft`, { preserveScroll: true });
    };

    const handlePublish = () => {
        if (!batch) return;
        publishForm.transform(() => ({
            branch_ids: batch.branch_scope ?? [],
            publication_reason: pubReason,
            allow_partial: allowPartial,
        }));
        publishForm.post(`/restaurant/menu-import/${batch.id}/publish`, {
            onSuccess: () => onClose(),
        });
    };

    if (!open) return null;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-2 sm:p-4">
            <div className="max-w-[1320px] w-[96vw] h-[90dvh] rounded-2xl overflow-hidden flex flex-col bg-[#FAF8F3] dark:bg-[#0D120E] border border-black/10 dark:border-white/10 shadow-2xl">
            {/* Fixed Header */}
            <div className="flex items-center justify-between px-6 py-4 bg-[#24432B] text-white shrink-0">
                <div>
                    <h2 className="text-lg font-semibold">
                        {batch ? `Edit Menu Import — ${batch.import_name}` : 'New Menu Import Workspace'}
                    </h2>
                    <p className="text-xs text-white/80">
                        Staged PDF/CSV extraction, validation, catalogue mapping, preview & atomic publication
                    </p>
                </div>
                <button type="button" onClick={onClose} className="p-1.5 rounded-lg hover:bg-white/10 transition-colors" aria-label="Close">
                    <X className="w-5 h-5" />
                </button>
            </div>

            {/* 3-Column Body */}
            <div className="flex flex-1 min-h-0 overflow-hidden bg-[#FAF8F3] dark:bg-[#0D120E]">
                {/* Left Vertical Step Navigation */}
                <aside className="w-[220px] shrink-0 border-r border-black/10 dark:border-white/10 p-4 overflow-y-auto hidden md:block bg-[#F9F6F1] dark:bg-[#171F16]">
                    <nav className="space-y-1.5">
                        {STEPS.map((s) => {
                            const Icon = s.icon;
                            const active = step === s.id;
                            return (
                                <button
                                    key={s.id}
                                    type="button"
                                    onClick={() => setStep(s.id)}
                                    className={`w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-left text-sm font-medium transition-all ${
                                        active
                                            ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E] shadow-sm'
                                            : 'text-neutral-700 dark:text-neutral-300 hover:bg-black/5 dark:hover:bg-white/5'
                                    }`}
                                >
                                    <Icon className="w-4 h-4 shrink-0" />
                                    <span className="truncate">{s.id}. {s.label}</span>
                                </button>
                            );
                        })}
                    </nav>
                </aside>

                {/* Central Scrollable Workspace */}
                <main className="flex-1 overflow-y-auto p-6 space-y-6">
                    {step === 1 && (
                        <form id="menu-import-upload-form" onSubmit={handleUploadSubmit} className="space-y-5">
                            <div>
                                <h3 className="text-base font-semibold text-neutral-900 dark:text-neutral-100">Step 1 — Upload Menu Source</h3>
                                <p className="text-sm text-neutral-600 dark:text-neutral-400">
                                    Upload a PDF menu or structured UTF-8 CSV file. Uploaded files are staged privately and never modify the active catalogue automatically.
                                </p>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div className="space-y-1.5">
                                    <Label htmlFor="import_name">Import Batch Name</Label>
                                    <Input
                                        id="import_name"
                                        value={uploadForm.data.import_name}
                                        onChange={(e) => uploadForm.setData('import_name', e.target.value)}
                                        placeholder="e.g. Spice N Grill Southampton Menu"
                                        required
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="import_type">Import Type</Label>
                                    <select
                                        id="import_type"
                                        value={uploadForm.data.import_type}
                                        onChange={(e) => {
                                            const val = e.target.value;
                                            uploadForm.setData('import_type', val);
                                            uploadForm.setData('source_type', val === 'pdf' ? 'pdf' : 'csv_products');
                                        }}
                                        className="w-full h-10 rounded-xl border border-black/15 dark:border-white/15 bg-white dark:bg-[#171F16] px-3 text-sm"
                                    >
                                        <option value="pdf">PDF Menu Document</option>
                                        <option value="csv">Structured CSV</option>
                                    </select>
                                </div>
                            </div>

                            {uploadForm.data.import_type === 'csv' && (
                                <div className="space-y-1.5">
                                    <Label htmlFor="source_type">CSV Entity Type</Label>
                                    <select
                                        id="source_type"
                                        value={uploadForm.data.source_type}
                                        onChange={(e) => uploadForm.setData('source_type', e.target.value)}
                                        className="w-full h-10 rounded-xl border border-black/15 dark:border-white/15 bg-white dark:bg-[#171F16] px-3 text-sm"
                                    >
                                        <option value="csv_categories">Categories</option>
                                        <option value="csv_products">Products</option>
                                        <option value="csv_variants">Product Variants</option>
                                        <option value="csv_modifier_groups">Modifier Groups</option>
                                        <option value="csv_modifier_options">Modifier Options</option>
                                        <option value="csv_combos">Combos</option>
                                        <option value="csv_prices">Branch Prices</option>
                                        <option value="csv_availability">Availability Rules</option>
                                    </select>
                                </div>
                            )}

                            <div className="space-y-1.5">
                                <Label htmlFor="menu_file">Source File (PDF or UTF-8 CSV, max 15 MB)</Label>
                                <Input
                                    id="menu_file"
                                    type="file"
                                    accept=".pdf,.csv,.txt"
                                    onChange={(e) => uploadForm.setData('file', e.target.files?.[0] ?? null)}
                                    required={!batch}
                                />
                                {uploadForm.errors.file && (
                                    <p className="text-xs text-red-600">{uploadForm.errors.file}</p>
                                )}
                            </div>

                            <div className="rounded-2xl border border-black/10 dark:border-white/10 p-4 bg-[#F9F6F1] dark:bg-[#171F16]">
                                <div className="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-2">
                                    Downloadable CSV Templates (Formula-Injection Protected)
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    {csvTemplates.map((tpl) => (
                                        <a
                                            key={tpl}
                                            href={`/restaurant/menu-import/templates/${tpl}`}
                                            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-white dark:bg-[#0D120E] border border-black/10 dark:border-white/10 hover:border-[#24432B]"
                                        >
                                            <Download className="w-3.5 h-3.5" />
                                            {tpl}.csv
                                        </a>
                                    ))}
                                </div>
                            </div>

                            {!batch && (
                                <Button type="submit" disabled={uploadForm.processing} className="bg-[#24432B] hover:bg-[#1b3320] text-white">
                                    {uploadForm.processing ? 'Uploading & Extracting...' : 'Upload, Extract & Stage'}
                                </Button>
                            )}
                        </form>
                    )}

                    {step === 2 && (
                        <div className="space-y-4">
                            <h3 className="text-base font-semibold">Step 2 — Extracted Source Information</h3>
                            {batch?.sources?.map((src) => (
                                <div key={src.id} className="rounded-2xl border border-black/10 dark:border-white/10 p-4 bg-white dark:bg-[#171F16] space-y-2">
                                    <div className="flex items-center justify-between text-sm font-medium">
                                        <span>{src.original_filename}</span>
                                        <span className="text-xs text-neutral-500">
                                            {src.page_count ? `${src.page_count} page(s)` : `${src.row_count ?? 0} row(s)`}
                                        </span>
                                    </div>
                                    <pre className="text-xs bg-[#FAF8F3] dark:bg-[#0D120E] p-3 rounded-xl max-h-72 overflow-y-auto whitespace-pre-wrap font-mono">
                                        {src.raw_extracted_text || 'No text extracted.'}
                                    </pre>
                                </div>
                            ))}
                        </div>
                    )}

                    {step === 3 && (
                        <div className="space-y-4">
                            <h3 className="text-base font-semibold">Step 3 — Catalogue Mapping & Duplicate Prevention</h3>
                            <div className="space-y-2">
                                {candidates.map((c) => (
                                    <div key={c.id} className="flex items-center justify-between p-3 rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] text-sm">
                                        <div>
                                            <span className="font-medium">{c.effective_data?.name || 'Unnamed'}</span>
                                            <span className="ml-2 text-xs px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/10">{c.entity_type}</span>
                                        </div>
                                        <div className="flex items-center gap-2 text-xs">
                                            <span className="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                                {c.change_type}
                                            </span>
                                            <span className="text-neutral-500">{c.mapping_action}</span>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {step === 4 && (
                        <div className="space-y-4">
                            <h3 className="text-base font-semibold">Step 4 — Products, Variants & Options</h3>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                                {candidates.filter((c) => c.entity_type !== 'category').map((c) => (
                                    <div key={c.id} className="p-3.5 rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] space-y-1">
                                        <div className="flex items-center justify-between">
                                            <span className="font-semibold text-sm">{c.effective_data?.name}</span>
                                            <span className="text-sm font-bold text-[#24432B] dark:text-[#CADFA4]">
                                                {c.effective_data?.price_pence !== null && c.effective_data?.price_pence !== undefined
                                                    ? `£${(c.effective_data.price_pence / 100).toFixed(2)}`
                                                    : 'Missing Price'}
                                            </span>
                                        </div>
                                        <div className="text-xs text-neutral-500">
                                            {c.source_page ? `Page ${c.source_page}` : `Row ${c.source_row ?? '-'}`} • Food Safety: {c.food_safety_status}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {step === 5 && (
                        <div className="space-y-4">
                            <h3 className="text-base font-semibold">Step 5 — Validation & Missing Price Correction</h3>
                            {issues.length === 0 ? (
                                <div className="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-200 text-sm flex items-center gap-2">
                                    <CheckCircle2 className="w-4 h-4" /> No validation issues detected.
                                </div>
                            ) : (
                                <div className="space-y-2.5">
                                    {issues.map((issue) => {
                                        const candidate = candidates.find((c) => c.id === issue.candidate_id);
                                        return (
                                            <div key={issue.id} className="p-3.5 rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] space-y-2">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <span className={`inline-block text-[11px] font-semibold px-2 py-0.5 rounded-full mr-2 ${
                                                            issue.severity === 'error'
                                                                ? 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'
                                                                : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
                                                        }`}>
                                                            {issue.severity.toUpperCase()} • {issue.issue_code}
                                                        </span>
                                                        <span className="text-sm font-medium">{issue.message}</span>
                                                    </div>
                                                    {candidate && issue.issue_code === 'MISSING_PRICE' && (
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => {
                                                                setEditingCandidate(candidate);
                                                                setCorrectionPrice('');
                                                                setCorrectionNote('');
                                                            }}
                                                        >
                                                            Correct Price
                                                        </Button>
                                                    )}
                                                </div>
                                                {issue.corrective_action && (
                                                    <p className="text-xs text-neutral-500">Action: {issue.corrective_action}</p>
                                                )}
                                            </div>
                                        );
                                    })}
                                </div>
                            )}

                            {editingCandidate && (
                                <div className="p-4 rounded-2xl border-2 border-[#24432B] bg-[#F9F6F1] dark:bg-[#171F16] space-y-3">
                                    <div className="text-sm font-semibold">
                                        Correct Price — {editingCandidate.effective_data?.name}
                                    </div>
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        <div>
                                            <Label>New Price (GBP £)</Label>
                                            <Input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                value={correctionPrice}
                                                onChange={(e) => setCorrectionPrice(e.target.value)}
                                                placeholder="e.g. 8.99"
                                            />
                                        </div>
                                        <div>
                                            <Label>Supporting Source Evidence</Label>
                                            <Input
                                                value={correctionNote}
                                                onChange={(e) => setCorrectionNote(e.target.value)}
                                                placeholder="e.g. Verified against manager price sheet"
                                            />
                                        </div>
                                    </div>
                                    <label className="flex items-center gap-2 text-xs">
                                        <input type="checkbox" checked={verifyPrice} onChange={(e) => setVerifyPrice(e.target.checked)} />
                                        Mark price as source-verified
                                    </label>
                                    <div className="flex gap-2">
                                        <Button type="button" size="sm" onClick={() => handleSaveCorrection(editingCandidate)} className="bg-[#24432B] text-white">
                                            Save Correction
                                        </Button>
                                        <Button type="button" size="sm" variant="outline" onClick={() => setEditingCandidate(null)}>
                                            Cancel
                                        </Button>
                                    </div>
                                </div>
                            )}
                        </div>
                    )}

                    {step === 6 && (
                        <div className="space-y-4">
                            <div className="flex items-center justify-between">
                                <h3 className="text-base font-semibold">Step 6 — Customer Menu Preview (Draft)</h3>
                                <div className="flex gap-2">
                                    <Button type="button" size="sm" variant={previewMode === 'desktop' ? 'default' : 'outline'} onClick={() => setPreviewMode('desktop')}>
                                        Desktop
                                    </Button>
                                    <Button type="button" size="sm" variant={previewMode === 'mobile' ? 'default' : 'outline'} onClick={() => setPreviewMode('mobile')}>
                                        Mobile
                                    </Button>
                                </div>
                            </div>
                            <div className={`mx-auto rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] p-4 ${previewMode === 'mobile' ? 'max-w-[380px]' : 'w-full'}`}>
                                <div className="text-xs font-semibold uppercase tracking-wider text-amber-600 mb-3">
                                    Draft Preview — Not Yet Operational
                                </div>
                                <div className={`grid gap-3 ${previewMode === 'mobile' ? 'grid-cols-1' : 'grid-cols-2 md:grid-cols-3'}`}>
                                    {candidates.filter((c) => c.entity_type === 'product').map((c) => (
                                        <div key={c.id} className="p-3 rounded-xl bg-[#FAF8F3] dark:bg-[#0D120E] border border-black/5 dark:border-white/10">
                                            <div className="font-semibold text-sm">{c.effective_data?.name}</div>
                                            <div className="text-sm font-bold text-[#24432B] dark:text-[#CADFA4] mt-1">
                                                {c.effective_data?.price_pence !== null && c.effective_data?.price_pence !== undefined
                                                    ? `£${(c.effective_data.price_pence / 100).toFixed(2)}`
                                                    : 'Price Pending'}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    )}

                    {step === 7 && (
                        <div className="space-y-4">
                            <h3 className="text-base font-semibold">Step 7 — Review, Draft Application & Atomic Publication</h3>
                            {errorCount > 0 && (
                                <div className="p-4 rounded-xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900 text-red-800 dark:text-red-200 text-sm flex items-start gap-2">
                                    <ShieldAlert className="w-5 h-5 shrink-0 mt-0.5" />
                                    <div>
                                        <strong>Publication Blocked:</strong> {errorCount} blocking validation error(s) remain (including {missingPrices} missing price(s)).
                                    </div>
                                </div>
                            )}

                            <div className="space-y-2">
                                <Label>Publication Reason</Label>
                                <Input value={pubReason} onChange={(e) => setPubReason(e.target.value)} />
                            </div>

                            <label className="flex items-center gap-2 text-sm">
                                <input type="checkbox" checked={allowPartial} onChange={(e) => setAllowPartial(e.target.checked)} />
                                Allow partial publication of valid & allergen-approved subset only
                            </label>

                            <div className="flex flex-wrap gap-3">
                                <Button type="button" variant="outline" onClick={handleApplyDraft} disabled={!batch}>
                                    {errorCount > 0 ? 'Apply Valid Records to Draft (Skip Unresolved)' : 'Apply Valid Candidates to Draft Catalogue'}
                                </Button>
                                <Button
                                    type="button"
                                    onClick={handlePublish}
                                    disabled={!batch || (errorCount > 0 && !allowPartial)}
                                    className="bg-[#24432B] hover:bg-[#1b3320] text-white"
                                >
                                    Publish Atomic Snapshot
                                </Button>
                            </div>
                        </div>
                    )}
                </main>

                {/* Right Persistent Import Summary */}
                <aside className="w-[300px] shrink-0 border-l border-black/10 dark:border-white/10 p-4 overflow-y-auto hidden lg:block bg-[#F9F6F1] dark:bg-[#171F16] space-y-4">
                    <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                        <Sparkles className="w-3.5 h-3.5" /> Live Import Summary
                    </div>
                    <div className="space-y-2 text-sm">
                        <div className="flex justify-between">
                            <span className="text-neutral-500">Status</span>
                            <span className="font-semibold">{batch?.status ?? 'new'}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-neutral-500">Candidates</span>
                            <span className="font-semibold">{candidates.length}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-neutral-500">Blocking Errors</span>
                            <span className="font-semibold text-red-600">{errorCount}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-neutral-500">Warnings</span>
                            <span className="font-semibold text-amber-600">{warningCount}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-neutral-500">Missing Prices</span>
                            <span className="font-semibold text-red-600">{missingPrices}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-neutral-500">Branches</span>
                            <span className="font-semibold">{branches.length}</span>
                        </div>
                    </div>
                </aside>
            </div>

            {/* Fixed Footer */}
            <div className="flex items-center justify-between px-6 py-3.5 border-t border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] shrink-0">
                <Button type="button" variant="outline" onClick={onClose}>
                    Close
                </Button>
                <div className="flex gap-2">
                    <Button type="button" variant="outline" disabled={step === 1} onClick={() => setStep((s) => Math.max(1, s - 1))}>
                        Previous
                    </Button>
                    <Button type="button" disabled={step === 7} onClick={() => setStep((s) => Math.min(7, s + 1))} className="bg-[#24432B] text-white">
                        Next
                    </Button>
                </div>
            </div>
            </div>
        </div>
    );
}
