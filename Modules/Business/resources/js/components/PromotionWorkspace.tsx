import { useForm } from '@inertiajs/react';
import { Calendar, CheckCircle2, FileText, Layers, Percent, ShieldAlert, Tag, X } from 'lucide-react';
import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface ProductTargetItem {
    id: number;
    name: string;
    sku: string;
    category_id?: number | null;
    category_name?: string;
    base_price_pence?: number | null;
    variants?: Array<{ id: number; name: string; sku: string; price_pence: number | null }>;
    variant_min_pence?: number | null;
    variant_max_pence?: number | null;
}

interface Props {
    open: boolean;
    onClose: () => void;
    products: ProductTargetItem[];
    categories: Array<{ id: number; name: string; parent_id?: number | null }>;
    branches: Array<{ id: number | string; name: string }>;
    editingPromotion?: any | null;
}

const STEPS = [
    { id: 1, label: 'Campaign Information', desc: 'Name, code & type', icon: FileText },
    { id: 2, label: 'Targets & Exclusions', desc: 'Products & categories', icon: Tag },
    { id: 3, label: 'Conditions', desc: 'Spend & rules', icon: Layers },
    { id: 4, label: 'Rewards', desc: 'Percentage or fixed', icon: Percent },
    { id: 5, label: 'Limits & Priority', desc: 'Caps & stacking', icon: ShieldAlert },
    { id: 6, label: 'Schedule & Scope', desc: 'Branches & hours', icon: Calendar },
    { id: 7, label: 'Review & Save', desc: 'Validate & persist', icon: CheckCircle2 },
];

const PROMO_TYPES = [
    { id: 'product_percentage', label: 'Product Discount', desc: 'R050 Preview Ready', color: 'from-[#E5F0D2] to-[#BAD68D] text-[#24432B]' },
    { id: 'category_percentage', label: 'Category Discount', desc: 'R051 Preview Ready', color: 'from-[#DBEAFE] to-[#93C5FD] text-blue-950' },
    { id: 'order_percentage', label: 'Basket Discount', desc: 'R052 Preview Ready', color: 'from-[#EDE4FF] to-[#C9B4F5] text-violet-950' },
    { id: 'buy_x_get_y', label: 'Buy X Get Y / Bundle', desc: 'R057 Preview Ready', color: 'from-[#FEF3C7] to-[#F5D477] text-amber-950' },
];

