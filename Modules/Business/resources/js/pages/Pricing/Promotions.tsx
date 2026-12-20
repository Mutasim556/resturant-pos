import { Head, router } from '@inertiajs/react';
import { Archive, CheckCircle2, Copy, FileText, Plus, RotateCcw, ShieldAlert, Tag } from 'lucide-react';
import React, { useState } from 'react';
import { AnimatedEntityCard } from '@/components/shared/animated-entity-card';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import PromotionWorkspace from '../../components/PromotionWorkspace';

interface Props {
    promotions: Array<{
        id: number;
        promotion_uid: string;
        code: string;
        internal_name: string;
        promotion_type: string;
        status: string;
        current_version_number: number;
        archived_at?: string | null;
        versions?: Array<{
            priority?: number;
            combination_policy?: string;
            discount_basis?: string;
            compatible_promotion_ids?: Array<string | number>;
            is_structurally_valid?: boolean;
        }>;
    }>;
    products: Array<{ id: number; name: string; sku: string }>;
    categories: Array<{ id: number; name: string }>;
    branches: Array<{ id: number | string; name: string }>;
    metrics: {
        total_campaigns: number;
        draft_campaigns: number;
        structurally_validated: number;
        validation_required: number;
        archived_campaigns: number;
    };
}

export default function Promotions({ promotions, products, categories, branches, metrics }: Props) {
    const [workspaceOpen, setWorkspaceOpen] = useState(false);

    return (
        <>
            <Head title="Promotions" />

            <div className="p-6 space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                            Promotions & Offers
                        </h1>
                        <p className="text-sm text-neutral-600 dark:text-neutral-400">
                            Create and manage product discounts, basket offers, scheduled campaigns and promotional bundles.
                        </p>
                    </div>
                    <Button type="button" onClick={() => setWorkspaceOpen(true)} className="bg-[#24432B] text-white">
                        <Plus className="w-4 h-4 mr-2" /> New Promotion Campaign
                    </Button>
                </div>

                {/* 5 Colourful Metric Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <ColorfulMetricCard title="Total Campaigns" value={metrics.total_campaigns} icon={Tag} variant="sage" />
                    <ColorfulMetricCard title="Draft Campaigns" value={metrics.draft_campaigns} icon={FileText} variant="blue" />
                    <ColorfulMetricCard title="Structurally Validated" value={metrics.structurally_validated} icon={CheckCircle2} variant="emerald" />
                    <ColorfulMetricCard title="Validation Required" value={metrics.validation_required} icon={ShieldAlert} variant="amber" />
                    <ColorfulMetricCard title="Archived Campaigns" value={metrics.archived_campaigns} icon={Archive} variant="coral" />
                </div>

                {/* Campaigns Grid */}
                <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                    {promotions.length === 0 ? (
                        <div className="col-span-full p-6 rounded-2xl border border-black/10 dark:border-white/10 text-sm text-neutral-500 text-center">
                            No promotion campaigns created yet. Click <strong>New Promotion Campaign</strong> to create a validated draft.
                        </div>
                    ) : (
                        promotions.map((p) => (
                            <AnimatedEntityCard key={p.id} variant="sage" className="p-5 flex flex-col justify-between gap-4">
                                <div className="space-y-2">
                                    <div className="flex items-start justify-between">
                                        <div>
                                            <div className="text-xs font-mono text-neutral-500">{p.code} • v{p.current_version_number}</div>
                                            <h3 className="text-lg font-bold mt-0.5">{p.internal_name}</h3>
                                        </div>
                                        <span className="text-xs px-2 py-0.5 rounded-full bg-black/5 dark:bg-white/10">{p.status}</span>
                                    </div>
                                    <div className="text-xs text-neutral-500">
                                        {p.promotion_type} • Priority {p.versions?.[0]?.priority ?? 100} • {p.versions?.[0]?.combination_policy ?? 'NON_STACKABLE'}
                                    </div>
                                    <div className="text-[11px] text-neutral-500">
                                        Basis: {p.versions?.[0]?.discount_basis ?? 'REMAINING_ELIGIBLE'} • {p.versions?.[0]?.is_structurally_valid ? 'Validated' : 'Needs Validation'}
                                    </div>
                                </div>

                                <div className="flex items-center gap-2 pt-2 border-t border-black/10 dark:border-white/10">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        className="flex-1"
                                        onClick={() => router.post(`/restaurant/pricing/promotions/${p.id}/duplicate`)}
                                    >
                                        <Copy className="w-3.5 h-3.5 mr-1.5" /> Duplicate
                                    </Button>
                                    {p.archived_at ? (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => router.post(`/restaurant/pricing/promotions/${p.id}/restore`)}
                                        >
                                            <RotateCcw className="w-3.5 h-3.5 mr-1.5" /> Restore
                                        </Button>
                                    ) : (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            className="text-red-600"
                                            onClick={() => router.post(`/restaurant/pricing/promotions/${p.id}/archive`)}
                                        >
                                            <Archive className="w-3.5 h-3.5 mr-1.5" /> Archive
                                        </Button>
                                    )}
                                </div>
                            </AnimatedEntityCard>
                        ))
                    )}
                </div>
            </div>

            <PromotionWorkspace
                open={workspaceOpen}
                onClose={() => setWorkspaceOpen(false)}
                products={products}
                categories={categories}
                branches={branches}
                availablePromotions={promotions.map((p) => ({ id: p.id, code: p.code, internal_name: p.internal_name }))}
            />
        </>
    );
}
