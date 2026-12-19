import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    ClipboardList,
    FileCheck,
    Plus,
    RefreshCw,
    ShieldAlert,
    Sparkles,
    Tag,
} from 'lucide-react';
import React, { useState } from 'react';
import { AnimatedEntityCard } from '@/components/shared/animated-entity-card';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface Props {
    applicability: {
        operating_jurisdiction: string;
        headcount_basis?: number | null;
        mandatory_calorie_labelling: string;
        voluntary_display_preference: boolean;
        exemption_reasons?: string | null;
        evidence_references?: string | null;
        review_status: string;
    };
    profiles: Array<{
        id: number;
        profile_uid: string;
        target_type: string;
        target_name: string;
        measurement_basis: string;
        energy_kcal?: number | null;
        is_complete: boolean;
        status: string;
        version_number: number;
    }>;
    classifications: Array<{
        id: number;
        target_name: string;
        classification: string;
        is_packaged: boolean;
        packaged_before_selection: boolean;
        status: string;
    }>;
    labels: Array<{
        id: number;
        food_name: string;
        ingredients_declaration_html?: string | null;
        is_draft_not_for_sale: boolean;
        blocking_reasons?: string[];
        status: string;
        version_number: number;
    }>;
    metrics: {
        total_profiles: number;
        reviewed_profiles: number;
        incomplete_profiles: number;
        reassessment_required: number;
        ppds_classifications: number;
        approved_labels: number;
    };
}

const TABS = ['Nutrition Profiles', 'Food Classification', 'PPDS Labels', 'UK Applicability'];

