import { Head } from '@inertiajs/react';
import {
    Calculator,
    CheckCircle2,
    Eye,
    Layers,
    Minus,
    Plus,
    Search,
    ShoppingBag,
    Sparkles,
    Tag,
    Trash2,
} from 'lucide-react';
import React, { useEffect, useMemo, useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { calculatePricing, type PricingLineInput } from '@/lib/pricing/engine';
import { formatPenceToGbp } from '@/lib/pricing/money';
import PriceBreakdownWorkspace from '../../components/PriceBreakdownWorkspace';

interface VariantItem {
    id: number;
    name: string;
    sku: string;
    price_pence: number | null;
    is_default: boolean;
    is_available: boolean;
}

interface ModifierGroupItem {
    id: number;
    name: string;
    selection_type: string;
    is_required: boolean;
    min_select: number;
    max_select: number;
    options: Array<{ id: number; name: string; price_pence: number; is_default: boolean }>;
}

interface CatalogueProduct {
    id: number;
    name: string;
    sku: string;
    category_id: number | null;
    category_name: string;
    product_type: string;
    base_price_pence: number | null;
    variants: VariantItem[];
    variant_min_pence: number | null;
    variant_max_pence: number | null;
    modifier_groups: ModifierGroupItem[];
}

interface Props {
    branches: Array<{ id: number | string; name: string; code?: string }>;
    categories: Array<{ id: number; name: string }>;
    products: CatalogueProduct[];
    contractVersion: string;
}

const SYNTHETIC_FIXTURES: CatalogueProduct[] = [
    {
        id: -1,
        name: 'Synthetic Burger',
        sku: 'SYN-BRG-01',
        category_id: null,
        category_name: 'Test Fixtures',
        product_type: 'simple',
        base_price_pence: 549,
        variants: [],
        variant_min_pence: null,
        variant_max_pence: null,
        modifier_groups: [],
    },
    {
        id: -2,
        name: 'Synthetic Large Burger',
        sku: 'SYN-BRG-02',
        category_id: null,
        category_name: 'Test Fixtures',
        product_type: 'simple',
        base_price_pence: 749,
        variants: [],
        variant_min_pence: null,
        variant_max_pence: null,
        modifier_groups: [],
    },
    {
        id: -3,
        name: 'Synthetic Family Platter (Combo)',
        sku: 'SYN-PLT-01',
        category_id: null,
        category_name: 'Test Fixtures',
        product_type: 'combo',
        base_price_pence: 2799,
        variants: [],
        variant_min_pence: null,
        variant_max_pence: null,
        modifier_groups: [],
    },
];

export default function Simulator({ branches, categories, products, contractVersion }: Props) {
    const [mode, setMode] = useState<'catalogue' | 'fixtures'>('catalogue');
    const [selectedBranch, setSelectedBranch] = useState(branches[0]?.id ?? '');
    const [channel, setChannel] = useState<'pos' | 'delivery' | 'collection'>('pos');
    const [searchQuery, setSearchQuery] = useState('');
    const [selectedCategoryId, setSelectedCategoryId] = useState<string>('all');

    const activePool = mode === 'catalogue' ? products : SYNTHETIC_FIXTURES;
    const filteredProducts = useMemo(() => {
        return activePool.filter((p) => {
            const matchesSearch =
                searchQuery.trim() === '' ||
                p.name.toLowerCase().includes(searchQuery.toLowerCase()) ||
                p.sku.toLowerCase().includes(searchQuery.toLowerCase());
            const matchesCat =
                mode === 'fixtures' ||
                selectedCategoryId === 'all' ||
                String(p.category_id) === selectedCategoryId;
            return matchesSearch && matchesCat;
        });
    }, [activePool, searchQuery, selectedCategoryId, mode]);

    const [selectedProduct, setSelectedProduct] = useState<CatalogueProduct | null>(products[0] ?? null);
    const [selectedVariant, setSelectedVariant] = useState<VariantItem | null>(null);
    const [selectedModifiers, setSelectedModifiers] = useState<Record<number, number>>({});
    const [quantity, setQuantity] = useState(1);

    // Synthetic fixture extras (only in Test Fixtures mode)
    const [synCheeseQty, setSynCheeseQty] = useState(0);
    const [synSauceQty, setSynSauceQty] = useState(0);
    const [synMealUpgrade, setSynMealUpgrade] = useState(false);
    const [synSharedExtra, setSynSharedExtra] = useState(false);

    // Multi-product basket
    const [basketLines, setBasketLines] = useState<PricingLineInput[]>([]);
    const [breakdownOpen, setBreakdownOpen] = useState(false);
    const [laravelResult, setLaravelResult] = useState<any>(null);

    const handleSwitchMode = (nextMode: 'catalogue' | 'fixtures') => {
        setMode(nextMode);
        setBasketLines([]);
        setLaravelResult(null);
        setSelectedModifiers({});
        setQuantity(1);
        setSynCheeseQty(0);
        setSynSauceQty(0);
        setSynMealUpgrade(false);
        setSynSharedExtra(false);
        const first = nextMode === 'catalogue' ? (products[0] ?? null) : SYNTHETIC_FIXTURES[0];
        setSelectedProduct(first);
        setSelectedVariant(first?.variants?.find((v) => v.is_default) ?? first?.variants?.[0] ?? null);
    };

    const handleSelectProduct = (p: CatalogueProduct) => {
        setSelectedProduct(p);
        setSelectedModifiers({});
        setQuantity(1);
        if (p.variants.length > 0) {
            setSelectedVariant(p.variants.find((v) => v.is_default) ?? p.variants[0]);
        } else {
            setSelectedVariant(null);
        }
    };

    const activeBasePricePence = useMemo(() => {
        if (!selectedProduct) return null;
        if (selectedProduct.variants.length > 0) {
            return selectedVariant?.price_pence ?? null;
        }
        return selectedProduct.base_price_pence;
    }, [selectedProduct, selectedVariant]);

    const currentDraftLine: PricingLineInput | null = useMemo(() => {
        if (!selectedProduct || activeBasePricePence === null) return null;
        const modifiers: PricingLineInput['modifiers'] = [];

        if (mode === 'fixtures') {
            if (synCheeseQty > 0) modifiers.push({ name: 'Extra Cheese', unit_price_pence: 100, quantity: synCheeseQty, charge_scope: 'per_item' });
            if (synSauceQty > 0) modifiers.push({ name: 'Extra Sauce', unit_price_pence: 69, quantity: synSauceQty, charge_scope: 'per_item' });
            if (synSharedExtra) modifiers.push({ name: 'Shared Dip', unit_price_pence: 99, quantity: 1, charge_scope: 'once_per_line' });
        } else {
            selectedProduct.modifier_groups.forEach((g) => {
                g.options.forEach((opt) => {
                    const qty = selectedModifiers[opt.id] ?? 0;
                    if (qty > 0) {
                        modifiers.push({ name: `${g.name}: ${opt.name}`, unit_price_pence: opt.price_pence, quantity: qty, charge_scope: 'per_item' });
                    }
                });
            });
        }

        const upgrades = mode === 'fixtures' && synMealUpgrade
            ? [{ name: 'Meal Upgrade', unit_price_pence: 299, charge_scope: 'per_item' as const }]
            : [];

        return {
            line_id: `line-${Date.now()}`,
            product_name: selectedVariant ? `${selectedProduct.name} (${selectedVariant.name})` : selectedProduct.name,
            base_price_pence: activeBasePricePence,
            quantity,
            modifiers,
            upgrades,
        };
    }, [selectedProduct, selectedVariant, activeBasePricePence, quantity, mode, synCheeseQty, synSauceQty, synMealUpgrade, synSharedExtra, selectedModifiers]);

    const activeLines = basketLines.length > 0 ? basketLines : (currentDraftLine ? [currentDraftLine] : []);

    const tsResult = useMemo(() => {
        if (activeLines.length === 0) return null;
        try {
            return calculatePricing({ currency: 'GBP', lines: activeLines });
        } catch {
            return null;
        }
    }, [activeLines]);

    useEffect(() => {
        if (activeLines.length === 0) {
            setLaravelResult(null);
            return;
        }
        let cancelled = false;
        const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';
        fetch('/restaurant/pricing/simulator/calculate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ currency: 'GBP', lines: activeLines }),
        })
            .then((r) => (r.ok ? r.json() : null))
            .then((data) => {
                if (!cancelled && data) setLaravelResult(data);
            })
            .catch(() => {
                if (!cancelled) setLaravelResult(null);
            });
        return () => {
            cancelled = true;
        };
    }, [activeLines]);

    const parityStatus: 'Pending Comparison' | 'Matched' | 'Mismatch' | 'Not Available' = useMemo(() => {
        if (!tsResult) return 'Not Available';
        if (!laravelResult) return 'Pending Comparison';
        return tsResult.basket_subtotal_pence === laravelResult.basket_subtotal_pence ? 'Matched' : 'Mismatch';
    }, [tsResult, laravelResult]);

    const displayResult = laravelResult ?? tsResult;
    const baseTotalPence = displayResult ? displayResult.lines.reduce((acc: number, l: any) => acc + l.base_price_pence * l.quantity, 0) : null;
    const modTotalPence = displayResult ? displayResult.lines.reduce((acc: number, l: any) => acc + l.per_item_modifier_pence * l.quantity + l.once_per_line_pence, 0) : null;
    const upgradeTotalPence = displayResult ? displayResult.lines.reduce((acc: number, l: any) => acc + l.per_item_upgrade_pence * l.quantity, 0) : null;

    const branchName = branches.find((b) => String(b.id) === String(selectedBranch))?.name ?? 'Default Branch';

    return (
        <>
            <Head title="Pricing Simulator" />

            <div className="p-6 space-y-6">
                {/* Header & Mode Switcher */}
                <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                            Pricing Contract Simulator
                        </h1>
                        <p className="text-sm text-neutral-600 dark:text-neutral-400">
                            Before Discounts — VAT Breakdown Not Calculated • Contract v{contractVersion}
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <div className="inline-flex rounded-xl p-1 bg-black/5 dark:bg-white/10">
                            <button
                                type="button"
                                onClick={() => handleSwitchMode('catalogue')}
                                className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                                    mode === 'catalogue' ? 'bg-[#24432B] text-white' : 'text-neutral-600 dark:text-neutral-300'
                                }`}
                            >
                                Restaurant Catalogue
                            </button>
                            <button
                                type="button"
                                onClick={() => handleSwitchMode('fixtures')}
                                className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                                    mode === 'fixtures' ? 'bg-[#24432B] text-white' : 'text-neutral-600 dark:text-neutral-300'
                                }`}
                            >
                                Test Fixtures
                            </button>
                        </div>

                        <select
                            value={selectedBranch}
                            onChange={(e) => setSelectedBranch(e.target.value)}
                            className="h-9 rounded-xl border border-black/15 dark:border-white/15 bg-white dark:bg-[#171F16] px-3 text-xs font-medium"
                        >
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>{b.name}</option>
                            ))}
                        </select>

                        <select
                            value={channel}
                            onChange={(e) => setChannel(e.target.value as 'pos' | 'delivery' | 'collection')}
                            className="h-9 rounded-xl border border-black/15 dark:border-white/15 bg-white dark:bg-[#171F16] px-3 text-xs font-medium"
                        >
                            <option value="pos">POS Counter</option>
                            <option value="collection">Collection</option>
                            <option value="delivery">Delivery</option>
                        </select>
                    </div>
                </div>

                {/* 4 Colourful GBP Summary Cards */}
                <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <ColorfulMetricCard
                        title="Base Amount"
                        value={0}
                        subtitle={baseTotalPence !== null ? `${formatPenceToGbp(baseTotalPence)} (${baseTotalPence}p)` : '—'}
                        icon={Tag}
                        variant="sage"
                    />
                    <ColorfulMetricCard
                        title="Modifier Charges"
                        value={0}
                        subtitle={modTotalPence !== null ? `${formatPenceToGbp(modTotalPence)} (${modTotalPence}p)` : '—'}
                        icon={Layers}
                        variant="amber"
                    />
                    <ColorfulMetricCard
                        title="Combo / Upgrade"
                        value={0}
                        subtitle={upgradeTotalPence !== null ? `${formatPenceToGbp(upgradeTotalPence)} (${upgradeTotalPence}p)` : '—'}
                        icon={Sparkles}
                        variant="violet"
                    />
                    <ColorfulMetricCard
                        title="Inclusive Subtotal"
                        value={0}
                        subtitle={displayResult ? `${displayResult.basket_subtotal_formatted} (${displayResult.basket_subtotal_pence}p)` : '—'}
                        icon={Calculator}
                        variant="emerald"
                    />
                </div>

                {/* 3-Panel Workspace */}
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    {/* LEFT PANEL (28% -> 4 cols): Catalogue Browser */}
                    <div className="lg:col-span-4 rounded-2xl border border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] p-4 space-y-3 flex flex-col max-h-[640px]">
                        <div className="relative">
                            <Search className="w-4 h-4 absolute left-3 top-2.5 text-neutral-400" />
                            <Input
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="Search by product name or SKU..."
                                className="pl-9 h-9 text-sm"
                            />
                        </div>

                        {mode === 'catalogue' && (
                            <select
                                value={selectedCategoryId}
                                onChange={(e) => setSelectedCategoryId(e.target.value)}
                                className="h-9 rounded-xl border border-black/15 dark:border-white/15 bg-white dark:bg-[#0D120E] px-3 text-xs"
                            >
                                <option value="all">All Categories</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={String(c.id)}>{c.name}</option>
                                ))}
                            </select>
                        )}

                        <div className="flex-1 overflow-y-auto space-y-2 pr-1">
                            {filteredProducts.map((p) => {
                                const priceLabel = p.variants.length > 0
                                    ? (p.variant_min_pence !== null
                                        ? (p.variant_min_pence === p.variant_max_pence
                                            ? formatPenceToGbp(p.variant_min_pence)
                                            : `${formatPenceToGbp(p.variant_min_pence)} – ${formatPenceToGbp(p.variant_max_pence!)}`)
                                        : 'Variant Price Missing')
                                    : (p.base_price_pence !== null ? formatPenceToGbp(p.base_price_pence) : 'Selling Price Missing');

                                return (
                                    <button
                                        key={p.id}
                                        type="button"
                                        onClick={() => handleSelectProduct(p)}
                                        className={`w-full p-3 rounded-xl text-left border transition-all flex items-center justify-between gap-2 ${
                                            selectedProduct?.id === p.id
                                                ? 'border-[#24432B] bg-[#E4F0D5] dark:bg-[#1B2B1E] dark:border-[#CADFA4]'
                                                : 'border-black/10 dark:border-white/10 bg-white dark:bg-[#0D120E]'
                                        }`}
                                    >
                                        <div className="min-w-0">
                                            <div className="font-semibold text-sm truncate">{p.name}</div>
                                            <div className="text-[11px] text-neutral-500 truncate">
                                                {p.sku} • {p.category_name} {p.variants.length > 0 ? `• ${p.variants.length} variants` : ''}
                                            </div>
                                        </div>
                                        <div className={`text-xs font-bold shrink-0 ${priceLabel === 'Price Not Configured' ? 'text-amber-600' : 'text-[#24432B] dark:text-[#CADFA4]'}`}>
                                            {priceLabel}
                                        </div>
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    {/* CENTER PANEL (42% -> 4 cols): Product Configuration */}
                    <div className="lg:col-span-4 rounded-2xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] p-5 space-y-4 max-h-[640px] overflow-y-auto">
                        {!selectedProduct ? (
                            <div className="text-sm text-neutral-500">Select a product from the left panel to configure pricing.</div>
                        ) : (
                            <>
                                <div>
                                    <div className="text-xs font-semibold uppercase tracking-wider text-neutral-500">
                                        {selectedProduct.product_type} • {selectedProduct.sku}
                                    </div>
                                    <h3 className="font-bold text-lg">{selectedProduct.name}</h3>
                                </div>

                                {/* Variable Product Variants */}
                                {selectedProduct.variants.length > 0 && (
                                    <div className="space-y-2">
                                        <div className="text-xs font-semibold uppercase tracking-wider text-neutral-500">Select Variant</div>
                                        {selectedProduct.variants.length === 0 ? (
                                            <div className="p-3 rounded-xl bg-amber-50 text-amber-800 text-xs">No variants configured.</div>
                                        ) : (
                                            <div className="space-y-1.5">
                                                {selectedProduct.variants.map((v) => (
                                                    <button
                                                        key={v.id}
                                                        type="button"
                                                        onClick={() => setSelectedVariant(v)}
                                                        className={`w-full p-2.5 rounded-xl border text-left flex items-center justify-between text-sm ${
                                                            selectedVariant?.id === v.id
                                                                ? 'border-[#24432B] bg-[#E4F0D5] dark:bg-[#1B2B1E]'
                                                                : 'border-black/10 dark:border-white/10'
                                                        }`}
                                                    >
                                                        <div>
                                                            <div className="font-medium">{v.name}</div>
                                                            <div className="text-[11px] text-neutral-500">{v.sku}</div>
                                                        </div>
                                                        <div className="font-bold">
                                                            {v.price_pence !== null ? formatPenceToGbp(v.price_pence) : 'Price Not Configured'}
                                                        </div>
                                                    </button>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                )}

                                {/* Real Catalogue Assigned Modifiers */}
                                {mode === 'catalogue' && selectedProduct.modifier_groups.length > 0 && (
                                    <div className="space-y-3">
                                        <div className="text-xs font-semibold uppercase tracking-wider text-neutral-500">Assigned Modifier Groups</div>
                                        {selectedProduct.modifier_groups.map((g) => (
                                            <div key={g.id} className="p-3 rounded-xl bg-[#FAF8F3] dark:bg-[#0D120E] space-y-2">
                                                <div className="text-xs font-semibold">
                                                    {g.name} {g.is_required ? '(Required)' : '(Optional)'}
                                                </div>
                                                {g.options.map((opt) => {
                                                    const optQty = selectedModifiers[opt.id] ?? 0;
                                                    return (
                                                        <div key={opt.id} className="flex items-center justify-between text-xs">
                                                            <span>{opt.name} ({formatPenceToGbp(opt.price_pence)})</span>
                                                            <div className="flex items-center gap-1.5">
                                                                <Button type="button" size="sm" variant="outline" className="h-6 w-6 p-0" onClick={() => setSelectedModifiers((prev) => ({ ...prev, [opt.id]: Math.max(0, optQty - 1) }))}>
                                                                    <Minus className="w-3 h-3" />
                                                                </Button>
                                                                <span className="w-4 text-center font-semibold">{optQty}</span>
                                                                <Button type="button" size="sm" variant="outline" className="h-6 w-6 p-0" onClick={() => setSelectedModifiers((prev) => ({ ...prev, [opt.id]: optQty + 1 }))}>
                                                                    <Plus className="w-3 h-3" />
                                                                </Button>
                                                            </div>
                                                        </div>
                                                    );
                                                })}
                                            </div>
                                        ))}
                                    </div>
                                )}

                                {/* Synthetic Fixture Controls (ONLY in Test Fixtures Mode) */}
                                {mode === 'fixtures' && (
                                    <div className="space-y-2.5">
                                        <div className="text-xs font-semibold uppercase tracking-wider text-amber-600">
                                            Development Test Fixture Controls
                                        </div>
                                        <div className="flex items-center justify-between p-2.5 rounded-xl bg-[#FAF8F3] dark:bg-[#0D120E] text-sm">
                                            <span>Extra Cheese (+£1.00)</span>
                                            <div className="flex items-center gap-2">
                                                <Button type="button" size="sm" variant="outline" onClick={() => setSynCheeseQty((q) => Math.max(0, q - 1))}><Minus className="w-3 h-3" /></Button>
                                                <span className="w-5 text-center font-semibold">{synCheeseQty}</span>
                                                <Button type="button" size="sm" variant="outline" onClick={() => setSynCheeseQty((q) => q + 1)}><Plus className="w-3 h-3" /></Button>
                                            </div>
                                        </div>
                                        <div className="flex items-center justify-between p-2.5 rounded-xl bg-[#FAF8F3] dark:bg-[#0D120E] text-sm">
                                            <span>Extra Sauce (+£0.69)</span>
                                            <div className="flex items-center gap-2">
                                                <Button type="button" size="sm" variant="outline" onClick={() => setSynSauceQty((q) => Math.max(0, q - 1))}><Minus className="w-3 h-3" /></Button>
                                                <span className="w-5 text-center font-semibold">{synSauceQty}</span>
                                                <Button type="button" size="sm" variant="outline" onClick={() => setSynSauceQty((q) => q + 1)}><Plus className="w-3 h-3" /></Button>
                                            </div>
                                        </div>
                                        <label className="flex items-center justify-between p-2.5 rounded-xl bg-[#FAF8F3] dark:bg-[#0D120E] text-sm cursor-pointer">
                                            <span>Meal Upgrade (+£2.99)</span>
                                            <input type="checkbox" checked={synMealUpgrade} onChange={(e) => setSynMealUpgrade(e.target.checked)} />
                                        </label>
                                        <label className="flex items-center justify-between p-2.5 rounded-xl bg-[#FAF8F3] dark:bg-[#0D120E] text-sm cursor-pointer">
                                            <span>Shared Extra Dip (+£0.99 once)</span>
                                            <input type="checkbox" checked={synSharedExtra} onChange={(e) => setSynSharedExtra(e.target.checked)} />
                                        </label>
                                    </div>
                                )}

                                <div className="flex items-center justify-between pt-3 border-t border-black/10 dark:border-white/10">
                                    <span className="text-sm font-semibold">Quantity</span>
                                    <div className="flex items-center gap-2">
                                        <Button type="button" size="sm" variant="outline" onClick={() => setQuantity((q) => Math.max(1, q - 1))}><Minus className="w-3.5 h-3.5" /></Button>
                                        <span className="w-8 text-center font-bold">{quantity}</span>
                                        <Button type="button" size="sm" variant="outline" onClick={() => setQuantity((q) => q + 1)}><Plus className="w-3.5 h-3.5" /></Button>
                                    </div>
                                </div>

                                <Button
                                    type="button"
                                    disabled={!currentDraftLine}
                                    onClick={() => {
                                        if (currentDraftLine) {
                                            setBasketLines((prev) => [...prev, currentDraftLine]);
                                        }
                                    }}
                                    className="w-full bg-[#24432B] text-white"
                                >
                                    <ShoppingBag className="w-4 h-4 mr-2" />
                                    {activeBasePricePence === null ? 'Price Not Configured' : 'Add Calculation Line'}
                                </Button>
                            </>
                        )}
                    </div>

                    {/* RIGHT PANEL (30% -> 4 cols): Basket & Parity Summary */}
                    <div className="lg:col-span-4 rounded-2xl border border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] p-5 flex flex-col justify-between space-y-4 max-h-[640px]">
                        <div className="space-y-3 overflow-y-auto">
                            <div className="flex items-center justify-between">
                                <span className="text-xs font-semibold uppercase tracking-wider text-neutral-500">
                                    Calculation Basket ({basketLines.length})
                                </span>
                                {basketLines.length > 0 && (
                                    <button type="button" onClick={() => setBasketLines([])} className="text-xs text-red-600 hover:underline">
                                        Clear Simulation
                                    </button>
                                )}
                            </div>

                            {basketLines.length > 0 && (
                                <div className="space-y-2">
                                    {basketLines.map((bl, idx) => (
                                        <div key={bl.line_id ?? idx} className="p-2.5 rounded-xl bg-white dark:bg-[#0D120E] border border-black/10 dark:border-white/10 flex items-center justify-between text-xs">
                                            <div>
                                                <div className="font-semibold">{bl.product_name}</div>
                                                <div className="text-neutral-500">Qty {bl.quantity} • Base {formatPenceToGbp(bl.base_price_pence ?? 0)}</div>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => setBasketLines((prev) => prev.filter((_, i) => i !== idx))}
                                                className="text-red-500 p-1"
                                                aria-label="Remove line"
                                            >
                                                <Trash2 className="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            )}

                            <div className="p-4 rounded-2xl bg-[#24432B] text-white space-y-1">
                                <div className="text-xs text-white/80">Inclusive Subtotal</div>
                                <div className="text-3xl font-bold">
                                    {displayResult ? displayResult.basket_subtotal_formatted : '—'}
                                </div>
                                <div className="text-xs font-mono text-white/80">
                                    {displayResult ? `${displayResult.basket_subtotal_pence} pence` : 'Price Not Configured'}
                                </div>
                            </div>

                            <div className="flex items-center justify-between text-xs px-1">
                                <span className="text-neutral-500">Laravel / TypeScript Parity</span>
                                <span className={`font-semibold inline-flex items-center gap-1 ${parityStatus === 'Matched' ? 'text-emerald-600' : 'text-amber-600'}`}>
                                    <CheckCircle2 className="w-3.5 h-3.5" /> {parityStatus}
                                </span>
                            </div>
                        </div>

                        <Button
                            type="button"
                            disabled={!displayResult}
                            onClick={() => setBreakdownOpen(true)}
                            className="w-full bg-[#24432B] text-white"
                        >
                            <Eye className="w-4 h-4 mr-2" /> View Price Breakdown
                        </Button>
                    </div>
                </div>
            </div>

            <PriceBreakdownWorkspace
                open={breakdownOpen}
                onClose={() => setBreakdownOpen(false)}
                mode={mode}
                branchName={branchName}
                channel={channel}
                contractVersion={contractVersion}
                tsResult={tsResult}
                laravelResult={laravelResult}
                parityStatus={parityStatus}
            />
        </>
    );
}