export default function PromotionWorkspace({ open, onClose, products, categories, branches, editingPromotion, availablePromotions = [] }: Props) {
    const [step, setStep] = useState(1);
    const [promoSearch, setPromoSearch] = useState('');
    const [targetSearch, setTargetSearch] = useState('');
    const [targetCatFilter, setTargetCatFilter] = useState('all');
    const latestVersion = editingPromotion?.versions?.[0];

    const form = useForm({
        code: editingPromotion?.code ?? '',
        internal_name: editingPromotion?.internal_name ?? '',
        customer_title: editingPromotion?.customer_title ?? '',
        description: editingPromotion?.description ?? '',
        promotion_type: editingPromotion?.promotion_type ?? 'product_percentage',
        targets: latestVersion?.targets ?? { product_ids: [] as number[], category_ids: [] as number[] },
        conditions: latestVersion?.conditions ?? { min_spend_pence: null as number | null, max_spend_pence: null as number | null, rules: [] as any[] },
        rewards: latestVersion?.rewards ?? { type: 'percentage', percentage_bps: 2000, amount_pence: 0 },
        caps: latestVersion?.caps ?? { max_discount_pence: null as number | null },
        schedules: latestVersion?.schedules ?? { timezone: 'Europe/London', days: [] as string[] },
        priority: latestVersion?.priority ?? 100,
        is_stackable: latestVersion?.is_stackable ?? false,
        combination_policy: latestVersion?.combination_policy ?? (latestVersion?.is_stackable ? 'STACKABLE' : 'NON_STACKABLE'),
        discount_basis: latestVersion?.discount_basis ?? 'REMAINING_ELIGIBLE',
        compatible_promotion_ids: (latestVersion?.compatible_promotion_ids ?? []) as Array<string | number>,
        stacking_group: latestVersion?.stacking_group ?? '',
        branch_scope: latestVersion?.branch_scope ?? ([] as (string | number)[]),
        channel_scope: latestVersion?.channel_scope ?? (['pos'] as string[]),
    });

    if (!open) return null;

    const isR050Supported = form.data.promotion_type === 'product_percentage' || form.data.promotion_type === 'product_fixed';

    const handleSubmit = (e?: React.FormEvent) => {
        e?.preventDefault();
        form.post('/restaurant/pricing/promotions', {
            onSuccess: () => {
                form.reset();
                setStep(1);
                onClose();
            },
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-2 sm:p-4">
            <div className="w-[96vw] max-w-[1360px] h-[90dvh] rounded-2xl overflow-hidden flex flex-col bg-[#FAF8F3] dark:bg-[#0D120E] border border-black/10 dark:border-white/10 shadow-2xl">
                {/* Fixed Header */}
                <div className="flex items-center justify-between px-6 py-4 bg-[#24432B] text-white shrink-0">
                    <div>
                        <h2 className="text-lg font-semibold">
                            {editingPromotion ? `Edit Promotion — ${editingPromotion.internal_name}` : 'Create Product Promotion Workspace'}
                        </h2>
                        <p className="text-xs text-white/80">
                            {isR050Supported ? 'R050–R058 Evaluator Ready for Preview' : 'Draft-Only Schema (Future Evaluation Engine)'}
                        </p>
                    </div>
                    <button type="button" onClick={onClose} className="p-1.5 rounded-lg hover:bg-white/10" aria-label="Close">
                        <X className="w-5 h-5" />
                    </button>
                </div>

                {/* 3-Column Body */}
                <div className="flex flex-1 min-h-0 overflow-hidden">
                    {/* Left Navigation (240px, full readable labels) */}
                    <aside className="w-[240px] shrink-0 border-r border-black/10 dark:border-white/10 p-3.5 bg-[#F9F6F1] dark:bg-[#171F16] hidden md:block overflow-y-auto">
                        <nav className="space-y-1.5">
                            {STEPS.map((s) => {
                                const Icon = s.icon;
                                const active = step === s.id;
                                return (
                                    <button
                                        key={s.id}
                                        type="button"
                                        onClick={() => setStep(s.id)}
                                        className={`w-full flex items-start gap-2.5 px-3 py-2.5 rounded-xl text-left transition-all ${
                                            active
                                                ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]'
                                                : 'text-neutral-700 dark:text-neutral-300 hover:bg-black/5'
                                        }`}
                                    >
                                        <Icon className="w-4 h-4 shrink-0 mt-0.5" />
                                        <div>
                                            <div className="text-xs font-semibold leading-tight">{s.id}. {s.label}</div>
                                            <div className={`text-[10px] mt-0.5 ${active ? 'opacity-80' : 'text-neutral-500'}`}>{s.desc}</div>
                                        </div>
                                    </button>
                                );
                            })}
                        </nav>
                    </aside>

                    {/* Central Scrollable Editor */}
                    <main className="flex-1 overflow-y-auto p-6">
                        <form id="promotion-form" onSubmit={handleSubmit} className="space-y-5">
                            {step === 1 && (
                                <div className="space-y-5">
                                    <h3 className="text-base font-semibold">Step 1 — Campaign Information</h3>
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <Label>Internal Campaign Name</Label>
                                            <Input value={form.data.internal_name} onChange={(e) => form.setData('internal_name', e.target.value)} placeholder="e.g. Grilled Wings Special" required />
                                        </div>
                                        <div>
                                            <Label>Unique Campaign Code</Label>
                                            <Input value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} placeholder="e.g. WINGS-20" required />
                                        </div>
                                        <div>
                                            <Label>Customer-Facing Title</Label>
                                            <Input value={form.data.customer_title} onChange={(e) => form.setData('customer_title', e.target.value)} placeholder="Optional display title" />
                                        </div>
                                        <div>
                                            <Label>Description</Label>
                                            <Input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} placeholder="Internal notes & scope" />
                                        </div>
                                    </div>

                                    <div>
                                        <Label className="mb-2 block">Promotion Target Type</Label>
                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            {PROMO_TYPES.map((t) => (
                                                <button
                                                    key={t.id}
                                                    type="button"
                                                    onClick={() => form.setData('promotion_type', t.id)}
                                                    className={`p-3.5 rounded-xl text-left border-2 transition-all bg-gradient-to-br ${t.color} ${
                                                        form.data.promotion_type === t.id ? 'border-[#24432B] ring-2 ring-[#24432B]/20' : 'border-transparent opacity-85 hover:opacity-100'
                                                    }`}
                                                >
                                                    <div className="font-bold text-sm">{t.label}</div>
                                                    <div className="text-xs opacity-80 mt-0.5">{t.desc}</div>
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                </div>
                            )}

                            {step === 2 && (
                                <div className="space-y-4">
                                    <h3 className="text-base font-semibold">
                                        Step 2 — {form.data.promotion_type.startsWith('category') ? 'Select Eligible Categories' : 'Select Products & Variants'}
                                    </h3>
                                    {form.data.promotion_type.startsWith('category') ? (
                                        <div className="space-y-3">
                                            <Input
                                                value={targetSearch}
                                                onChange={(e) => setTargetSearch(e.target.value)}
                                                placeholder="Search categories..."
                                            />
                                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-72 overflow-y-auto">
                                                {categories
                                                    .filter((c) => c.name.toLowerCase().includes(targetSearch.toLowerCase()))
                                                    .map((c) => {
                                                        const checked = form.data.targets.category_ids.includes(c.id);
                                                        return (
                                                            <label
                                                                key={c.id}
                                                                className={`p-3 rounded-xl border flex items-center justify-between cursor-pointer text-sm ${
                                                                    checked ? 'border-[#24432B] bg-[#E4F0D5] dark:bg-[#1B2B1E]' : 'bg-white dark:bg-[#171F16]'
                                                                }`}
                                                            >
                                                                <span className="flex items-center gap-2 font-medium">
                                                                    <input
                                                                        type="checkbox"
                                                                        checked={checked}
                                                                        onChange={(e) => {
                                                                            const next = e.target.checked
                                                                                ? [...form.data.targets.category_ids, c.id]
                                                                                : form.data.targets.category_ids.filter((id: number) => id !== c.id);
                                                                            form.setData('targets', { ...form.data.targets, category_ids: next });
                                                                        }}
                                                                    />
                                                                    {c.name}
                                                                </span>
                                                                {checked && <span className="text-[11px] font-semibold text-[#24432B]">Selected</span>}
                                                            </label>
                                                        );
                                                    })}
                                            </div>
                                        </div>
                                    ) : (
                                        <div className="space-y-3">
                                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                <Input
                                                    value={targetSearch}
                                                    onChange={(e) => setTargetSearch(e.target.value)}
                                                    placeholder="Search product name or SKU..."
                                                />
                                                <select
                                                    value={targetCatFilter}
                                                    onChange={(e) => setTargetCatFilter(e.target.value)}
                                                    className="h-10 rounded-xl border px-3 text-sm bg-white dark:bg-[#171F16]"
                                                >
                                                    <option value="all">All Categories (Filter Only)</option>
                                                    {categories.map((c) => (
                                                        <option key={c.id} value={String(c.id)}>{c.name}</option>
                                                    ))}
                                                </select>
                                            </div>
                                            <div className="space-y-2 max-h-72 overflow-y-auto pr-1">
                                                {products
                                                    .filter((p) => {
                                                        const matchSearch = targetSearch.trim() === '' || p.name.toLowerCase().includes(targetSearch.toLowerCase()) || p.sku.toLowerCase().includes(targetSearch.toLowerCase());
                                                        const matchCat = targetCatFilter === 'all' || String(p.category_id) === targetCatFilter;
                                                        return matchSearch && matchCat;
                                                    })
                                                    .map((p) => {
                                                        const checked = form.data.targets.product_ids.includes(p.id);
                                                        const priceText = (p.variants?.length ?? 0) > 0
                                                            ? (p.variant_min_pence !== null && p.variant_min_pence !== undefined
                                                                ? (p.variant_min_pence === p.variant_max_pence
                                                                    ? `£${(p.variant_min_pence / 100).toFixed(2)}`
                                                                    : `£${(p.variant_min_pence / 100).toFixed(2)}–£${((p.variant_max_pence ?? 0) / 100).toFixed(2)}`)
                                                                : 'Variant Price Missing')
                                                            : (p.base_price_pence ? `£${(p.base_price_pence / 100).toFixed(2)}` : 'Selling Price Missing');

                                                        return (
                                                            <label
                                                                key={p.id}
                                                                className={`p-3 rounded-xl border flex items-center justify-between cursor-pointer text-sm ${
                                                                    checked ? 'border-[#24432B] bg-[#E4F0D5] dark:bg-[#1B2B1E]' : 'bg-white dark:bg-[#171F16]'
                                                                }`}
                                                            >
                                                                <div className="flex items-center gap-2.5 min-w-0">
                                                                    <input
                                                                        type="checkbox"
                                                                        checked={checked}
                                                                        onChange={(e) => {
                                                                            const next = e.target.checked
                                                                                ? [...form.data.targets.product_ids, p.id]
                                                                                : form.data.targets.product_ids.filter((id: number) => id !== p.id);
                                                                            form.setData('targets', { ...form.data.targets, product_ids: next });
                                                                        }}
                                                                    />
                                                                    <div className="min-w-0">
                                                                        <div className="font-semibold truncate">{p.name}</div>
                                                                        <div className="text-[11px] text-neutral-500">{p.sku} • {p.category_name} {(p.variants?.length ?? 0) > 0 ? `• ${p.variants?.length} variants` : ''}</div>
                                                                    </div>
                                                                </div>
                                                                <div className="font-bold text-xs shrink-0">{priceText}</div>
                                                            </label>
                                                        );
                                                    })}
                                            </div>
                                        </div>
                                    )}
                                </div>
                            )}

                            {step === 3 && (
                                <div className="space-y-4">
                                    <h3 className="text-base font-semibold">Step 3 — Declarative Spend Conditions</h3>
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <Label>Minimum Spend (pence)</Label>
                                            <Input type="number" value={form.data.conditions.min_spend_pence ?? ''} onChange={(e) => form.setData('conditions', { ...form.data.conditions, min_spend_pence: e.target.value ? Number(e.target.value) : null })} />
                                        </div>
                                        <div>
                                            <Label>Maximum Spend (pence)</Label>
                                            <Input type="number" value={form.data.conditions.max_spend_pence ?? ''} onChange={(e) => form.setData('conditions', { ...form.data.conditions, max_spend_pence: e.target.value ? Number(e.target.value) : null })} />
                                        </div>
                                    </div>
                                </div>
                            )}

                            {step === 4 && (
                                <div className="space-y-4">
                                    <h3 className="text-base font-semibold">Step 4 — Reward Definition</h3>
                                    <div>
                                        <Label>Percentage (Basis Points, 2000 = 20%)</Label>
                                        <Input type="number" min={0} max={10000} value={form.data.rewards.percentage_bps} onChange={(e) => form.setData('rewards', { ...form.data.rewards, percentage_bps: Number(e.target.value) })} />
                                    </div>
                                </div>
                            )}

                            {step === 5 && (
                                <div className="space-y-4">
                                    <h3 className="text-base font-semibold">Step 5 — Limits & Priority</h3>
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <Label>Combination Policy</Label>
                                            <select
                                                className="mt-1 w-full rounded-md border border-black/15 dark:border-white/15 bg-white dark:bg-[#171F16] px-3 py-2 text-sm"
                                                value={form.data.combination_policy}
                                                onChange={(e) => {
                                                    const val = e.target.value;
                                                    form.setData('combination_policy', val);
                                                    form.setData('is_stackable', val === 'STACKABLE');
                                                }}
                                            >
                                                <option value="NON_STACKABLE">NON_STACKABLE (Default — Best Benefit Wins)</option>
                                                <option value="STACKABLE">STACKABLE (Explicit Reciprocal Compatibility)</option>
                                                <option value="EXCLUSIVE">EXCLUSIVE (Blocks All Other Promotions)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <Label>Discount Calculation Basis</Label>
                                            <select
                                                className="mt-1 w-full rounded-md border border-black/15 dark:border-white/15 bg-white dark:bg-[#171F16] px-3 py-2 text-sm"
                                                value={form.data.discount_basis}
                                                onChange={(e) => form.setData('discount_basis', e.target.value)}
                                            >
                                                <option value="REMAINING_ELIGIBLE">REMAINING_ELIGIBLE (After Higher-Priority Discounts)</option>
                                                <option value="ORIGINAL_ELIGIBLE">ORIGINAL_ELIGIBLE (Pre-Discount Eligible Subtotal)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <Label>Maximum Discount Cap (pence)</Label>
                                            <Input type="number" min={0} value={form.data.caps.max_discount_pence ?? ''} onChange={(e) => form.setData('caps', { max_discount_pence: e.target.value ? Number(e.target.value) : null })} />
                                        </div>
                                        <div>
                                            <Label>Priority (Higher applies first)</Label>
                                            <Input type="number" min={0} max={100000} value={form.data.priority} onChange={(e) => form.setData('priority', Number(e.target.value))} />
                                        </div>
                                    </div>

                                    {form.data.combination_policy === 'STACKABLE' && (
                                        <div className="p-4 rounded-xl border border-black/10 dark:border-white/10 space-y-3 bg-black/[0.02] dark:bg-white/[0.02]">
                                            <div className="flex items-center justify-between">
                                                <Label className="font-semibold">Compatible Promotions (Reciprocal Required)</Label>
                                                <span className="text-xs text-neutral-500">Both campaigns must allow each other</span>
                                            </div>
                                            <Input
                                                placeholder="Search compatible promotions..."
                                                value={promoSearch}
                                                onChange={(e) => setPromoSearch(e.target.value)}
                                            />
                                            <div className="max-h-40 overflow-y-auto space-y-1.5">
                                                {availablePromotions
                                                    .filter((ap) => ap.id !== editingPromotion?.id)
                                                    .filter((ap) =>
                                                        !promoSearch.trim() ||
                                                        ap.internal_name.toLowerCase().includes(promoSearch.toLowerCase()) ||
                                                        ap.code.toLowerCase().includes(promoSearch.toLowerCase())
                                                    )
                                                    .map((ap) => {
                                                        const checked = form.data.compatible_promotion_ids.map(String).includes(String(ap.id));
                                                        return (
                                                            <label key={ap.id} className="flex items-center gap-2 text-sm cursor-pointer p-1.5 rounded hover:bg-black/5 dark:hover:bg-white/5">
                                                                <input
                                                                    type="checkbox"
                                                                    checked={checked}
                                                                    onChange={(e) => {
                                                                        const next = e.target.checked
                                                                            ? [...form.data.compatible_promotion_ids, String(ap.id)]
                                                                            : form.data.compatible_promotion_ids.filter((id) => String(id) !== String(ap.id));
                                                                        form.setData('compatible_promotion_ids', next);
                                                                    }}
                                                                />
                                                                <span className="font-mono text-xs text-neutral-500">{ap.code}</span>
                                                                <span>{ap.internal_name}</span>
                                                            </label>
                                                        );
                                                    })}
                                                {availablePromotions.filter((ap) => ap.id !== editingPromotion?.id).length === 0 && (
                                                    <div className="text-xs text-neutral-500">No other promotions available to pair yet.</div>
                                                )}
                                            </div>
                                            {form.data.compatible_promotion_ids.length === 0 && (
                                                <div className="text-xs text-amber-700 dark:text-amber-300">
                                                    Warning: STACKABLE is selected, but no compatible promotions are chosen. This campaign will behave as standalone until paired reciprocally.
                                                </div>
                                            )}
                                        </div>
                                    )}

                                    <div className="p-3 rounded-lg bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 text-xs text-blue-900 dark:text-blue-200">
                                        <strong>Application Order:</strong> Eligible combinations are evaluated deterministically by highest total savings, then highest priority ({form.data.priority}), then stable promotion ID.
                                    </div>
                                </div>
                            )}

                            {step === 6 && (
                                <div className="space-y-4">
                                    <h3 className="text-base font-semibold">Step 6 — Schedule & Branch Scope ({branches.length} Branches)</h3>
                                    <p className="text-sm text-neutral-500">Timezone: Europe/London • Default non-stackable.</p>
                                </div>
                            )}

                            {step === 7 && (
                                <div className="space-y-4">
                                    <h3 className="text-base font-semibold">Step 7 — Review & Save</h3>
                                    <div className="p-4 rounded-xl bg-white dark:bg-[#171F16] border text-sm space-y-1">
                                        <div><strong>Name:</strong> {form.data.internal_name || 'Not Configured'}</div>
                                        <div><strong>Code:</strong> {form.data.code || 'Not Configured'}</div>
                                        <div><strong>Reward:</strong> {(form.data.rewards.percentage_bps / 100).toFixed(0)}% ({form.data.rewards.percentage_bps} bps)</div>
                                    </div>
                                </div>
                            )}
                        </form>
                    </main>

                    {/* Right Persistent Live Summary (310px) */}
                    <aside className="w-[310px] shrink-0 border-l border-black/10 dark:border-white/10 p-4 bg-[#F9F6F1] dark:bg-[#171F16] hidden lg:block space-y-3 text-sm overflow-y-auto">
                        <div className="text-xs font-semibold uppercase tracking-wider text-neutral-500">Promotion Summary</div>
                        <div className="p-3.5 rounded-xl bg-gradient-to-br from-[#EDE4FF] to-[#D8C7FF] dark:from-[#33264C] dark:to-[#4A386B]">
                            <div className="text-[11px] font-semibold uppercase tracking-wider text-violet-900 dark:text-violet-200">
                                {form.data.internal_name || 'New Promotion'}
                            </div>
                            <div className="text-2xl font-bold text-violet-950 dark:text-white mt-0.5">
                                {(form.data.rewards.percentage_bps / 100).toFixed(0)}% OFF
                            </div>
                            <div className="text-xs text-violet-800 dark:text-violet-200">
                                {isR050Supported ? 'Calculation Available (R050–R058)' : 'Draft Only (Future Engine)'}
                            </div>
                        </div>
                        <div className="flex justify-between"><span>Selected products</span><strong>{form.data.targets.product_ids.length}</strong></div>
                        <div className="flex justify-between"><span>Selected categories</span><strong>{form.data.targets.category_ids.length}</strong></div>
                        <div className="flex justify-between"><span>Paid extras</span><strong>Excluded</strong></div>
                        <div className="flex justify-between"><span>Status</span><strong>Draft</strong></div>
                        {form.data.targets.product_ids.length === 0 && form.data.targets.category_ids.length === 0 ? (
                            <div className="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 text-amber-900 dark:text-amber-200">
                                <div className="text-xs font-semibold">No Targets Selected</div>
                                <div className="text-[11px] mt-0.5">Select Products or Categories to Preview</div>
                            </div>
                        ) : (
                            (() => {
                                const firstProd = products.find((p) => form.data.targets.product_ids.includes(p.id));
                                const samplePence = firstProd?.variant_min_pence ?? firstProd?.base_price_pence ?? null;
                                if (samplePence === null) {
                                    return (
                                        <div className="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 text-amber-900 text-xs">
                                            Select a priced product to preview discount.
                                        </div>
                                    );
                                }
                                const discounted = samplePence - Math.round((samplePence * form.data.rewards.percentage_bps) / 10000);
                                return (
                                    <div className="p-3.5 rounded-xl bg-gradient-to-br from-[#D1FAE5] to-[#A7F3D0] dark:from-[#143D32] dark:to-[#1E5645]">
                                        <div className="text-[11px] font-semibold uppercase tracking-wider text-emerald-900 dark:text-emerald-200">
                                            {firstProd?.name} — Preview (£{(samplePence / 100).toFixed(2)})
                                        </div>
                                        <div className="flex items-baseline gap-2 mt-0.5">
                                            <span className="text-2xl font-bold text-emerald-950 dark:text-white">
                                                £{(discounted / 100).toFixed(2)}
                                            </span>
                                            <span className="text-xs line-through text-emerald-800/70 dark:text-emerald-200/70">
                                                £{(samplePence / 100).toFixed(2)}
                                            </span>
                                        </div>
                                    </div>
                                );
                            })()
                        )}
                    </aside>
                </div>

                {/* Persistent Footer with Save Draft on every step */}
                <div className="flex items-center justify-between px-6 py-3.5 border-t border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] shrink-0">
                    <Button type="button" variant="outline" onClick={onClose}>Cancel</Button>
                    <div className="flex gap-2">
                        <Button type="button" variant="outline" disabled={step === 1} onClick={() => setStep((s) => Math.max(1, s - 1))}>Previous</Button>
                        <Button type="button" variant="outline" disabled={form.processing} onClick={() => handleSubmit()}>
                            Save Draft
                        </Button>
                        <Button type="button" disabled={step === 7} onClick={() => setStep((s) => Math.min(7, s + 1))} className="bg-[#24432B] text-white">Next</Button>
                    </div>
                </div>
            </div>
        </div>
    );
}
