import { Head, router } from '@inertiajs/react';
import { CheckCircle2, GitBranch, History, Receipt, RotateCcw, Search, Settings2, Shield, SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';

interface SettingDefinition {
    key: string;
    display_name: string;
    description: string;
    category: string;
    type: 'boolean' | 'string' | 'integer' | 'enum';
    default: unknown;
    options?: string[];
    scopes: string[];
    availability: 'active' | 'planned';
}

interface EffectiveEntry {
    value: unknown;
    source: string;
    is_override: boolean;
    version: number;
}

interface SettingsIndexProps {
    definitions: SettingDefinition[];
    effective: Record<string, EffectiveEntry>;
    metrics: {
        configured: number;
        active_settings: number;
        branch_overrides: number;
        recent_changes: number;
    };
    history: {
        id: string;
        action: string;
        created_at: string;
        actor?: { email: string } | null;
    }[];
    scope: { type: string; id: string };
    scopes: {
        branches: { id: string; name: string; code: string }[];
        counters: { id: string; name: string; code: string }[];
        devices: { id: string; name: string; code: string }[];
    };
    businessName: string;
}

const CATEGORIES = [
    { key: 'all', label: 'All Categories' },
    { key: 'general', label: 'General' },
    { key: 'service_channels', label: 'Service Channels' },
    { key: 'orders', label: 'Orders' },
    { key: 'receipts', label: 'Receipts' },
    { key: 'security', label: 'Security' },
    { key: 'kitchen', label: 'Kitchen (Planned)' },
];

export default function RestaurantSettingsIndex({
    definitions,
    effective,
    metrics,
    history,
    scope,
    scopes,
    businessName,
}: SettingsIndexProps) {
    const [category, setCategory] = useState('all');
    const [search, setSearch] = useState('');

    const changeScope = (type: string, id: string) => {
        router.get('/restaurant/settings', { scope_type: type, scope_id: id }, { preserveState: true, replace: true });
    };

    const saveSetting = (key: string, value: unknown) => {
        router.patch(
            '/restaurant/settings',
            { scope_type: scope.type, scope_id: scope.id, setting_key: key, value },
            { preserveScroll: true },
        );
    };

    const resetSetting = (key: string) => {
        router.post(
            '/restaurant/settings/reset',
            { scope_type: scope.type, scope_id: scope.id, setting_key: key },
            { preserveScroll: true },
        );
    };

    const filtered = definitions.filter((d) => {
        if (category !== 'all' && d.category !== category) return false;
        if (!d.scopes.includes(scope.type) && d.availability === 'active') return false;
        if (!search) return true;
        const q = search.toLowerCase();
        return d.display_name.toLowerCase().includes(q) || d.key.toLowerCase().includes(q) || d.description.toLowerCase().includes(q);
    });

    const receiptWidth = String(effective['restaurant.receipts.paper_width']?.value ?? '80mm');
    const receiptFooter = String(effective['restaurant.receipts.footer_message']?.value ?? 'Thank you for dining with us!');

    return (
        <RestaurantLayout breadcrumbs={[{ title: 'Restaurant Settings', href: '/restaurant/settings' }]}>
            <Head title="Restaurant Settings" />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title="Restaurant Settings"
                    description="Configure your restaurant's operational preferences, policies and location-specific settings."
                />

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Configured Settings" value={metrics.configured} icon={SlidersHorizontal} variant="sage" index={0} />
                    <ColorfulMetricCard title="Active Settings" value={metrics.active_settings} icon={CheckCircle2} variant="emerald" index={1} />
                    <ColorfulMetricCard title="Branch Overrides" value={metrics.branch_overrides} icon={GitBranch} variant="blue" index={2} />
                    <ColorfulMetricCard title="Recent Changes" value={metrics.recent_changes} icon={History} variant="amber" index={3} />
                </div>

                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-sm lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="text-xs font-semibold text-muted-foreground">Configuration Scope:</span>
                        <select
                            value={scope.type}
                            onChange={(e) => {
                                const nextType = e.target.value;
                                const firstId =
                                    nextType === 'branch'
                                        ? scopes.branches[0]?.id ?? ''
                                        : nextType === 'counter'
                                          ? scopes.counters[0]?.id ?? ''
                                          : nextType === 'device'
                                            ? scopes.devices[0]?.id ?? ''
                                            : '';
                                changeScope(nextType, firstId);
                            }}
                            className="rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium"
                        >
                            <option value="business">Business Defaults</option>
                            {scopes.branches.length > 0 && <option value="branch">Branch Override</option>}
                            {scopes.counters.length > 0 && <option value="counter">Counter Override</option>}
                            {scopes.devices.length > 0 && <option value="device">Device Preference</option>}
                        </select>

                        {scope.type === 'branch' && (
                            <select
                                value={scope.id}
                                onChange={(e) => changeScope('branch', e.target.value)}
                                className="rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium"
                            >
                                {scopes.branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {b.name} ({b.code})
                                    </option>
                                ))}
                            </select>
                        )}
                    </div>

                    <div className="relative min-w-[240px]">
                        <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search settings..."
                            className="w-full rounded-full border border-border bg-background py-1.5 pr-3 pl-9 text-sm"
                        />
                    </div>
                </div>

                <div className="flex flex-wrap gap-1.5 rounded-full bg-muted p-1">
                    {CATEGORIES.map((c) => (
                        <button
                            key={c.key}
                            type="button"
                            onClick={() => setCategory(c.key)}
                            className={`rounded-full px-3.5 py-1.5 text-xs font-medium transition ${
                                category === c.key ? 'bg-[#1C452C] text-white shadow-sm' : 'text-muted-foreground hover:text-foreground'
                            }`}
                        >
                            {c.label}
                        </button>
                    ))}
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <div className="space-y-3 lg:col-span-2">
                        {filtered.map((def) => {
                            const eff = effective[def.key];
                            const isPlanned = def.availability === 'planned';
                            return (
                                <div key={def.key} className="flex flex-col gap-3 rounded-2xl border border-border bg-card p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="text-sm font-semibold">{def.display_name}</span>
                                            <StatusBadge label={isPlanned ? 'Planned' : eff?.source ?? 'Default'} variant={eff?.is_override ? 'info' : 'neutral'} />
                                        </div>
                                        <p className="text-xs text-muted-foreground">{def.description}</p>
                                        <p className="font-mono text-[11px] text-muted-foreground">{def.key}</p>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        {def.type === 'boolean' && (
                                            <button
                                                type="button"
                                                disabled={isPlanned}
                                                onClick={() => saveSetting(def.key, !Boolean(eff?.value))}
                                                className={`rounded-full px-4 py-1.5 text-xs font-medium transition ${
                                                    Boolean(eff?.value) ? 'bg-[#1C452C] text-white' : 'border border-border bg-muted text-muted-foreground'
                                                } disabled:opacity-50`}
                                            >
                                                {Boolean(eff?.value) ? 'Enabled' : 'Disabled'}
                                            </button>
                                        )}

                                        {def.type === 'enum' && (
                                            <select
                                                disabled={isPlanned}
                                                value={String(eff?.value ?? def.default)}
                                                onChange={(e) => saveSetting(def.key, e.target.value)}
                                                className="rounded-xl border border-border bg-background px-3 py-1.5 text-xs"
                                            >
                                                {def.options?.map((opt) => (
                                                    <option key={opt} value={opt}>
                                                        {opt}
                                                    </option>
                                                ))}
                                            </select>
                                        )}

                                        {(def.type === 'string' || def.type === 'integer') && (
                                            <input
                                                type={def.type === 'integer' ? 'number' : 'text'}
                                                disabled={isPlanned}
                                                defaultValue={String(eff?.value ?? def.default)}
                                                onBlur={(e) => saveSetting(def.key, e.target.value)}
                                                className="w-44 rounded-xl border border-border bg-background px-3 py-1.5 text-xs"
                                            />
                                        )}

                                        {eff?.is_override && scope.type !== 'business' && (
                                            <button
                                                type="button"
                                                onClick={() => resetSetting(def.key)}
                                                className="rounded-full border border-border p-1.5 text-muted-foreground hover:bg-muted"
                                                title="Reset to inherited"
                                            >
                                                <RotateCcw className="h-3.5 w-3.5" />
                                            </button>
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>

                    <div className="space-y-4">
                        <div className="rounded-2xl border border-border bg-card p-5">
                            <h3 className="mb-3 flex items-center gap-2 text-sm font-semibold">
                                <Receipt className="h-4 w-4 text-[#2E5A3E]" />
                                Live Demo Receipt ({receiptWidth})
                            </h3>
                            <div
                                className={`mx-auto rounded-xl border border-dashed border-border bg-[#FAF8F3] p-4 font-mono text-xs text-[#20251F] ${
                                    receiptWidth === '58mm' ? 'max-w-[220px]' : 'max-w-[280px]'
                                }`}
                            >
                                <p className="text-center font-bold">{businessName}</p>
                                <p className="text-center text-[10px] text-muted-foreground">DEMO RECEIPT · SAMPLE PREVIEW</p>
                                <div className="my-2 border-t border-dashed border-border" />
                                <div className="flex justify-between">
                                    <span>1x Chicken Tikka</span>
                                    <span>£12.95</span>
                                </div>
                                <div className="my-2 border-t border-dashed border-border" />
                                <p className="text-center text-[11px]">{receiptFooter}</p>
                            </div>
                        </div>

                        <div className="rounded-2xl border border-border bg-card p-5">
                            <h3 className="mb-3 flex items-center gap-2 text-sm font-semibold">
                                <Shield className="h-4 w-4 text-[#2E5A3E]" />
                                Recent Configuration History
                            </h3>
                            <div className="space-y-2 text-xs">
                                {history.length > 0 ? (
                                    history.slice(0, 6).map((h) => (
                                        <div key={h.id} className="flex items-center justify-between border-b border-border/60 pb-1.5 last:border-b-0">
                                            <span className="font-mono">{h.action}</span>
                                            <span className="text-muted-foreground">{h.actor?.email ?? 'System'}</span>
                                        </div>
                                    ))
                                ) : (
                                    <p className="text-muted-foreground">No configuration changes recorded yet.</p>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </RestaurantLayout>
    );
}