export default function Index({ applicability, profiles, classifications, labels, metrics }: Props) {
    const [activeTab, setActiveTab] = useState('Nutrition Profiles');
    const [addProfileOpen, setAddProfileOpen] = useState(false);

    const profileForm = useForm({
        target_type: 'product',
        target_name: '',
        measurement_basis: 'per_portion',
        energy_kcal: '',
        source_type: 'supplier_specification',
        source_reference: '',
    });

    const appForm = useForm({
        operating_jurisdiction: applicability.operating_jurisdiction ?? 'England',
        headcount_basis: applicability.headcount_basis ?? '',
        mandatory_calorie_labelling: applicability.mandatory_calorie_labelling ?? 'unknown',
        voluntary_display_preference: applicability.voluntary_display_preference ?? false,
        exemption_reasons: applicability.exemption_reasons ?? '',
        evidence_references: applicability.evidence_references ?? '',
    });

    const handleCreateProfile = (e: React.FormEvent) => {
        e.preventDefault();
        profileForm.post('/restaurant/food-safety/nutrition/profiles', {
            onSuccess: () => {
                setAddProfileOpen(false);
                profileForm.reset();
            },
        });
    };

    const handleSaveApplicability = (e: React.FormEvent) => {
        e.preventDefault();
        appForm.post('/restaurant/food-safety/nutrition/applicability');
    };

    return (
        <>
            <Head title="Nutrition & Labelling" />

            <div className="p-6 space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                            Nutrition & PPDS Labelling
                        </h1>
                        <p className="text-sm text-neutral-600 dark:text-neutral-400">
                            UK regulatory applicability, evidence-based kcal calculations, food classification & allergen-emphasised PPDS labels.
                        </p>
                    </div>
                    <Button type="button" onClick={() => setAddProfileOpen(true)} className="bg-[#24432B] hover:bg-[#1b3320] text-white">
                        <Plus className="w-4 h-4 mr-2" />
                        Add Nutrition Profile
                    </Button>
                </div>

                {/* 6 Colourful Metric Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                    <ColorfulMetricCard title="Total Nutrition Profiles" value={metrics.total_profiles} icon={ClipboardList} variant="sage" />
                    <ColorfulMetricCard title="Reviewed Profiles" value={metrics.reviewed_profiles} icon={FileCheck} variant="emerald" />
                    <ColorfulMetricCard title="Incomplete Profiles" value={metrics.incomplete_profiles} icon={AlertTriangle} variant="amber" />
                    <ColorfulMetricCard title="Reassessment Required" value={metrics.reassessment_required} icon={RefreshCw} variant="coral" />
                    <ColorfulMetricCard title="PPDS Classifications" value={metrics.ppds_classifications} icon={Tag} variant="blue" />
                    <ColorfulMetricCard title="Approved Labels" value={metrics.approved_labels} icon={CheckCircle2} variant="violet" />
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

                {activeTab === 'Nutrition Profiles' && (
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        {profiles.map((p) => (
                            <AnimatedEntityCard key={p.id} className="p-5 space-y-3">
                                <div className="flex items-start justify-between">
                                    <div>
                                        <div className="text-xs font-semibold uppercase tracking-wider text-neutral-500">
                                            {p.target_type} • v{p.version_number}
                                        </div>
                                        <h3 className="text-lg font-bold mt-0.5">{p.target_name}</h3>
                                    </div>
                                    <span className="text-xs px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/10">{p.status}</span>
                                </div>
                                <div className="p-3 rounded-xl bg-[#E4F0D5] dark:bg-[#1B2B1E] flex items-center justify-between">
                                    <span className="text-xs font-medium">{p.measurement_basis}</span>
                                    <span className="text-lg font-bold text-[#24432B] dark:text-[#CADFA4]">
                                        {p.energy_kcal !== null && p.energy_kcal !== undefined ? `${p.energy_kcal} kcal` : 'Unknown'}
                                    </span>
                                </div>
                            </AnimatedEntityCard>
                        ))}
                    </div>
                )}

                {activeTab === 'Food Classification' && (
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {classifications.map((c) => (
                            <AnimatedEntityCard key={c.id} className="p-4 flex items-center justify-between">
                                <div>
                                    <div className="font-bold">{c.target_name}</div>
                                    <div className="text-xs text-neutral-500">
                                        Packaged: {c.is_packaged ? 'Yes' : 'No'} • Before Selection: {c.packaged_before_selection ? 'Yes' : 'No'}
                                    </div>
                                </div>
                                <span className="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                                    {c.classification.toUpperCase()}
                                </span>
                            </AnimatedEntityCard>
                        ))}
                    </div>
                )}

                {activeTab === 'PPDS Labels' && (
                    <div className="space-y-4">
                        {labels.map((l) => (
                            <AnimatedEntityCard key={l.id} className="p-5 space-y-3">
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-2">
                                        <span className="font-bold text-lg">{l.food_name}</span>
                                        {l.is_draft_not_for_sale && (
                                            <span className="text-xs font-bold px-2 py-0.5 rounded bg-red-100 text-red-800">
                                                NOT FOR SALE (DRAFT)
                                            </span>
                                        )}
                                    </div>
                                    <Button
                                        type="button"
                                        size="sm"
                                        disabled={(l.blocking_reasons?.length ?? 0) > 0 || l.status === 'approved'}
                                        onClick={() => router.post(`/restaurant/food-safety/nutrition/labels/${l.id}/approve`)}
                                        className="bg-[#24432B] text-white"
                                    >
                                        Approve Label
                                    </Button>
                                </div>
                                {l.ingredients_declaration_html && (
                                    <div
                                        className="p-3 rounded-xl bg-white dark:bg-[#0D120E] border border-black/10 dark:border-white/10 text-sm"
                                        dangerouslySetInnerHTML={{ __html: l.ingredients_declaration_html }}
                                    />
                                )}
                                {(l.blocking_reasons?.length ?? 0) > 0 && (
                                    <div className="text-xs text-red-600 flex items-center gap-1.5">
                                        <ShieldAlert className="w-4 h-4" />
                                        {l.blocking_reasons?.join(' ')}
                                    </div>
                                )}
                            </AnimatedEntityCard>
                        ))}
                    </div>
                )}

                {activeTab === 'UK Applicability' && (
                    <form onSubmit={handleSaveApplicability} className="max-w-2xl p-6 rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] space-y-4">
                        <div className="flex items-center gap-2 text-base font-semibold">
                            <Sparkles className="w-4 h-4 text-[#24432B] dark:text-[#CADFA4]" />
                            UK Calorie Labelling Applicability (England)
                        </div>
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <Label>Operating Jurisdiction</Label>
                                <Input value={appForm.data.operating_jurisdiction} onChange={(e) => appForm.setData('operating_jurisdiction', e.target.value)} />
                            </div>
                            <div>
                                <Label>Mandatory Calorie Labelling</Label>
                                <select
                                    value={appForm.data.mandatory_calorie_labelling}
                                    onChange={(e) => appForm.setData('mandatory_calorie_labelling', e.target.value)}
                                    className="w-full h-10 rounded-xl border border-black/15 dark:border-white/15 bg-white dark:bg-[#0D120E] px-3 text-sm"
                                >
                                    <option value="unknown">Unknown</option>
                                    <option value="applicable">Applicable</option>
                                    <option value="not_applicable">Not Applicable (Exempt)</option>
                                    <option value="voluntary">Voluntary</option>
                                </select>
                            </div>
                        </div>
                        <Button type="submit" disabled={appForm.processing} className="bg-[#24432B] text-white">
                            Save Applicability Assessment
                        </Button>
                    </form>
                )}
            </div>

            <Dialog open={addProfileOpen} onOpenChange={setAddProfileOpen}>
                <DialogContent className="max-w-[600px]">
                    <form onSubmit={handleCreateProfile} className="space-y-4">
                        <h3 className="text-lg font-semibold">Add Nutrition Profile (Draft)</h3>
                        <div className="space-y-2">
                            <Label>Target Name</Label>
                            <Input value={profileForm.data.target_name} onChange={(e) => profileForm.setData('target_name', e.target.value)} required />
                        </div>
                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <Label>Energy (kcal)</Label>
                                <Input type="number" step="0.01" value={profileForm.data.energy_kcal} onChange={(e) => profileForm.setData('energy_kcal', e.target.value)} />
                            </div>
                            <div>
                                <Label>Measurement Basis</Label>
                                <select
                                    value={profileForm.data.measurement_basis}
                                    onChange={(e) => profileForm.setData('measurement_basis', e.target.value)}
                                    className="w-full h-10 rounded-xl border border-black/15 dark:border-white/15 bg-white dark:bg-[#0D120E] px-3 text-sm"
                                >
                                    <option value="per_100g">Per 100 g</option>
                                    <option value="per_100ml">Per 100 ml</option>
                                    <option value="per_portion">Per Portion</option>
                                    <option value="whole_sharing_item">Whole Sharing Item</option>
                                </select>
                            </div>
                        </div>
                        <div className="space-y-2">
                            <Label>Source Evidence Reference</Label>
                            <Input value={profileForm.data.source_reference} onChange={(e) => profileForm.setData('source_reference', e.target.value)} placeholder="e.g. Supplier Spec v2.1" />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setAddProfileOpen(false)}>Cancel</Button>
                            <Button type="submit" disabled={profileForm.processing} className="bg-[#24432B] text-white">Save Draft</Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
