import React, { useEffect, useMemo, useRef, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { resolveProductPricePresentation } from '@/lib/pricing/pricePresentation';
import { Button } from '@/components/ui/button';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Input } from '@/components/ui/input';
import {
    AlertCircle,
    ArrowLeft,
    Gift,
    Info,
    Lock,
    Minus,
    PauseCircle,
    Pencil,
    Percent,
    Plus,
    PlusCircle,
    ScanBarcode,
    Search,
    ShoppingBag,
    ShoppingBasket,
    Star,
    Ticket,
    Trash2,
    UtensilsCrossed,
    Wifi,
    Home,
    ShieldCheck,
    FileText,
    Database,
    History,
    X,
} from 'lucide-react';

interface PosCategory {
    id: string;
    name: string;
    slug: string;
    parent_id: string | null;
}

interface PosVariant {
    id: string;
    product_id: string;
    name: string;
    sku: string | null;
    barcode: string | null;
    price_pence: number | null;
    status: string;
}

interface PosProduct {
    id: string;
    category_id: string | null;
    category_ids?: string[];
    name: string;
    sku: string | null;
    barcode: string | null;
    product_type: string;
    base_price_pence: number | null;
    image_path: string | null;
    status: string;
    variants?: PosVariant[];
    allergen_status?: string;
}

interface CartLine {
    line_id: string;
    product: PosProduct;
    variant_id: number | null;
    variant_name: string | null;
    unit_price_pence: number;
    quantity: number;
    notes: string;
}

interface OrderContextState {
    order_type: 'dine_in' | 'takeaway' | 'collection' | 'telephone' | 'delivery';
    order_channel: 'pos' | 'telephone';
    fulfilment_method: 'dine_in' | 'takeaway' | 'collection' | 'delivery';
    guest_count?: number;
    table_reference?: string;
    guest_reference?: string;
    delivery_postcode?: string;
    delivery_address?: string;
}

interface Props {
    context: {
        business_name: string;
        branch_name: string;
        timezone: string;
        cashier_name: string;
        connectivity_status: string;
    };
    categories: PosCategory[];
    products: PosProduct[];
    favouriteProductIds?: Array<string | number>;
    draftCart?: {
        draft_uid: string;
        version: number;
        lines: Array<{
            line_id: string;
            product_id: number;
            variant_id?: number | null;
            variant_name?: string | null;
            unit_price_pence: number;
            quantity: number;
            notes?: string;
        }>;
        order_context?: OrderContextState | null;
    } | null;
    manualDiscountPolicy?: {
        id: number;
        name: string;
        version: number;
        cashier_max_percent_bps: number;
        cashier_max_fixed_pence: number;
        supervisor_max_percent_bps: number;
        supervisor_max_fixed_pence: number;
        stackable_with_promotions: boolean;
        offline_max_percent_bps: number;
        offline_max_fixed_pence: number;
    } | null;
    discountReasons?: Array<{
        id: number;
        name: string;
        notes_required: boolean;
    }>;
    heldCarts?: Array<{
        draft_uid: string;
        hold_uid: string;
        hold_reference: string;
        hold_reason: string | null;
        hold_notes: string | null;
        held_at: string | null;
        subtotal_pence: number;
        line_count: number;
    }>;
}

function formatPence(pence: number): string {
    return `£${(pence / 100).toFixed(2)}`;
}

export default function PosWorkspace({
    context,
    categories = [],
    products = [],
    favouriteProductIds = [],
    draftCart = null,
    manualDiscountPolicy = null,
    discountReasons = [],
    heldCarts = [],
}: Props) {
    const [selectedCategoryId, setSelectedCategoryId] = useState<string | null>(null);
    const [searchQuery, setSearchQuery] = useState('');
    const [barcodeOpen, setBarcodeOpen] = useState(false);
    const [barcodeInput, setBarcodeInput] = useState('');
    const [barcodeFeedback, setBarcodeFeedback] = useState<{ type: 'error' | 'success'; message: string } | null>(null);
    const [favIds, setFavIds] = useState<string[]>(() => favouriteProductIds.map((id) => String(id)));

    const [cartLines, setCartLines] = useState<CartLine[]>(() => {
        if (!draftCart?.lines) return [];
        return draftCart.lines
            .map((l) => {
                const product = products.find((p) => p.id === l.product_id);
                if (!product) return null;
                return {
                    line_id: l.line_id,
                    product,
                    variant_id: l.variant_id ?? null,
                    variant_name: l.variant_name ?? null,
                    unit_price_pence: l.unit_price_pence,
                    quantity: l.quantity,
                    notes: l.notes ?? '',
                };
            })
            .filter((x): x is CartLine => x !== null);
    });

    const [draftVersion, setDraftVersion] = useState<number>(draftCart?.version ?? 1);
    const draftVersionRef = useRef<number>(draftCart?.version ?? 1);
    const [saveStatus, setSaveStatus] = useState<'Saved' | 'Saving...' | 'Error'>('Saved');
    const [orderContext, setOrderContext] = useState<OrderContextState>(
        draftCart?.order_context ?? { order_type: 'takeaway', order_channel: 'pos', fulfilment_method: 'takeaway', guest_reference: 'Guest order' },
    );
    const [contextModalOpen, setContextModalOpen] = useState(false);
    const draftUidRef = useRef<string | null>(draftCart?.draft_uid ?? null);
    const [editingLine, setEditingLine] = useState<CartLine | null>(null);
    const [variantProduct, setVariantProduct] = useState<PosProduct | null>(null);
    const [variantQuantities, setVariantQuantities] = useState<Record<string, number>>({});
    const [activePromoTab, setActivePromoTab] = useState<'promotions' | 'coupon' | 'discount' | null>(null);
    const [couponInput, setCouponInput] = useState('');
    const [appliedCoupon, setAppliedCoupon] = useState<string | null>(null);
    const [manualDiscountType, setManualDiscountType] = useState<'percent' | 'fixed'>('percent');
    const [manualDiscountInput, setManualDiscountInput] = useState('');
    const [discountReasonId, setDiscountReasonId] = useState<string>('');
    const [discountNotes, setDiscountNotes] = useState('');
    const [discountModalOpen, setDiscountModalOpen] = useState(false);
    const [discountSubmitting, setDiscountSubmitting] = useState(false);
    const [discountError, setDiscountError] = useState<string | null>(null);
    const [appliedManualDiscount, setAppliedManualDiscount] = useState<{
        request_id?: number;
        type: 'percent' | 'fixed';
        value: number;
        effective_pence: number;
        reason_name: string;
        status_label: string;
    } | null>(null);
    const [pendingApprovalRequest, setPendingApprovalRequest] = useState<{
        id: number;
        reference: string;
        type: 'percent' | 'fixed';
        value: number;
        effective_pence: number;
        reason_name: string;
        notes: string;
    } | null>(null);
    const [approvalRejectReason, setApprovalRejectReason] = useState('');
    const [approvalProcessing, setApprovalProcessing] = useState(false);
    const [pricingPreview, setPricingPreview] = useState<any | null>(null);
    const [previewLoading, setPreviewLoading] = useState(false);
    const [pricingDetailsOpen, setPricingDetailsOpen] = useState(false);
    const [pricingDetailsTab, setPricingDetailsTab] = useState<'overview' | 'items' | 'promotions' | 'vat' | 'exclusions' | 'snapshot'>('overview');
    const previewSeqRef = useRef(0);
    const [heldCartsList, setHeldCartsList] = useState(heldCarts);
    const [holdModalOpen, setHoldModalOpen] = useState(false);
    const [holdReason, setHoldReason] = useState('Customer needs more time');
    const [holdNotes, setHoldNotes] = useState('');
    const [holdGuestRef, setHoldGuestRef] = useState('');
    const [holdSubmitting, setHoldSubmitting] = useState(false);
    const [holdError, setHoldError] = useState<string | null>(null);
    const [holdSuccessRef, setHoldSuccessRef] = useState<string | null>(null);
    const [heldCartsModalOpen, setHeldCartsModalOpen] = useState(false);
    const [heldSearch, setHeldSearch] = useState('');
    const [heldActionError, setHeldActionError] = useState<string | null>(null);
    const [resumingDraftUid, setResumingDraftUid] = useState<string | null>(null);
    const [transferringCart, setTransferringCart] = useState<any | null>(null);
    const [transferDestTerminal, setTransferDestTerminal] = useState('COUNTER-02');
    const [transferReason, setTransferReason] = useState('');
    const [recoveryOpen, setRecoveryOpen] = useState(false);
    const [recoveryItems, setRecoveryItems] = useState<any[]>([]);
    const [recoveryAudits, setRecoveryAudits] = useState<any[]>([]);
    const [recoveryTab, setRecoveryTab] = useState<'queue' | 'audits'>('queue');
    const [recoveryLoading, setRecoveryLoading] = useState(false);
    const [recoveryError, setRecoveryError] = useState<string | null>(null);
    const [repricingData, setRepricingData] = useState<any | null>(null);
    const [repriceConfirming, setRepriceConfirming] = useState(false);
    const [repriceError, setRepriceError] = useState<string | null>(null);
    const [inspectingHeldCart, setInspectingHeldCart] = useState<any | null>(null);
    const [orderNumOpen, setOrderNumOpen] = useState(false);
    const [allocatedOrder, setAllocatedOrder] = useState<any | null>(null);
    const [orderNumLoading, setOrderNumLoading] = useState(false);
    const [acceptGateOpen, setAcceptGateOpen] = useState(false);
    const [acceptedOrderResult, setAcceptedOrderResult] = useState<any | null>(null);
    const [acceptLoading, setAcceptLoading] = useState(false);
    const [modModalOpen, setModModalOpen] = useState(false);
    const [modTier, setModTier] = useState<'amendment' | 'reversal'>('amendment');
    const [modDeltaPence, setModDeltaPence] = useState('250');
    const [modReasonCode, setModReasonCode] = useState('CUSTOMER_CHANGE');
    const [modReasonNote, setModReasonNote] = useState('');
    const [modResult, setModResult] = useState<any | null>(null);
    const [shortcutsOpen, setShortcutsOpen] = useState(false);
    const [tendersOpen, setTendersOpen] = useState(false);
    const [tenderCode, setTenderCode] = useState<'CASH' | 'CARD' | 'ONLINE' | 'VOUCHER' | 'STORE_CREDIT'>('CASH');
    const [tenderAmountPence, setTenderAmountPence] = useState('1000');
    const [tenderAttemptResult, setTenderAttemptResult] = useState<any | null>(null);
    const [cashShiftOpen, setCashShiftOpen] = useState(false);
    const [currentShift, setCurrentShift] = useState<any | null>(null);
    const [shiftFloatPence, setShiftFloatPence] = useState('10000');
    const [shiftCountedPence, setShiftCountedPence] = useState('10000');
    const [shiftError, setShiftError] = useState<string | null>(null);
    const [cashCheckoutOpen, setCashCheckoutOpen] = useState(false);
    const [cashCheckoutPayablePence, setCashCheckoutPayablePence] = useState('1000');
    const [cashCheckoutTenderedPence, setCashCheckoutTenderedPence] = useState('1000');
    const [cashCheckoutResult, setCashCheckoutResult] = useState<any | null>(null);
    const [cashCheckoutError, setCashCheckoutError] = useState<string | null>(null);
    const [cardDiscoveryOpen, setCardDiscoveryOpen] = useState(false);
    const [cardDiscoveryProfile, setCardDiscoveryProfile] = useState<any | null>(null);
    const [cardDiscoveryGate, setCardDiscoveryGate] = useState<any | null>(null);
    const [cardDiscoveryAudits, setCardDiscoveryAudits] = useState<any[]>([]);
    const [cardDiscoveryError, setCardDiscoveryError] = useState<string | null>(null);
    const [cardDiscoverySaving, setCardDiscoverySaving] = useState(false);
    const [offlineCashOpen, setOfflineCashOpen] = useState(false);
    const [offlineCashAllowance, setOfflineCashAllowance] = useState<any | null>(null);
    const [offlineCashJournals, setOfflineCashJournals] = useState<any[]>([]);
    const [offlineCashPayablePence, setOfflineCashPayablePence] = useState('2196');
    const [offlineCashTenderedPence, setOfflineCashTenderedPence] = useState('2500');
    const [offlineCashError, setOfflineCashError] = useState<string | null>(null);
    const [simpleCheckoutOpen, setSimpleCheckoutOpen] = useState(false);
    const [simplePaymentMethod, setSimplePaymentMethod] = useState<'CASH' | 'CARD' | 'SPLIT'>('CASH');
    const [simpleCashReceivedGbp, setSimpleCashReceivedGbp] = useState('0.00');
    const [simpleCheckoutBusy, setSimpleCheckoutBusy] = useState(false);
    const [simpleCheckoutError, setSimpleCheckoutError] = useState<string | null>(null);
    const [simpleCheckoutSuccess, setSimpleCheckoutSuccess] = useState<any | null>(null);
    const [simpleBillBreakdownOpen, setSimpleBillBreakdownOpen] = useState(false);
    const [orderHistoryOpen, setOrderHistoryOpen] = useState(false);
    const [orderHistorySearch, setOrderHistorySearch] = useState('');
    const [orderHistoryList, setOrderHistoryList] = useState<any[]>([]);
    const [orderHistoryLoading, setOrderHistoryLoading] = useState(false);
    const [toolsMenuOpen, setToolsMenuOpen] = useState(false);
    const [editNotes, setEditNotes] = useState('');
    const [editQty, setEditQty] = useState(1);
    const [mobileCartOpen, setMobileCartOpen] = useState(false);
    const [allergenModalProduct, setAllergenModalProduct] = useState<PosProduct | null>(null);
    const [locked, setLocked] = useState(false);

    const searchInputRef = useRef<HTMLInputElement>(null);
    const barcodeInputRef = useRef<HTMLInputElement>(null);
    const favSet = useMemo(() => new Set(favIds), [favIds]);

    const categoryCounts = useMemo(() => {
        const map = new Map<number, number>();
        for (const p of products) {
            const ids = p.category_ids && p.category_ids.length > 0 ? p.category_ids : p.category_id !== null ? [p.category_id] : [];
            for (const cid of ids) {
                map.set(cid, (map.get(cid) ?? 0) + 1);
            }
        }
        return map;
    }, [products]);

    const filteredProducts = useMemo(() => {
        const q = searchQuery.trim().toLowerCase().replace(/\s+/g, ' ');
        return products.filter((p) => {
            if (selectedCategoryId === 'favourites' && !favSet.has(p.id)) return false;
            if (typeof selectedCategoryId === 'number') {
                const ids = p.category_ids && p.category_ids.length > 0 ? p.category_ids : p.category_id !== null ? [p.category_id] : [];
                if (!ids.includes(selectedCategoryId)) return false;
            }
            if (!q) return true;
            if (p.name.toLowerCase().includes(q)) return true;
            if (p.sku && p.sku.toLowerCase().includes(q)) return true;
            if (p.barcode && p.barcode.toLowerCase() === q) return true;
            return (p.variants ?? []).some(
                (v) => v.name.toLowerCase().includes(q) || (v.sku && v.sku.toLowerCase().includes(q)) || (v.barcode && v.barcode.toLowerCase() === q),
            );
        });
    }, [products, selectedCategoryId, searchQuery, favSet]);

    const persistCart = async (nextLines: CartLine[], retry = true) => {
        setSaveStatus('Saving...');
        try {
            const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? '';
            const res = await fetch('/restaurant/pos/cart/save', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: JSON.stringify({
                    expected_version: draftVersionRef.current,
                    lines: nextLines.map((l) => ({
                        line_id: l.line_id,
                        product_id: l.product.id,
                        variant_id: l.variant_id,
                        quantity: l.quantity,
                        notes: l.notes,
                    })),
                }),
            });
            if (res.ok) {
                const data = await res.json();
                if (typeof data.version === 'number') {
                    draftVersionRef.current = data.version;
                    setDraftVersion(data.version);
                }
                if (data.draft_uid) {
                    draftUidRef.current = data.draft_uid;
                }
                setSaveStatus('Saved');
            } else if (res.status === 409 && retry) {
                const data = await res.json();
                if (typeof data.current_version === 'number') {
                    draftVersionRef.current = data.current_version;
                    setDraftVersion(data.current_version);
                    await persistCart(nextLines, false);
                    return;
                }
                setSaveStatus('Error');
            } else {
                setSaveStatus('Error');
            }
        } catch {
            setSaveStatus('Error');
        }
    };

    const addProductToCart = (product: PosProduct, variant?: PosVariant, qty = 1) => {
        if (locked || product.status === 'sold_out') return;
        if (!variant && (product.variants?.length ?? 0) > 0) {
            setVariantProduct(product);
            setVariantQuantities({});
            return;
        }
        const unitPrice = variant ? variant.price_pence : product.base_price_pence;
        if (unitPrice === null || unitPrice === undefined || unitPrice <= 0) return;

        const vId = variant?.id ?? null;
        const existingIdx = cartLines.findIndex((l) => l.product.id === product.id && l.variant_id === vId && l.notes === '');
        let next: CartLine[];
        if (existingIdx >= 0) {
            next = [...cartLines];
            next[existingIdx] = { ...next[existingIdx], quantity: next[existingIdx].quantity + qty };
        } else {
            next = [
                ...cartLines,
                {
                    line_id: `l_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 8)}`,
                    product,
                    variant_id: vId,
                    variant_name: variant?.name ?? null,
                    unit_price_pence: unitPrice,
                    quantity: qty,
                    notes: '',
                },
            ];
        }
        setCartLines(next);
        void persistCart(next);
    };

    const updateLineQty = (lineId: string, delta: number) => {
        setCartLines((prev) => {
            const next = prev
                .map((l) => (l.line_id === lineId ? { ...l, quantity: l.quantity + delta } : l))
                .filter((l) => l.quantity > 0);
            void persistCart(next);
            return next;
        });
    };

    const removeLine = (lineId: string) => {
        setCartLines((prev) => {
            const next = prev.filter((l) => l.line_id !== lineId);
            void persistCart(next);
            return next;
        });
    };

    const toggleFavourite = async (e: React.MouseEvent, productId: string) => {
        e.stopPropagation();
        try {
            const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? '';
            const res = await fetch('/restaurant/pos/favourites/toggle', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: JSON.stringify({ product_id: productId }),
            });
            if (res.ok) {
                const data = await res.json();
                if (Array.isArray(data.favourite_product_ids)) setFavIds(data.favourite_product_ids.map((id: any) => String(id)));
            }
        } catch {
            // ignore
        }
    };

    const handleBarcodeSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        const code = barcodeInput.trim();
        if (!code) return;
        try {
            const res = await fetch(`/restaurant/pos/barcode?code=${encodeURIComponent(code)}`, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!res.ok) {
                setBarcodeFeedback({ type: 'error', message: data.message ?? 'Barcode lookup failed.' });
                return;
            }
            const matched = products.find((p) => p.id === data.product_id);
            if (matched) {
                addProductToCart(matched);
                setBarcodeFeedback({ type: 'success', message: `Added ${matched.name}` });
                setBarcodeInput('');
            }
        } catch {
            setBarcodeFeedback({ type: 'error', message: 'Barcode lookup unavailable.' });
        }
    };

    useEffect(() => {
        try {
            if (cartLines.length > 0) {
                localStorage.setItem('pos_draft_checkpoint_v1', JSON.stringify({
                    draft_uid: draftUidRef.current,
                    version: draftVersionRef.current,
                    lines: cartLines.map((l) => ({
                        line_id: l.line_id,
                        product_id: l.product.id,
                        variant_id: l.variant_id,
                        variant_name: l.variant_name,
                        unit_price_pence: l.unit_price_pence,
                        quantity: l.quantity,
                        modifiers: l.modifiers,
                        notes: l.notes,
                    })),
                    order_context: orderContext,
                    saved_at: new Date().toISOString(),
                }));
            } else {
                localStorage.removeItem('pos_draft_checkpoint_v1');
            }
        } catch {
            // ignore storage errors
        }
    }, [cartLines, orderContext]);

    useEffect(() => {
        const onBeforeUnload = (e: BeforeUnloadEvent) => {
            if (cartLines.length > 0) {
                e.preventDefault();
                e.returnValue = '';
            }
        };
        window.addEventListener('beforeunload', onBeforeUnload);
        return () => window.removeEventListener('beforeunload', onBeforeUnload);
    }, [cartLines.length]);

    useEffect(() => {
        const onKeyDown = (e: KeyboardEvent) => {
            const tag = (e.target as HTMLElement | null)?.tagName?.toLowerCase();
            const isTyping = tag === 'input' || tag === 'textarea' || tag === 'select';
            if (e.key === '?' && !isTyping) {
                e.preventDefault();
                setShortcutsOpen((v) => !v);
            } else if (e.key === 'F6' && !isTyping) {
                e.preventDefault();
                setHeldActionError(null);
                setHeldCartsModalOpen((v) => !v);
            } else if (e.key === 'Enter' && !isTyping && document.activeElement?.tagName !== 'BUTTON') {
                const openBtn = document.getElementById('open-simple-checkout-btn') as HTMLButtonElement | null;
                if (openBtn && !openBtn.disabled) {
                    e.preventDefault();
                    openBtn.click();
                }
            } else if (e.key === 'Escape') {
                setShortcutsOpen(false);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    useEffect(() => {
        if (cartLines.length === 0) {
            setPricingPreview(null);
            setPreviewLoading(false);
            return;
        }
        const seq = ++previewSeqRef.current;
        setPreviewLoading(true);
        const timer = setTimeout(async () => {
            try {
                const res = await fetch('/restaurant/pos/pricing-preview', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: JSON.stringify({
                        draft_uid: draftCart?.draft_uid ?? null,
                        draft_version: seq,
                        lines: cartLines.map((l) => ({
                            line_id: l.line_id,
                            product_id: l.product.id,
                            variant_id: l.variant_id,
                            quantity: l.quantity,
                            modifiers: l.modifiers,
                        })),
                        order_context: orderContext,
                        coupon_code: appliedCoupon,
                        manual_discount_pence: appliedManualDiscount?.effective_pence ?? 0,
                    }),
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.draft_version < previewSeqRef.current) return;
                setPricingPreview(data);
            } finally {
                if (seq === previewSeqRef.current) setPreviewLoading(false);
            }
        }, 150);
        return () => clearTimeout(timer);
    }, [cartLines, orderContext, appliedCoupon, appliedManualDiscount, draftCart?.draft_uid]);

    const totalQty = useMemo(() => cartLines.reduce((sum, l) => sum + l.quantity, 0), [cartLines]);
    const subtotalPence = useMemo(() => cartLines.reduce((sum, l) => sum + l.unit_price_pence * l.quantity, 0), [cartLines]);
    const inCartProductIds = useMemo(() => new Set(cartLines.map((l) => l.product.id)), [cartLines]);

    useEffect(() => {
        const onKeyDown = (e: KeyboardEvent) => {
            const tag = (e.target as HTMLElement | null)?.tagName?.toLowerCase();
            if (e.key === 'Escape') {
                setSearchQuery('');
                setBarcodeOpen(false);
                setMobileCartOpen(false);
                setAllergenModalProduct(null);
                return;
            }
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
            if (e.key === 'F2') {
                e.preventDefault();
                searchInputRef.current?.focus();
            } else if (e.key === 'F3') {
                e.preventDefault();
                setBarcodeOpen(true);
                setTimeout(() => barcodeInputRef.current?.focus(), 50);
            } else if (e.key === 'F4') {
                e.preventDefault();
                setSelectedCategoryId('favourites');
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    return (
        <div className="flex h-[100dvh] flex-col overflow-hidden bg-[#FAF8F3] text-neutral-900 dark:bg-[#0D120E] dark:text-neutral-100">
            <Head title="Restaurant POS" />

            {/* R078 Skip Links */}
            <div className="sr-only focus-within:not-sr-only focus-within:fixed focus-within:top-2 focus-within:left-2 focus-within:z-[100] focus-within:flex focus-within:gap-2">
                <a href="#pos-catalogue" className="px-3 py-2 rounded-lg bg-[#24432B] text-white text-xs font-semibold shadow-lg">Skip to Catalogue</a>
                <a href="#pos-cart" className="px-3 py-2 rounded-lg bg-[#24432B] text-white text-xs font-semibold shadow-lg">Skip to Cart</a>
                <a href="#pos-action-footer" className="px-3 py-2 rounded-lg bg-[#24432B] text-white text-xs font-semibold shadow-lg">Skip to Action Footer</a>
            </div>

            {/* Dedicated Compact Operational Header */}
            <header className="flex h-14 shrink-0 items-center justify-between border-b bg-[#1E3823] px-4 text-white">
                <div className="flex items-center gap-3 min-w-0">
                    <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-[#CADFA4]/20 text-[#CADFA4]">
                        <UtensilsCrossed className="h-4 w-4" />
                    </div>
                    <div className="min-w-0">
                        <div className="truncate text-sm font-bold leading-tight">{context.business_name}</div>
                        <div className="truncate text-[11px] text-white/75">{context.branch_name} · {context.timezone}</div>
                    </div>
                </div>
                <div className="flex items-center gap-2">
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-2.5 py-1 text-xs font-semibold text-emerald-200">
                        <Wifi className="h-3.5 w-3.5" /> {context.connectivity_status}
                    </span>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="text-white hover:text-white hover:bg-white/10"
                        onClick={() => setShortcutsOpen(true)}
                        aria-label="Keyboard shortcuts"
                        title="Keyboard shortcuts (?)"
                    >
                        ?
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="text-white hover:text-white hover:bg-white/10"
                        onClick={async () => {
                            setShiftError(null);
                            setCashShiftOpen(true);
                            const res = await fetch('/restaurant/pos/cash-shifts/current?register_id=REG-01');
                            if (res.ok) {
                                const data = await res.json();
                                setCurrentShift(data.shift ?? null);
                            }
                        }}
                    >
                        Cash Shift
                    </Button>
                    <div className="relative">
                        <button
                            type="button"
                            onClick={() => setToolsMenuOpen((v) => !v)}
                            className="inline-flex items-center gap-1 rounded-md px-2.5 py-1.5 text-xs font-medium text-white hover:bg-white/10"
                        >
                            Tools ▾
                        </button>
                        {toolsMenuOpen && (
                            <>
                                <div className="fixed inset-0 z-40" onClick={() => setToolsMenuOpen(false)} />
                                <div
                                    className="absolute right-0 mt-2 w-64 rounded-2xl border border-neutral-200/80 dark:border-white/10 bg-white/95 dark:bg-[#171F16]/95 backdrop-blur-md text-neutral-900 dark:text-neutral-100 shadow-2xl p-1.5 z-50"
                                    onClick={() => setToolsMenuOpen(false)}
                                >
                                    <div className="px-2.5 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-neutral-400">
                                        Orders & Receipts
                                    </div>
                                    <button
                                        type="button"
                                        className="w-full flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-left hover:bg-[#1E3823]/5 dark:hover:bg-white/10 transition-colors"
                                        onClick={async () => {
                                            setOrderHistoryOpen(true);
                                            setOrderHistoryLoading(true);
                                            try {
                                                const res = await fetch('/restaurant/pos/orders/history');
                                                if (res.ok) {
                                                    const data = await res.json();
                                                    setOrderHistoryList(data.orders ?? []);
                                                }
                                            } finally {
                                                setOrderHistoryLoading(false);
                                            }
                                        }}
                                    >
                                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                                            <History className="h-3.5 w-3.5" />
                                        </span>
                                        <div>
                                            <div className="text-xs font-semibold">Order History</div>
                                            <div className="text-[10px] text-muted-foreground">Search & reprint past orders</div>
                                        </div>
                                    </button>
                                    <button
                                        type="button"
                                        className="w-full flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-left hover:bg-[#1E3823]/5 dark:hover:bg-white/10 transition-colors"
                                        onClick={async () => {
                                            const res = await fetch('/restaurant/pos/orders/last-receipt');
                                            if (res.ok) {
                                                const data = await res.json();
                                                if (data.order) {
                                                    setSimpleCheckoutSuccess(data.order);
                                                    setSimpleCheckoutOpen(true);
                                                }
                                            }
                                        }}
                                    >
                                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-500/10 text-sky-700 dark:text-sky-300">
                                            <FileText className="h-3.5 w-3.5" />
                                        </span>
                                        <div>
                                            <div className="text-xs font-semibold">Last Receipt</div>
                                            <div className="text-[10px] text-muted-foreground">Open latest completed order</div>
                                        </div>
                                    </button>
                                    <div className="my-1.5 border-t border-neutral-200/70 dark:border-white/10" />
                                    <div className="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-neutral-400">
                                        Payment & Offline
                                    </div>
                                    <button
                                        type="button"
                                        className="w-full flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-left hover:bg-[#1E3823]/5 dark:hover:bg-white/10 transition-colors"
                                        onClick={async () => {
                                            setCardDiscoveryError(null);
                                            setCardDiscoveryOpen(true);
                                            const res = await fetch('/restaurant/pos/payments/card-discovery');
                                            if (res.ok) {
                                                const data = await res.json();
                                                setCardDiscoveryProfile(data.profile ?? null);
                                                setCardDiscoveryGate(data.gate ?? null);
                                                setCardDiscoveryAudits(data.audits ?? []);
                                            } else {
                                                setCardDiscoveryError('Failed to load card provider discovery profile.');
                                            }
                                        }}
                                    >
                                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-violet-500/10 text-violet-700 dark:text-violet-300">
                                            <ShieldCheck className="h-3.5 w-3.5" />
                                        </span>
                                        <div>
                                            <div className="text-xs font-semibold">Card Discovery</div>
                                            <div className="text-[10px] text-muted-foreground">Sandbox terminal & PCI gate</div>
                                        </div>
                                    </button>
                                    <button
                                        type="button"
                                        className="w-full flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-left hover:bg-[#1E3823]/5 dark:hover:bg-white/10 transition-colors"
                                        onClick={async () => {
                                            setOfflineCashError(null);
                                            setOfflineCashOpen(true);
                                            const res = await fetch('/restaurant/pos/payments/offline-cash/queue');
                                            if (res.ok) {
                                                const data = await res.json();
                                                setOfflineCashAllowance(data.allowance ?? null);
                                                setOfflineCashJournals(data.journals ?? []);
                                            } else {
                                                setOfflineCashError('Failed to load offline cash queue.');
                                            }
                                        }}
                                    >
                                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-500/10 text-amber-700 dark:text-amber-300">
                                            <Database className="h-3.5 w-3.5" />
                                        </span>
                                        <div>
                                            <div className="text-xs font-semibold">Offline Cash</div>
                                            <div className="text-[10px] text-muted-foreground">Bounded journal & reconcile</div>
                                        </div>
                                    </button>
                                </div>
                            </>
                        )}
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="text-white hover:text-white hover:bg-white/10"
                        onClick={() => setAcceptGateOpen(true)}
                    >
                        Accept Gate
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="text-white hover:text-white hover:bg-white/10"
                        onClick={() => setOrderNumOpen(true)}
                    >
                        Order #
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="text-white hover:text-white hover:bg-white/10"
                        onClick={async () => {
                            setRecoveryOpen(true);
                            setRecoveryLoading(true);
                            setRecoveryError(null);
                            try {
                                const res = await fetch('/restaurant/pos/recovery');
                                if (res.ok) {
                                    const data = await res.json();
                                    setRecoveryItems(data.items ?? []);
                                    setRecoveryAudits(data.audits ?? []);
                                }
                            } finally {
                                setRecoveryLoading(false);
                            }
                        }}
                    >
                        Recovery
                    </Button>
                    <Button type="button" variant="ghost" size="sm" className="text-white hover:text-white hover:bg-white/10" onClick={() => setLocked((v) => !v)} title="Lock Cashier">
                        <Lock className="h-4 w-4" />
                    </Button>
                    <Link
                        href="/dashboard"
                        aria-label="Home"
                        className="group relative inline-flex items-center justify-center rounded-lg bg-white/10 p-2 text-white hover:bg-white/20 transition-colors"
                    >
                        <Home className="h-4 w-4" />
                        <span className="pointer-events-none absolute top-full mt-2 left-1/2 -translate-x-1/2 translate-y-1 whitespace-nowrap rounded-md bg-neutral-900 px-2.5 py-1 text-[11px] font-medium text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-all duration-150 group-hover:opacity-100 group-hover:translate-y-0 z-50">
                            Return to Home
                        </span>
                    </Link>
                    <Link
                        href="/restaurant"
                        aria-label="Admin"
                        className="group relative inline-flex items-center justify-center rounded-lg bg-white/10 p-2 text-white hover:bg-white/20 transition-colors"
                    >
                        <ShieldCheck className="h-4 w-4" />
                        <span className="pointer-events-none absolute top-full mt-2 right-0 translate-y-1 whitespace-nowrap rounded-md bg-neutral-900 px-2.5 py-1 text-[11px] font-medium text-white opacity-0 shadow-lg ring-1 ring-white/10 transition-all duration-150 group-hover:opacity-100 group-hover:translate-y-0 z-50">
                            Restaurant Admin
                        </span>
                    </Link>
                </div>
            </header>

            {/* Search & Quick Actions Toolbar */}
            <div className="shrink-0 border-b bg-[#F9F6F1] px-4 py-2.5 dark:bg-[#171F16] space-y-2">
                <div className="flex items-center gap-2">
                    <div className="relative flex-1">
                        <Search className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                        <Input ref={searchInputRef} value={searchQuery} onChange={(e) => setSearchQuery(e.target.value)} placeholder="Search product, variant or SKU..." className="pl-9 pr-14 bg-background" />
                        {searchQuery ? (
                            <button type="button" onClick={() => setSearchQuery('')} className="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"><X className="h-4 w-4" /></button>
                        ) : (
                            <kbd className="absolute right-2.5 top-1/2 -translate-y-1/2 rounded bg-muted px-1.5 py-0.5 text-[10px] font-mono text-muted-foreground">F2</kbd>
                        )}
                    </div>
                    <Button type="button" variant={barcodeOpen ? 'default' : 'outline'} onClick={() => { setBarcodeOpen((v) => !v); setTimeout(() => barcodeInputRef.current?.focus(), 50); }}>
                        <ScanBarcode className="mr-1.5 h-4 w-4" /> Scan
                    </Button>
                    <Button type="button" variant={selectedCategoryId === 'favourites' ? 'default' : 'outline'} onClick={() => setSelectedCategoryId(selectedCategoryId === 'favourites' ? null : 'favourites')} title="Favourites (F4)">
                        <Star className={`h-4 w-4 ${selectedCategoryId === 'favourites' ? 'fill-current' : 'text-amber-500'}`} />
                    </Button>
                </div>
                {barcodeOpen && (
                    <form onSubmit={handleBarcodeSubmit} className="flex items-center gap-2">
                        <Input ref={barcodeInputRef} value={barcodeInput} onChange={(e) => setBarcodeInput(e.target.value)} placeholder="Scan or enter barcode (preserves leading zeros)..." className="max-w-md bg-background font-mono" />
                        <Button type="submit" size="sm" className="bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]">Lookup</Button>
                        {barcodeFeedback && <span className={`text-xs font-medium ${barcodeFeedback.type === 'error' ? 'text-rose-600' : 'text-emerald-700'}`}>{barcodeFeedback.message}</span>}
                    </form>
                )}
            </div>

            {/* Three-Panel Body */}
            <div className="flex flex-1 min-h-0 overflow-hidden">
                {/* Left Vertical Category Sidebar */}
                <aside className="hidden md:flex w-[200px] shrink-0 flex-col border-r bg-[#F9F6F1] dark:bg-[#171F16] overflow-y-auto p-2.5 space-y-1">
                    <button type="button" onClick={() => setSelectedCategoryId(null)} className={`w-full flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold transition ${selectedCategoryId === null ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]' : 'hover:bg-black/5 dark:hover:bg-white/10'}`}>
                        <span>All Products</span><span>{products.length}</span>
                    </button>
                    <button type="button" onClick={() => setSelectedCategoryId('favourites')} className={`w-full flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold transition ${selectedCategoryId === 'favourites' ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]' : 'hover:bg-black/5 dark:hover:bg-white/10'}`}>
                        <span>Favourites</span><span>{favIds.length}</span>
                    </button>
                    {categories.map((cat) => (
                        <button key={`cat-${cat.id}`} type="button" onClick={() => setSelectedCategoryId(cat.id)} className={`w-full flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold transition ${selectedCategoryId === cat.id ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]' : 'hover:bg-black/5 dark:hover:bg-white/10'}`}>
                            <span className="truncate text-left">{cat.name}</span>
                            <span className="shrink-0 ml-1">{categoryCounts.get(cat.id) ?? 0}</span>
                        </button>
                    ))}
                </aside>

                {/* Centre Product Catalogue */}
                <main id="pos-catalogue" aria-label="Product Catalogue" className="flex-1 min-w-0 overflow-y-auto p-4">
                    <div className="mb-3 flex items-center justify-between text-xs text-muted-foreground">
                        <span className="font-semibold text-foreground text-sm">
                            {selectedCategoryId === null ? 'All Products' : selectedCategoryId === 'favourites' ? 'Favourites' : categories.find((c) => c.id === selectedCategoryId)?.name}
                        </span>
                        <span>{filteredProducts.length} items</span>
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                        {filteredProducts.map((product) => {
                            const isSoldOut = product.status === 'sold_out';
                            const hasVariants = (product.variants?.length ?? 0) > 0;
                            const needsVariantOrPrice = !hasVariants && (product.base_price_pence === null || product.base_price_pence <= 0);
                            const inCart = inCartProductIds.has(product.id);
                            const isFav = favSet.has(product.id);
                            return (
                                <div
                                    key={`prod-${product.id}`}
                                    onClick={() => addProductToCart(product)}
                                    className={`flex flex-col justify-between rounded-2xl border bg-[#F9F6F1] p-3.5 transition dark:bg-[#171F16] ${
                                        inCart ? 'border-[#24432B] ring-1 ring-[#24432B]/20 dark:border-[#CADFA4]' : ''
                                    } ${isSoldOut || needsVariantOrPrice ? 'opacity-75 cursor-not-allowed' : 'cursor-pointer hover:border-[#24432B]'}`}
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <span className="font-semibold text-sm leading-snug line-clamp-2">{product.name}</span>
                                        <button type="button" onClick={(e) => toggleFavourite(e, product.id)} className="shrink-0 p-1 rounded-full hover:bg-black/5">
                                            <Star className={`h-4 w-4 ${isFav ? 'fill-amber-400 text-amber-500' : 'text-muted-foreground'}`} />
                                        </button>
                                    </div>
                                    <div className="mt-3 flex items-end justify-between gap-2">
                                        <div>
                                            <div className="text-base font-bold text-[#24432B] dark:text-[#CADFA4]">
                                                {resolveProductPricePresentation(product.base_price_pence, product.variants ?? []).display}
                                            </div>
                                            <span className={`mt-1 inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                isSoldOut ? 'bg-rose-100 text-rose-700' : hasVariants ? 'bg-blue-100 text-blue-800' : needsVariantOrPrice ? 'bg-amber-100 text-amber-800' : inCart ? 'bg-emerald-100 text-emerald-800' : 'bg-emerald-50 text-emerald-700'
                                            }`}>
                                                {isSoldOut ? 'Sold out' : hasVariants ? 'Choose option' : needsVariantOrPrice ? 'Review' : inCart ? 'In cart' : 'Available'}
                                            </span>
                                        </div>
                                        {needsVariantOrPrice ? <AlertCircle className="h-4 w-4 text-amber-600" /> : <PlusCircle className="h-5 w-5 text-[#24432B] dark:text-[#CADFA4]" />}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </main>

                {/* Right Current Cart Panel */}
                <aside className={`${mobileCartOpen ? 'fixed inset-0 z-40 flex' : 'hidden'} lg:static lg:flex lg:w-[360px] shrink-0 flex-col border-l bg-[#F9F6F1] dark:bg-[#171F16]`}>
                    <div className="flex items-center justify-between border-b px-4 py-3">
                        <span className="font-bold text-sm">Current Cart</span>
                        <div className="flex items-center gap-2">
                            <span className="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">{saveStatus}</span>
                            {cartLines.length > 0 && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="h-7 px-2 text-xs text-rose-600 border-rose-200 hover:bg-rose-50"
                                    onClick={() => {
                                        setCartLines([]);
                                        void persistCart([]);
                                    }}
                                >
                                    <Trash2 className="mr-1 h-3 w-3" /> Clear
                                </Button>
                            )}
                        </div>
                    </div>

                    {/* Order Context Summary Card */}
                    <div className="mx-3 mt-3 rounded-xl bg-emerald-50/80 border border-emerald-200/60 p-3 dark:bg-emerald-950/30 dark:border-emerald-800/40">
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2 text-xs font-semibold text-[#24432B] dark:text-[#CADFA4] capitalize">
                                <ShoppingBag className="h-3.5 w-3.5" />
                                {(orderContext.order_type || 'takeaway').replace('_', '-')}
                                {orderContext.order_type === 'telephone' && ` → ${orderContext.fulfilment_method}`}
                            </div>
                            <button type="button" onClick={() => setContextModalOpen(true)} className="p-1 rounded hover:bg-black/5" title="Edit Order Context">
                                <Pencil className="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <div className="mt-1 text-[11px] text-muted-foreground">
                            {orderContext.table_reference ? `${orderContext.table_reference} · ${orderContext.guest_count ?? 1} guests` : orderContext.guest_reference || 'Guest order'}
                        </div>
                    </div>

                    {/* Cart Lines */}
                    <div className="flex-1 overflow-y-auto p-3 space-y-2">
                        {cartLines.length === 0 ? (
                            <div className="flex h-full flex-col items-center justify-center text-center text-muted-foreground p-6">
                                <ShoppingBasket className="h-10 w-10 mb-2 opacity-40" />
                                <div className="font-medium text-sm">No products selected</div>
                            </div>
                        ) : (
                            cartLines.map((line) => (
                                <div key={line.line_id} className="rounded-xl border bg-background p-3 space-y-2">
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="min-w-0">
                                            <div className="text-sm font-semibold leading-tight">{line.product.name}</div>
                                            {line.variant_name && (
                                                <div className="text-xs text-muted-foreground mt-0.5">{line.variant_name}</div>
                                            )}
                                        </div>
                                        <div className="text-sm font-bold shrink-0">{formatPence(line.unit_price_pence * line.quantity)}</div>
                                    </div>
                                    {line.notes && <div className="text-[11px] text-muted-foreground italic">Note: {line.notes}</div>}
                                    <div className="flex items-center justify-between pt-1">
                                        <div className="flex items-center gap-1.5">
                                            <Button type="button" variant="outline" size="icon" className="h-7 w-7" onClick={() => updateLineQty(line.line_id, -1)}><Minus className="h-3 w-3" /></Button>
                                            <span className="w-6 text-center text-xs font-semibold">{line.quantity}</span>
                                            <Button type="button" variant="outline" size="icon" className="h-7 w-7" onClick={() => updateLineQty(line.line_id, 1)}><Plus className="h-3 w-3" /></Button>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <button type="button" onClick={() => { setEditingLine(line); setEditNotes(line.notes); setEditQty(line.quantity); }} className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground">
                                                <Pencil className="h-3 w-3" /> Edit
                                            </button>
                                            <button type="button" onClick={() => removeLine(line.line_id)} className="p-1 text-rose-600 hover:bg-rose-50 rounded" title="Remove">
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>

                    {/* Fixed Totals & Action Footer */}
                    <div id="pos-action-footer" className="shrink-0 border-t bg-background p-4 space-y-2.5">
                        {/* Promotions / Coupon / Discount Quick Actions */}
                        <div className="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                onClick={() => setActivePromoTab((t) => (t === 'promotions' ? null : 'promotions'))}
                                className={`flex flex-col items-center justify-center gap-1 rounded-xl border py-2 px-1 text-[11px] font-medium transition ${
                                    activePromoTab === 'promotions'
                                        ? 'border-purple-400 bg-purple-50 text-purple-800 dark:border-purple-700 dark:bg-purple-950/40 dark:text-purple-200'
                                        : 'hover:bg-muted/50 text-foreground'
                                }`}
                            >
                                <Gift className="h-3.5 w-3.5 text-purple-600 dark:text-purple-400" />
                                <span>Promotions</span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setActivePromoTab((t) => (t === 'coupon' ? null : 'coupon'))}
                                className={`flex flex-col items-center justify-center gap-1 rounded-xl border py-2 px-1 text-[11px] font-medium transition ${
                                    activePromoTab === 'coupon' || appliedCoupon
                                        ? 'border-blue-400 bg-blue-50 text-blue-800 dark:border-blue-700 dark:bg-blue-950/40 dark:text-blue-200'
                                        : 'hover:bg-muted/50 text-foreground'
                                }`}
                            >
                                <Ticket className="h-3.5 w-3.5 text-blue-600 dark:text-blue-400" />
                                <span>Coupon</span>
                            </button>
                            <button
                                type="button"
                                onClick={() => {
                                    setDiscountError(null);
                                    setDiscountModalOpen(true);
                                }}
                                className={`flex flex-col items-center justify-center gap-1 rounded-xl border py-2 px-1 text-[11px] font-medium transition ${
                                    appliedManualDiscount
                                        ? 'border-amber-400 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200'
                                        : 'hover:bg-muted/50 text-foreground'
                                }`}
                            >
                                <Percent className="h-3.5 w-3.5 text-amber-600 dark:text-amber-400" />
                                <span>Discount</span>
                            </button>
                        </div>

                        {activePromoTab === 'promotions' && (
                            <div className="rounded-xl border border-purple-200 bg-purple-50/70 p-3 space-y-2 text-xs dark:border-purple-900 dark:bg-purple-950/30">
                                <div className="font-semibold text-purple-950 dark:text-purple-100">Available promotions</div>
                                <div className="text-muted-foreground">
                                    Eligible campaign offers and coupon rules are evaluated in Pricing &amp; Promotions.
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="w-full h-8 text-xs rounded-full"
                                    onClick={() => setActivePromoTab('coupon')}
                                >
                                    Enter coupon
                                </Button>
                            </div>
                        )}

                        {activePromoTab === 'coupon' && (
                            <div className="rounded-xl border p-2.5 space-y-2 text-xs">
                                <div className="font-medium text-muted-foreground">Coupon code</div>
                                <div className="flex gap-1.5">
                                    <Input
                                        value={couponInput}
                                        onChange={(e) => setCouponInput(e.target.value.toUpperCase())}
                                        placeholder="Enter coupon code"
                                        className="h-8 text-xs"
                                    />
                                    <Button
                                        type="button"
                                        size="sm"
                                        className="h-8 px-3 text-xs bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]"
                                        disabled={!couponInput.trim()}
                                        onClick={() => setAppliedCoupon(couponInput.trim())}
                                    >
                                        Apply
                                    </Button>
                                </div>
                                {appliedCoupon && (
                                    <div className="flex items-center justify-between text-[11px] text-emerald-700 dark:text-emerald-300">
                                        <span>Applied: <strong>{appliedCoupon}</strong></span>
                                        <button
                                            type="button"
                                            className="underline hover:no-underline"
                                            onClick={() => { setAppliedCoupon(null); setCouponInput(''); }}
                                        >
                                            Remove
                                        </button>
                                    </div>
                                )}
                            </div>
                        )}

                        {appliedManualDiscount && (
                            <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-2.5 text-xs flex items-center justify-between gap-2 dark:border-amber-900 dark:bg-amber-950/30">
                                <div className="min-w-0">
                                    <div className="font-semibold text-amber-950 dark:text-amber-100">
                                        Manual discount — {appliedManualDiscount.type === 'percent' ? `${appliedManualDiscount.value}%` : formatPence(appliedManualDiscount.effective_pence)}
                                    </div>
                                    <div className="text-[11px] text-muted-foreground truncate">
                                        {appliedManualDiscount.reason_name} · {appliedManualDiscount.status_label}
                                    </div>
                                </div>
                                <div className="flex items-center gap-2 shrink-0">
                                    <span className="font-bold text-emerald-700 dark:text-emerald-400">–{formatPence(appliedManualDiscount.effective_pence)}</span>
                                    <button
                                        type="button"
                                        className="text-rose-600 hover:underline text-[11px]"
                                        onClick={() => setAppliedManualDiscount(null)}
                                    >
                                        Remove
                                    </button>
                                </div>
                            </div>
                        )}

                        {pendingApprovalRequest && (
                            <div className="rounded-xl border border-amber-300 bg-amber-50 p-2.5 text-xs flex items-center justify-between gap-2 dark:border-amber-800 dark:bg-amber-950/40">
                                <div className="min-w-0">
                                    <div className="font-semibold text-amber-900 dark:text-amber-200">Supervisor approval pending</div>
                                    <div className="text-[11px] text-muted-foreground truncate">{pendingApprovalRequest.reference}</div>
                                </div>
                                <Button type="button" size="sm" variant="outline" className="h-7 text-xs" onClick={() => setApprovalRejectReason('')}>
                                    Review
                                </Button>
                            </div>
                        )}

                        {(() => {
                            const manualSavingsPence = appliedManualDiscount ? Math.min(subtotalPence, appliedManualDiscount.effective_pence) : 0;
                            const estimatedTotalPence = pricingPreview ? pricingPreview.gross_total_pence : Math.max(0, subtotalPence - manualSavingsPence);
                            const vatPence = pricingPreview ? pricingPreview.vat_total_pence : 0;
                            return (
                                <div className="rounded-xl bg-[#F9F6F1] dark:bg-[#171F16] p-3 space-y-1.5">
                                    <div className="flex justify-between text-xs text-muted-foreground"><span>Total quantity</span><span>{totalQty}</span></div>
                                    <div className="flex justify-between text-xs text-muted-foreground"><span>Subtotal</span><span>{formatPence(pricingPreview ? pricingPreview.original_subtotal_pence : subtotalPence)}</span></div>
                                    <div className="flex justify-between text-xs text-emerald-700 dark:text-emerald-400">
                                        <span>Promotion / discount savings</span>
                                        <span>–{formatPence(manualSavingsPence)}</span>
                                    </div>
                                    {pricingPreview && (
                                        <div className="flex justify-between text-xs text-muted-foreground">
                                            <span>{pricingPreview.vat_enabled ? 'VAT included (20%)' : 'VAT (Disabled)'}</span>
                                            <span>{formatPence(vatPence)}</span>
                                        </div>
                                    )}
                                    <div className="flex justify-between items-baseline pt-1.5 border-t">
                                        <span className="text-sm font-semibold">
                                            Estimated total {previewLoading && <span className="text-[11px] font-normal text-muted-foreground">(Calculating...)</span>}
                                        </span>
                                        <span className="text-xl font-bold text-[#24432B] dark:text-[#CADFA4]">{formatPence(estimatedTotalPence)}</span>
                                    </div>
                                </div>
                            );
                        })()}
                        {holdSuccessRef && (
                            <div className="rounded-xl border border-amber-300 bg-[#FEF3C7] text-[#805500] dark:border-amber-800 dark:bg-[#493B18] dark:text-[#F5D477] p-2.5 text-xs flex items-center justify-between gap-2">
                                <span>Held as <strong>{holdSuccessRef}</strong> (unpaid draft)</span>
                                <button type="button" className="underline text-[11px]" onClick={() => setHoldSuccessRef(null)}>Dismiss</button>
                            </div>
                        )}

                        <div className="grid grid-cols-2 gap-2">
                            <Button
                                type="button"
                                disabled={cartLines.length === 0}
                                onClick={() => {
                                    setHoldError(null);
                                    setHoldGuestRef(orderContext.customer_reference || '');
                                    setHoldModalOpen(true);
                                }}
                                className="bg-[#FEF3C7] text-[#805500] hover:bg-[#FDE68A] dark:bg-[#493B18] dark:text-[#F5D477] dark:hover:bg-[#5c4b20] border border-amber-300/60 dark:border-amber-700/50"
                            >
                                <PauseCircle className="h-4 w-4 mr-1.5" />
                                Hold Cart
                            </Button>
                            <Button
                                id="open-simple-checkout-btn"
                                type="button"
                                className="w-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]"
                                disabled={cartLines.length === 0}
                                onClick={() => {
                                    const totalPence = Number(pricingPreview?.gross_total_pence ?? pricingPreview?.net_total_pence ?? 0);
                                    setSimpleCashReceivedGbp((totalPence / 100).toFixed(2));
                                    setSimplePaymentMethod('CASH');
                                    setSimpleCheckoutError(null);
                                    setSimpleCheckoutSuccess(null);
                                    setSimpleCheckoutOpen(true);
                                }}
                            >
                                Checkout · £{((Number(pricingPreview?.gross_total_pence ?? pricingPreview?.net_total_pence ?? 0)) / 100).toFixed(2)}
                            </Button>
                        </div>
                        <div className="flex items-center justify-between pt-0.5 text-[11px] text-muted-foreground">
                            <button
                                type="button"
                                disabled={cartLines.length === 0}
                                onClick={() => { setPricingDetailsTab('overview'); setPricingDetailsOpen(true); }}
                                className="underline hover:text-foreground disabled:opacity-40"
                            >
                                View Bill
                            </button>
                            <span>Subject to applicable checkout restrictions</span>
                        </div>

                        {heldCartsList.length > 0 && (
                            <div className="text-[11px] text-muted-foreground flex items-center justify-between pt-0.5">
                                <button
                                    type="button"
                                    onClick={() => { setHeldActionError(null); setHeldCartsModalOpen(true); }}
                                    className="underline hover:text-foreground font-medium text-[#805500] dark:text-[#F5D477]"
                                >
                                    Held drafts: <strong>{heldCartsList.length}</strong> (Open)
                                </button>
                                <span className="font-mono">{heldCartsList[0]?.hold_reference}</span>
                            </div>
                        )}
                    </div>
                </aside>
            </div>

            {/* Keyboard Shortcuts Footer */}
            <footer className="hidden lg:flex h-8 shrink-0 items-center justify-center gap-6 border-t bg-[#F9F6F1] text-[11px] text-muted-foreground dark:bg-[#171F16]">
                <span><kbd className="font-mono font-semibold">F2</kbd> Search</span>
                <span><kbd className="font-mono font-semibold">F3</kbd> Barcode</span>
                <span><kbd className="font-mono font-semibold">F4</kbd> Favourites</span>
                <span><kbd className="font-mono font-semibold">F6</kbd> Held Drafts</span>
                <span><kbd className="font-mono font-semibold">Esc</kbd> Clear Search</span>
            </footer>

            {/* Variant Selection Modal */}
            {variantProduct && (() => {
                const variants = variantProduct.variants ?? [];
                const totalSelectedQty = variants.reduce((sum, v) => sum + (variantQuantities[v.id] ?? 0), 0);
                const totalSelectedPence = variants.reduce((sum, v) => {
                    const q = variantQuantities[v.id] ?? 0;
                    return sum + (q > 0 && v.price_pence ? v.price_pence * q : 0);
                }, 0);

                return (
                    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                        <div className="max-w-md w-full rounded-2xl bg-background p-5 space-y-4 border">
                            <div className="flex items-center justify-between">
                                <h2 className="font-bold text-base">{variantProduct.name}</h2>
                                <Button type="button" variant="ghost" size="icon" onClick={() => setVariantProduct(null)}><X className="h-4 w-4" /></Button>
                            </div>
                            <div className="text-xs font-medium text-muted-foreground">Select one or more sizes / options</div>
                            <div className="space-y-2 max-h-[50dvh] overflow-y-auto pr-1">
                                {variants.map((v) => {
                                    const qty = variantQuantities[v.id] ?? 0;
                                    const isSelected = qty > 0;
                                    const disabled = v.price_pence === null || v.price_pence <= 0;
                                    return (
                                        <div
                                            key={v.id}
                                            className={`w-full flex items-center justify-between gap-3 rounded-xl border p-3 text-sm transition ${
                                                disabled ? 'opacity-50' : ''
                                            } ${
                                                isSelected ? 'border-[#24432B] bg-emerald-50/70 dark:border-[#CADFA4] dark:bg-emerald-950/30' : 'hover:bg-muted/50'
                                            }`}
                                        >
                                            <div className="min-w-0 flex-1">
                                                <div className="font-semibold truncate">{v.name}</div>
                                                <div className="font-bold text-[#24432B] dark:text-[#CADFA4]">
                                                    {v.price_pence !== null && v.price_pence > 0 ? formatPence(v.price_pence) : 'Price not configured'}
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-2 shrink-0">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="icon"
                                                    disabled={disabled || qty <= 0}
                                                    className="h-8 w-8 rounded-full"
                                                    onClick={() => setVariantQuantities((prev) => ({ ...prev, [v.id]: Math.max(0, (prev[v.id] ?? 0) - 1) }))}
                                                >
                                                    <Minus className="h-3.5 w-3.5" />
                                                </Button>
                                                <span className="w-6 text-center text-sm font-semibold">{qty}</span>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="icon"
                                                    disabled={disabled}
                                                    className="h-8 w-8 rounded-full"
                                                    onClick={() => setVariantQuantities((prev) => ({ ...prev, [v.id]: (prev[v.id] ?? 0) + 1 }))}
                                                >
                                                    <Plus className="h-3.5 w-3.5" />
                                                </Button>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                            <div className="flex items-center justify-between border-t pt-3">
                                <span className="text-sm font-medium">Item total ({totalSelectedQty})</span>
                                <span className="text-lg font-bold text-[#24432B] dark:text-[#CADFA4]">
                                    {totalSelectedPence > 0 ? formatPence(totalSelectedPence) : '—'}
                                </span>
                            </div>
                            <Button
                                type="button"
                                disabled={totalSelectedQty <= 0}
                                className="w-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]"
                                onClick={() => {
                                    const next = [...cartLines];
                                    for (const v of variants) {
                                        const qty = variantQuantities[v.id] ?? 0;
                                        if (qty <= 0 || !v.price_pence || v.price_pence <= 0) continue;
                                        const existingIdx = next.findIndex((l) => l.product.id === variantProduct.id && l.variant_id === v.id && l.notes === '');
                                        if (existingIdx >= 0) {
                                            next[existingIdx] = { ...next[existingIdx], quantity: next[existingIdx].quantity + qty };
                                        } else {
                                            next.push({
                                                line_id: `l_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 8)}`,
                                                product: variantProduct,
                                                variant_id: v.id,
                                                variant_name: v.name,
                                                unit_price_pence: v.price_pence,
                                                quantity: qty,
                                                modifiers: [],
                                                notes: '',
                                            });
                                        }
                                    }
                                    setCartLines(next);
                                    void persistCart(next);
                                    setVariantProduct(null);
                                }}
                            >
                                Add to Cart {totalSelectedPence > 0 ? `— ${formatPence(totalSelectedPence)}` : ''}
                            </Button>
                        </div>
                    </div>
                );
            })()}

            {/* Edit Cart Line Modal */}
            {editingLine && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="max-w-md w-full rounded-2xl bg-background p-5 space-y-4 border">
                        <div className="flex items-center justify-between">
                            <h2 className="font-bold text-sm">Edit Line — {editingLine.product.name}</h2>
                            <Button type="button" variant="ghost" size="icon" onClick={() => setEditingLine(null)}><X className="h-4 w-4" /></Button>
                        </div>
                        <div>
                            <label className="text-xs font-medium">Quantity</label>
                            <Input type="number" min={1} max={999} value={editQty} onChange={(e) => setEditQty(Math.max(1, Number(e.target.value)))} />
                        </div>
                        <div>
                            <label className="text-xs font-medium">Preparation Notes</label>
                            <Input maxLength={250} value={editNotes} onChange={(e) => setEditNotes(e.target.value)} placeholder="e.g. No onions, extra sauce..." />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setEditingLine(null)}>Cancel</Button>
                            <Button type="button" className="bg-[#24432B] text-white" onClick={() => {
                                setCartLines((prev) => {
                                    const next = prev.map((l) => l.line_id === editingLine.line_id ? { ...l, quantity: editQty, notes: editNotes } : l);
                                    void persistCart(next);
                                    return next;
                                });
                                setEditingLine(null);
                            }}>Save Line</Button>
                        </div>
                    </div>
                </div>
            )}

            {/* Order Context Modal */}
            {contextModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="max-w-md w-full rounded-2xl bg-background p-5 space-y-4 border">
                        <div className="flex items-center justify-between">
                            <h2 className="font-bold text-sm">Order Context</h2>
                            <Button type="button" variant="ghost" size="icon" onClick={() => setContextModalOpen(false)}><X className="h-4 w-4" /></Button>
                        </div>
                        <div className="grid grid-cols-2 gap-2">
                            {(['takeaway', 'dine_in', 'collection', 'telephone', 'delivery'] as const).map((t) => (
                                <button key={t} type="button" onClick={() => setOrderContext((c) => ({ ...c, order_type: t, order_channel: t === 'telephone' ? 'telephone' : 'pos', fulfilment_method: t === 'telephone' ? 'collection' : t }))} className={`rounded-xl border p-2.5 text-xs font-semibold capitalize ${orderContext.order_type === t ? 'bg-[#24432B] text-white border-[#24432B]' : 'hover:bg-muted'}`}>
                                    {t.replace('_', '-')}
                                </button>
                            ))}
                        </div>
                        {orderContext.order_type === 'dine_in' && (
                            <div className="grid grid-cols-2 gap-2">
                                <Input placeholder="Table (e.g. Table 4)" value={orderContext.table_reference ?? ''} onChange={(e) => setOrderContext((c) => ({ ...c, table_reference: e.target.value }))} />
                                <Input type="number" min={1} max={50} placeholder="Guests" value={orderContext.guest_count ?? 1} onChange={(e) => setOrderContext((c) => ({ ...c, guest_count: Number(e.target.value) }))} />
                            </div>
                        )}
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setContextModalOpen(false)}>Cancel</Button>
                            <Button type="button" className="bg-[#24432B] text-white" onClick={() => setContextModalOpen(false)}>Apply</Button>
                        </div>
                    </div>
                </div>
            )}

            {/* Apply Manual Discount Modal (R060) */}
            {discountModalOpen && (() => {
                const numericVal = Number(manualDiscountInput) || 0;
                const requestedBps = manualDiscountType === 'percent' ? Math.round(numericVal * 100) : 0;
                const requestedFixedPence = manualDiscountType === 'fixed' ? Math.round(numericVal * 100) : 0;
                const effectivePence = manualDiscountType === 'percent'
                    ? Math.min(subtotalPence, Math.round((subtotalPence * Math.min(10000, requestedBps)) / 10000))
                    : Math.min(subtotalPence, requestedFixedPence);
                const selectedReason = discountReasons.find((r) => String(r.id) === discountReasonId) ?? null;

                const withinCashier = manualDiscountPolicy
                    ? (manualDiscountType === 'percent'
                        ? requestedBps <= manualDiscountPolicy.cashier_max_percent_bps
                        : requestedFixedPence <= manualDiscountPolicy.cashier_max_fixed_pence)
                    : false;
                const withinSupervisor = manualDiscountPolicy
                    ? (manualDiscountType === 'percent'
                        ? requestedBps <= manualDiscountPolicy.supervisor_max_percent_bps
                        : requestedFixedPence <= manualDiscountPolicy.supervisor_max_fixed_pence)
                    : false;

                const statusState: 'green' | 'amber' | 'red' = !manualDiscountPolicy || numericVal <= 0 || !withinSupervisor
                    ? 'red'
                    : withinCashier
                        ? 'green'
                        : 'amber';

                return (
                    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                        <div className="w-full max-w-2xl rounded-2xl bg-background border p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
                            <div className="flex items-center justify-between">
                                <div>
                                    <h2 className="font-bold text-lg">Apply Manual Discount</h2>
                                    <p className="text-xs text-muted-foreground">
                                        {orderContext.order_type} · {orderContext.customer_reference || 'Guest order'}
                                    </p>
                                </div>
                                <Button type="button" variant="ghost" size="icon" onClick={() => setDiscountModalOpen(false)}><X className="h-4 w-4" /></Button>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-3">
                                    <div className="text-[11px] text-muted-foreground">Eligible subtotal</div>
                                    <div className="text-lg font-bold text-[#24432B] dark:text-[#CADFA4]">{formatPence(subtotalPence)}</div>
                                </div>
                                <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-3">
                                    <div className="text-[11px] text-muted-foreground">Current cashier authority</div>
                                    <div className="text-sm font-semibold">
                                        {manualDiscountPolicy
                                            ? `Up to ${(manualDiscountPolicy.cashier_max_percent_bps / 100).toFixed(0)}% or ${formatPence(manualDiscountPolicy.cashier_max_fixed_pence)}`
                                            : 'No active policy (disabled)'}
                                    </div>
                                </div>
                            </div>

                            <div className="space-y-3">
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-medium">Discount type &amp; value</span>
                                    <div className="flex rounded-lg border overflow-hidden">
                                        <button
                                            type="button"
                                            onClick={() => setManualDiscountType('percent')}
                                            className={`px-3 py-1 text-xs font-medium ${manualDiscountType === 'percent' ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]' : 'bg-background'}`}
                                        >
                                            Percentage (%)
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setManualDiscountType('fixed')}
                                            className={`px-3 py-1 text-xs font-medium ${manualDiscountType === 'fixed' ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]' : 'bg-background'}`}
                                        >
                                            Fixed (£)
                                        </button>
                                    </div>
                                </div>

                                <div className="flex gap-2">
                                    <Input
                                        type="number"
                                        min="0"
                                        step={manualDiscountType === 'percent' ? '1' : '0.01'}
                                        value={manualDiscountInput}
                                        onChange={(e) => setManualDiscountInput(e.target.value)}
                                        placeholder={manualDiscountType === 'percent' ? 'e.g. 10' : 'e.g. 3.00'}
                                    />
                                    {(manualDiscountType === 'percent' ? ['5', '10', '15'] : ['2.00', '5.00', '10.00']).map((preset) => (
                                        <Button key={preset} type="button" variant="outline" size="sm" onClick={() => setManualDiscountInput(preset)}>
                                            {manualDiscountType === 'percent' ? `${preset}%` : `£${preset}`}
                                        </Button>
                                    ))}
                                </div>

                                <div>
                                    <label className="text-xs font-medium block mb-1">Discount reason</label>
                                    <select
                                        value={discountReasonId}
                                        onChange={(e) => setDiscountReasonId(e.target.value)}
                                        className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                    >
                                        <option value="">Select a reason...</option>
                                        {discountReasons.map((r) => (
                                            <option key={r.id} value={String(r.id)}>
                                                {r.name}{r.notes_required ? ' (notes required)' : ''}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                {(selectedReason?.notes_required || discountNotes) && (
                                    <div>
                                        <label className="text-xs font-medium block mb-1">Additional notes</label>
                                        <Input
                                            value={discountNotes}
                                            onChange={(e) => setDiscountNotes(e.target.value)}
                                            placeholder="Enter reason notes..."
                                        />
                                    </div>
                                )}
                            </div>

                            <div className="rounded-xl border p-3 space-y-1 text-xs bg-[#FAF8F3] dark:bg-[#171F16]">
                                <div className="flex justify-between"><span>Original subtotal</span><span>{formatPence(subtotalPence)}</span></div>
                                <div className="flex justify-between text-emerald-700 dark:text-emerald-400"><span>Effective discount</span><span>–{formatPence(effectivePence)}</span></div>
                                <div className="flex justify-between font-bold text-sm pt-1 border-t"><span>Final estimated amount</span><span>{formatPence(Math.max(0, subtotalPence - effectivePence))}</span></div>
                            </div>

                            <div className={`rounded-xl border p-3 text-xs font-medium ${
                                statusState === 'green'
                                    ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200'
                                    : statusState === 'amber'
                                        ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200'
                                        : 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200'
                            }`}>
                                {!manualDiscountPolicy
                                    ? 'Manual discounting is disabled because no active Manual Discount Policy is configured.'
                                    : numericVal <= 0
                                        ? 'Enter a valid discount amount greater than zero.'
                                        : !withinSupervisor
                                            ? 'Requested discount exceeds maximum supervisor authority.'
                                            : withinCashier
                                                ? 'Within cashier authority — will apply immediately.'
                                                : 'Exceeds cashier authority — supervisor approval required.'}
                            </div>

                            {discountError && (
                                <div className="rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                                    {discountError}
                                </div>
                            )}

                            <div className="flex justify-end gap-2 pt-2 border-t">
                                <Button type="button" variant="outline" onClick={() => setDiscountModalOpen(false)}>Cancel</Button>
                                <Button
                                    type="button"
                                    disabled={
                                        discountSubmitting
                                        || statusState === 'red'
                                        || (discountReasons.length > 0 && !discountReasonId)
                                        || (Boolean(selectedReason?.notes_required) && !discountNotes.trim())
                                    }
                                    className="bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]"
                                    onClick={async () => {
                                        setDiscountSubmitting(true);
                                        setDiscountError(null);
                                        try {
                                            const res = await fetch('/restaurant/pricing/manual-discounts/requests', {
                                                method: 'POST',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                },
                                                body: JSON.stringify({
                                                    draft_uid: draftCart?.draft_uid ?? null,
                                                    cart_version: draftVersionRef.current,
                                                    discount_type: manualDiscountType === 'percent' ? 'percentage' : 'fixed',
                                                    requested_value: manualDiscountType === 'percent' ? requestedBps : requestedFixedPence,
                                                    requested_percentage_bps: requestedBps,
                                                    requested_fixed_pence: requestedFixedPence,
                                                    eligible_subtotal_pence: subtotalPence,
                                                    reason_category: selectedReason?.name ?? 'Manual discount',
                                                    reason: selectedReason?.name ?? 'Manual discount',
                                                    notes: discountNotes,
                                                }),
                                            });
                                            const data = await res.json();
                                            if (!res.ok) {
                                                setDiscountError(data?.message ?? 'Unable to process manual discount request.');
                                                return;
                                            }
                                            if (String(data.status ?? '').toLowerCase() === 'applied') {
                                                setAppliedManualDiscount({
                                                    request_id: data.id,
                                                    type: manualDiscountType,
                                                    value: numericVal,
                                                    effective_pence: data.effective_discount_pence ?? effectivePence,
                                                    reason_name: selectedReason?.name ?? 'Manual discount',
                                                    status_label: 'Approved within cashier limit',
                                                });
                                                setDiscountModalOpen(false);
                                            } else if (String(data.status ?? '').toLowerCase() === 'pending_approval') {
                                                setPendingApprovalRequest({
                                                    id: data.id,
                                                    reference: data.request_uid ?? `REQ-${data.id}`,
                                                    type: manualDiscountType,
                                                    value: numericVal,
                                                    effective_pence: data.effective_discount_pence ?? effectivePence,
                                                    reason_name: selectedReason?.name ?? 'Manual discount',
                                                    notes: discountNotes,
                                                });
                                                setDiscountModalOpen(false);
                                            } else {
                                                setDiscountError(data?.denial_reason ?? `Request status: ${data.status}`);
                                            }
                                        } catch {
                                            setDiscountError('Network error while submitting manual discount request.');
                                        } finally {
                                            setDiscountSubmitting(false);
                                        }
                                    }}
                                >
                                    {statusState === 'amber' ? 'Request Approval' : 'Apply Discount'}
                                </Button>
                            </div>
                        </div>
                    </div>
                );
            })()}

            {/* Supervisor Approval Modal (R060) */}
            {pendingApprovalRequest && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-md rounded-2xl bg-background border p-5 space-y-4">
                        <div className="flex items-center justify-between">
                            <div>
                                <h2 className="font-bold text-base">Supervisor Approval Required</h2>
                                <p className="text-xs text-muted-foreground">{pendingApprovalRequest.reference}</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" onClick={() => setPendingApprovalRequest(null)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-3 space-y-1 text-xs">
                            <div className="flex justify-between"><span>Requested discount</span><span className="font-bold">{pendingApprovalRequest.type === 'percent' ? `${pendingApprovalRequest.value}%` : formatPence(pendingApprovalRequest.effective_pence)}</span></div>
                            <div className="flex justify-between"><span>Effective savings</span><span className="font-bold text-emerald-700 dark:text-emerald-400">–{formatPence(pendingApprovalRequest.effective_pence)}</span></div>
                            <div className="flex justify-between"><span>Reason</span><span>{pendingApprovalRequest.reason_name}</span></div>
                        </div>

                        <div>
                            <label className="text-xs font-medium block mb-1">Rejection reason (required if rejecting)</label>
                            <Input value={approvalRejectReason} onChange={(e) => setApprovalRejectReason(e.target.value)} placeholder="Reason for rejection..." />
                        </div>

                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={approvalProcessing || !approvalRejectReason.trim()}
                                onClick={async () => {
                                    setApprovalProcessing(true);
                                    try {
                                        await fetch(`/restaurant/pricing/manual-discounts/requests/${pendingApprovalRequest.id}/deny`, {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                            },
                                            body: JSON.stringify({ reason: approvalRejectReason.trim() }),
                                        });
                                        setPendingApprovalRequest(null);
                                    } finally {
                                        setApprovalProcessing(false);
                                    }
                                }}
                            >
                                Reject
                            </Button>
                            <Button
                                type="button"
                                disabled={approvalProcessing}
                                className="bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]"
                                onClick={async () => {
                                    setApprovalProcessing(true);
                                    try {
                                        const res = await fetch(`/restaurant/pricing/manual-discounts/requests/${pendingApprovalRequest.id}/approve`, {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                            },
                                            body: JSON.stringify({}),
                                        });
                                        if (res.ok) {
                                            setAppliedManualDiscount({
                                                request_id: pendingApprovalRequest.id,
                                                type: pendingApprovalRequest.type,
                                                value: pendingApprovalRequest.value,
                                                effective_pence: pendingApprovalRequest.effective_pence,
                                                reason_name: pendingApprovalRequest.reason_name,
                                                status_label: 'Supervisor approved',
                                            });
                                            setPendingApprovalRequest(null);
                                        }
                                    } finally {
                                        setApprovalProcessing(false);
                                    }
                                }}
                            >
                                Approve
                            </Button>
                        </div>
                    </div>
                </div>
            )}
            {/* Pricing Details Workspace Modal (R069) */}
            {pricingDetailsOpen && pricingPreview && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-4xl rounded-2xl bg-background border flex flex-col max-h-[90dvh] overflow-hidden">
                        <div className="flex items-center justify-between px-6 py-4 border-b shrink-0">
                            <div>
                                <h2 className="font-bold text-lg">Pricing Breakdown</h2>
                                <p className="text-xs text-muted-foreground">
                                    {orderContext.order_type} · {pricingPreview.calculation_source} · {pricingPreview.status}
                                </p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" onClick={() => setPricingDetailsOpen(false)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="flex gap-1.5 px-6 py-2.5 border-b overflow-x-auto shrink-0">
                            {([
                                ['overview', 'Overview'],
                                ['items', 'Items'],
                                ['promotions', 'Promotions'],
                                ['vat', 'VAT & Tax'],
                                ['exclusions', 'Exclusions'],
                                ['snapshot', 'Calculation Snapshot'],
                            ] as const).map(([key, label]) => (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => setPricingDetailsTab(key)}
                                    className={`px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap ${
                                        pricingDetailsTab === key
                                            ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]'
                                            : 'bg-muted/50 text-muted-foreground hover:text-foreground'
                                    }`}
                                >
                                    {label}
                                </button>
                            ))}
                        </div>

                        <div className="p-6 overflow-y-auto flex-1 space-y-4 text-sm">
                            {pricingDetailsTab === 'overview' && (
                                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div className="rounded-xl border p-3 bg-[#F9F6F1] dark:bg-[#171F16]">
                                        <div className="text-xs text-muted-foreground">Original Subtotal</div>
                                        <div className="text-lg font-bold">{formatPence(pricingPreview.original_subtotal_pence)}</div>
                                    </div>
                                    <div className="rounded-xl border p-3 bg-[#F9F6F1] dark:bg-[#171F16]">
                                        <div className="text-xs text-muted-foreground">Total Savings</div>
                                        <div className="text-lg font-bold text-emerald-700 dark:text-emerald-400">–{formatPence(pricingPreview.manual_discount_pence + pricingPreview.promotion_discount_pence + pricingPreview.coupon_discount_pence)}</div>
                                    </div>
                                    <div className="rounded-xl border p-3 bg-[#F9F6F1] dark:bg-[#171F16]">
                                        <div className="text-xs text-muted-foreground">VAT Included</div>
                                        <div className="text-lg font-bold">{formatPence(pricingPreview.vat_total_pence)}</div>
                                    </div>
                                    <div className="rounded-xl border p-3 bg-[#F9F6F1] dark:bg-[#171F16]">
                                        <div className="text-xs text-muted-foreground">Final Payable</div>
                                        <div className="text-lg font-bold text-[#24432B] dark:text-[#CADFA4]">{formatPence(pricingPreview.gross_total_pence)}</div>
                                    </div>
                                </div>
                            )}

                            {pricingDetailsTab === 'items' && (
                                <div className="space-y-2">
                                    {(pricingPreview.lines ?? []).map((l: any) => (
                                        <div key={l.line_id} className="flex items-center justify-between rounded-xl border p-3">
                                            <div>
                                                <div className="font-semibold">{l.product_name}{l.variant_name ? ` — ${l.variant_name}` : ''}</div>
                                                <div className="text-xs text-muted-foreground">{l.quantity} × {formatPence(l.unit_price_pence)} · {l.tax_treatment}</div>
                                            </div>
                                            <div className="font-bold">{formatPence(l.adjusted_line_pence)}</div>
                                        </div>
                                    ))}
                                </div>
                            )}

                            {pricingDetailsTab === 'promotions' && (
                                <div className="text-xs text-muted-foreground">
                                    {(pricingPreview.applied_offers ?? []).length === 0
                                        ? 'No automatic promotions applied to this draft.'
                                        : JSON.stringify(pricingPreview.applied_offers)}
                                </div>
                            )}

                            {pricingDetailsTab === 'vat' && (
                                <div className="space-y-2">
                                    {(pricingPreview.vat_buckets ?? []).map((b: any, idx: number) => (
                                        <div key={idx} className="rounded-xl border p-3 flex items-center justify-between">
                                            <div>
                                                <div className="font-semibold">{b.treatment}</div>
                                                <div className="text-xs text-muted-foreground">Net: {formatPence(b.net_pence)} · VAT: {formatPence(b.vat_pence)}</div>
                                            </div>
                                            <div className="font-bold">{formatPence(b.gross_pence)}</div>
                                        </div>
                                    ))}
                                </div>
                            )}

                            {pricingDetailsTab === 'exclusions' && (
                                <div className="text-xs text-muted-foreground">
                                    {(pricingPreview.excluded_offers ?? []).length === 0
                                        ? 'No excluded promotions recorded for this draft.'
                                        : JSON.stringify(pricingPreview.excluded_offers)}
                                </div>
                            )}

                            {pricingDetailsTab === 'snapshot' && (
                                <div className="rounded-xl border p-4 space-y-1 text-xs font-mono">
                                    <div>calculation_id: {pricingPreview.calculation_id}</div>
                                    <div>draft_version: {pricingPreview.draft_version}</div>
                                    <div>connectivity_status: {pricingPreview.connectivity_status}</div>
                                    <div>calculated_at: {pricingPreview.calculated_at}</div>
                                </div>
                            )}
                        </div>

                        <div className="px-6 py-3 border-t flex justify-end shrink-0">
                            <Button type="button" variant="outline" onClick={() => setPricingDetailsOpen(false)}>Close</Button>
                        </div>
                    </div>
                </div>
            )}
            {/* Hold Cart Confirmation Modal (R070) */}
            {holdModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-md rounded-2xl bg-background border p-6 space-y-4">
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2">
                                <PauseCircle className="h-5 w-5 text-[#805500] dark:text-[#F5D477]" />
                                <div>
                                    <h2 className="font-bold text-base">Hold Current Cart</h2>
                                    <p className="text-xs text-muted-foreground">Suspend unpaid draft without creating an order or kitchen ticket</p>
                                </div>
                            </div>
                            <Button type="button" variant="ghost" size="icon" onClick={() => setHoldModalOpen(false)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-3 space-y-1 text-xs">
                            <div className="flex justify-between"><span>Distinct lines / Total qty</span><span className="font-semibold">{cartLines.length} / {totalQty}</span></div>
                            <div className="flex justify-between"><span>Order context</span><span className="font-semibold">{orderContext.order_type}</span></div>
                            <div className="flex justify-between"><span>Saved pricing preview</span><span className="font-bold text-[#24432B] dark:text-[#CADFA4]">{formatPence(pricingPreview ? pricingPreview.gross_total_pence : subtotalPence)}</span></div>
                        </div>

                        <div className="space-y-3">
                            <div>
                                <label className="text-xs font-medium block mb-1">Guest / Cart reference (optional)</label>
                                <Input value={holdGuestRef} onChange={(e) => setHoldGuestRef(e.target.value)} placeholder="e.g. Table 4 / John" />
                            </div>
                            <div>
                                <label className="text-xs font-medium block mb-1">Hold reason</label>
                                <select
                                    value={holdReason}
                                    onChange={(e) => setHoldReason(e.target.value)}
                                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                >
                                    <option value="Customer needs more time">Customer needs more time</option>
                                    <option value="Customer adding more items">Customer adding more items</option>
                                    <option value="Waiting for customer payment">Waiting for customer payment</option>
                                    <option value="Cashier interruption">Cashier interruption</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label className="text-xs font-medium block mb-1">Notes (optional)</label>
                                <Input value={holdNotes} onChange={(e) => setHoldNotes(e.target.value)} placeholder="Optional hold notes..." />
                            </div>
                        </div>

                        {holdError && (
                            <div className="rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                                {holdError}
                            </div>
                        )}

                        <div className="flex justify-end gap-2 pt-2 border-t">
                            <Button type="button" variant="outline" onClick={() => setHoldModalOpen(false)} disabled={holdSubmitting}>Cancel</Button>
                            <Button
                                type="button"
                                disabled={holdSubmitting || cartLines.length === 0}
                                className="bg-[#FEF3C7] text-[#805500] hover:bg-[#FDE68A] dark:bg-[#493B18] dark:text-[#F5D477] border border-amber-300/60"
                                onClick={async () => {
                                    setHoldSubmitting(true);
                                    setHoldError(null);
                                    try {
                                        const res = await fetch('/restaurant/pos/cart/hold', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                            },
                                            body: JSON.stringify({
                                                draft_uid: draftUidRef.current ?? draftCart?.draft_uid ?? `draft_${Date.now()}`,
                                                version: draftVersionRef.current,
                                                idempotency_key: `hold_${draftUidRef.current ?? 'new'}_${draftVersionRef.current}_${Date.now()}`,
                                                hold_reason: holdReason,
                                                hold_notes: holdNotes,
                                                guest_reference: holdGuestRef,
                                                pricing_snapshot: pricingPreview,
                                            }),
                                        });
                                        const data = await res.json();
                                        if (!res.ok) {
                                            setHoldError(data?.message ?? 'Unable to hold cart.');
                                            return;
                                        }
                                        setHeldCartsList((prev) => [data, ...prev]);
                                        setHoldSuccessRef(data.hold_reference);
                                        setCartLines([]);
                                        setAppliedManualDiscount(null);
                                        setAppliedCoupon(null);
                                        setPricingPreview(null);
                                        draftVersionRef.current = 0;
                                        draftUidRef.current = null;
                                        setHoldModalOpen(false);
                                    } catch {
                                        setHoldError('Network error while holding cart.');
                                    } finally {
                                        setHoldSubmitting(false);
                                    }
                                }}
                            >
                                {holdSubmitting ? 'Holding...' : 'Confirm Hold Cart'}
                            </Button>
                        </div>
                    </div>
                </div>
            )}
            {/* Held Carts Workspace Modal (R071 — Design A) */}
            {heldCartsModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-4xl rounded-2xl bg-background border flex flex-col max-h-[90dvh] overflow-hidden">
                        <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between shrink-0">
                            <div>
                                <h2 className="font-bold text-lg">Held Carts</h2>
                                <p className="text-xs text-white/75">{context.business_name} · {context.branch_name}</p>
                            </div>
                            <div className="flex items-center gap-3">
                                <span className="text-[11px] px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-200 font-semibold">{context.connectivity_status}</span>
                                <Button type="button" variant="ghost" size="icon" className="text-white hover:text-white hover:bg-white/10" onClick={() => setHeldCartsModalOpen(false)}><X className="h-4 w-4" /></Button>
                            </div>
                        </div>

                        <div className="p-6 overflow-y-auto flex-1 space-y-4">
                            <div className="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
                                <div className="rounded-xl border border-amber-300/70 bg-gradient-to-br from-amber-50 to-amber-100/80 dark:from-amber-950/50 dark:to-amber-900/30 dark:border-amber-800/60 px-3.5 py-2.5 flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2 min-w-0">
                                        <span className="h-7 w-7 rounded-lg bg-amber-200/80 dark:bg-amber-800/60 text-amber-900 dark:text-amber-200 flex items-center justify-center shrink-0">
                                            <PauseCircle className="h-3.5 w-3.5" />
                                        </span>
                                        <span className="text-[11px] font-semibold uppercase tracking-wide text-amber-900/80 dark:text-amber-200/80 truncate">Held</span>
                                    </div>
                                    <span className="text-lg font-bold text-amber-950 dark:text-amber-100 shrink-0">{heldCartsList.length}</span>
                                </div>
                                <div className="rounded-xl border border-emerald-300/70 bg-gradient-to-br from-emerald-50 to-emerald-100/80 dark:from-emerald-950/50 dark:to-emerald-900/30 dark:border-emerald-800/60 px-3.5 py-2.5 flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2 min-w-0">
                                        <span className="h-7 w-7 rounded-lg bg-emerald-200/80 dark:bg-emerald-800/60 text-emerald-900 dark:text-emerald-200 flex items-center justify-center shrink-0">
                                            <ShoppingBag className="h-3.5 w-3.5" />
                                        </span>
                                        <span className="text-[11px] font-semibold uppercase tracking-wide text-emerald-900/80 dark:text-emerald-200/80 truncate">Available</span>
                                    </div>
                                    <span className="text-lg font-bold text-emerald-950 dark:text-emerald-100 shrink-0">{heldCartsList.length}</span>
                                </div>
                                <div className="rounded-xl border border-blue-300/70 bg-gradient-to-br from-blue-50 to-blue-100/80 dark:from-blue-950/50 dark:to-blue-900/30 dark:border-blue-800/60 px-3.5 py-2.5 flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2 min-w-0">
                                        <span className="h-7 w-7 rounded-lg bg-blue-200/80 dark:bg-blue-800/60 text-blue-900 dark:text-blue-200 flex items-center justify-center shrink-0">
                                            <Lock className="h-3.5 w-3.5" />
                                        </span>
                                        <span className="text-[11px] font-semibold uppercase tracking-wide text-blue-900/80 dark:text-blue-200/80 truncate">Locked</span>
                                    </div>
                                    <span className="text-lg font-bold text-blue-950 dark:text-blue-100 shrink-0">0</span>
                                </div>
                                <div className="rounded-xl border border-violet-300/70 bg-gradient-to-br from-violet-50 to-violet-100/80 dark:from-violet-950/50 dark:to-violet-900/30 dark:border-violet-800/60 px-3.5 py-2.5 flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2 min-w-0">
                                        <span className="h-7 w-7 rounded-lg bg-violet-200/80 dark:bg-violet-800/60 text-violet-900 dark:text-violet-200 flex items-center justify-center shrink-0">
                                            <ShoppingBasket className="h-3.5 w-3.5" />
                                        </span>
                                        <span className="text-[11px] font-semibold uppercase tracking-wide text-violet-900/80 dark:text-violet-200/80 truncate">Value</span>
                                    </div>
                                    <span className="text-lg font-bold text-violet-950 dark:text-violet-100 shrink-0">
                                        {formatPence(heldCartsList.reduce((sum, h) => sum + (h.subtotal_pence || 0), 0))}
                                    </span>
                                </div>
                            </div>

                            <div className="flex gap-2">
                                <Input
                                    value={heldSearch}
                                    onChange={(e) => setHeldSearch(e.target.value)}
                                    placeholder="Search reference, guest or terminal..."
                                    className="max-w-sm"
                                />
                            </div>

                            {heldActionError && (
                                <div className="rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 p-4 space-y-1 text-xs text-amber-900 dark:text-amber-200">
                                    <div className="font-bold">Cart Currently in Use</div>
                                    <div>{heldActionError}</div>
                                </div>
                            )}

                            <div className="space-y-3">
                                {heldCartsList
                                    .filter((h) => !heldSearch.trim() || (h.hold_reference ?? '').toLowerCase().includes(heldSearch.toLowerCase()) || (h.hold_reason ?? '').toLowerCase().includes(heldSearch.toLowerCase()))
                                    .map((h) => (
                                        <div key={h.draft_uid} className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-4 space-y-3">
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <div className="font-mono text-xs text-muted-foreground">
                                                        {h.hold_reference} · v{(h as any).version ?? 1} (fence #{(h as any).fencing_token ?? 0})
                                                    </div>
                                                    <div className="font-bold text-sm">{(h as any).order_context?.customer_reference || 'Guest order'}</div>
                                                </div>
                                                <span className="text-xs px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 font-medium">
                                                    HISTORICAL_SNAPSHOT_ONLY
                                                </span>
                                            </div>
                                            <div className="flex flex-wrap gap-1.5 text-[11px]">
                                                <span className="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 font-medium">Order: HELD_DRAFT</span>
                                                <span className="px-2 py-0.5 rounded-full bg-slate-200 text-slate-800 dark:bg-slate-800 dark:text-slate-200 font-medium">Payment: UNPAID</span>
                                                <span className="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 font-medium">Fulfilment: NOT_STARTED</span>
                                                <span className="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 font-medium">Sync: SYNCED</span>
                                            </div>
                                            <div className="grid grid-cols-2 gap-2 text-xs">
                                                <div><span className="text-muted-foreground">Order type:</span> <span className="font-semibold capitalize">{(h as any).order_context?.order_type || 'Takeaway'}</span></div>
                                                <div><span className="text-muted-foreground">Terminal:</span> <span className="font-semibold">{(h as any).assigned_terminal_id || 'Counter 01'}</span></div>
                                                <div><span className="text-muted-foreground">Total quantity:</span> <span className="font-semibold">{h.line_count} items</span></div>
                                                <div><span className="text-muted-foreground">Saved payable preview:</span> <span className="font-bold">{formatPence(h.subtotal_pence)}</span></div>
                                            </div>
                                            <div className="flex items-center justify-end gap-2 flex-wrap pt-2 border-t">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => setInspectingHeldCart(h)}
                                                >
                                                    Details
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    className="text-rose-600"
                                                    onClick={async () => {
                                                        const reason = window.prompt('Enter required discard reason:');
                                                        if (!reason?.trim()) return;
                                                        const res = await fetch(`/restaurant/pos/recovery/${h.draft_uid}/discard`, {
                                                            method: 'POST',
                                                            headers: {
                                                                'Content-Type': 'application/json',
                                                                'Accept': 'application/json',
                                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                            },
                                                            body: JSON.stringify({ reason_code: reason.trim() }),
                                                        });
                                                        if (res.ok) {
                                                            setHeldCartsList((prev) => prev.filter((item) => item.draft_uid !== h.draft_uid));
                                                        } else {
                                                            const err = await res.json();
                                                            setHeldActionError(err?.message ?? 'Discard failed.');
                                                        }
                                                    }}
                                                >
                                                    Discard
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={async () => {
                                                        setRepriceError(null);
                                                        const res = await fetch(`/restaurant/pos/held-carts/${h.draft_uid}/reprice-preview`, {
                                                            method: 'POST',
                                                            headers: {
                                                                'Content-Type': 'application/json',
                                                                'Accept': 'application/json',
                                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                            },
                                                        });
                                                        if (res.ok) {
                                                            setRepricingData(await res.json());
                                                        }
                                                    }}
                                                >
                                                    Reprice
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    className="bg-blue-50 text-blue-700 border-blue-200 hover:bg-blue-100 dark:bg-blue-950/40 dark:text-blue-300"
                                                    onClick={() => { setTransferReason(''); setTransferringCart(h); }}
                                                >
                                                    Transfer
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    disabled={resumingDraftUid === h.draft_uid}
                                                    className="bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]"
                                                    onClick={async () => {
                                                        if (cartLines.length > 0 && !window.confirm('Your active cart has items. Discard current active cart and resume this held cart?')) {
                                                            return;
                                                        }
                                                        setResumingDraftUid(h.draft_uid);
                                                        setHeldActionError(null);
                                                        try {
                                                            const res = await fetch(`/restaurant/pos/held-carts/${h.draft_uid}/resume`, {
                                                                method: 'POST',
                                                                headers: {
                                                                    'Content-Type': 'application/json',
                                                                    'Accept': 'application/json',
                                                                    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                                },
                                                            });
                                                            const data = await res.json();
                                                            if (!res.ok) {
                                                                setHeldActionError(data?.message ?? 'Unable to resume held cart.');
                                                                return;
                                                            }
                                                            const restoredLines: CartLine[] = (data.lines ?? [])
                                                                .map((l: any) => {
                                                                    const product = products.find((p) => p.id === l.product_id);
                                                                    if (!product) return null;
                                                                    return {
                                                                        line_id: l.line_id,
                                                                        product,
                                                                        variant_id: l.variant_id ?? null,
                                                                        variant_name: l.variant_name ?? null,
                                                                        unit_price_pence: l.unit_price_pence,
                                                                        quantity: l.quantity,
                                                                        modifiers: l.modifiers ?? [],
                                                                        notes: l.notes ?? '',
                                                                    };
                                                                })
                                                                .filter(Boolean);
                                                            setCartLines(restoredLines);
                                                            if (data.order_context) {
                                                                setOrderContext((prev) => ({
                                                                    ...prev,
                                                                    ...data.order_context,
                                                                    order_type: data.order_context?.order_type || prev.order_type || 'takeaway',
                                                                }));
                                                            }
                                                            draftVersionRef.current = data.version ?? 1;
                                                            setHeldCartsList((prev) => prev.filter((item) => item.draft_uid !== h.draft_uid));
                                                            setHeldCartsModalOpen(false);
                                                        } catch {
                                                            setHeldActionError('Network error while resuming held cart.');
                                                        } finally {
                                                            setResumingDraftUid(null);
                                                        }
                                                    }}
                                                >
                                                    {resumingDraftUid === h.draft_uid ? 'Resuming...' : 'Resume'}
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                            </div>
                        </div>

                        <div className="px-6 py-3 border-t flex justify-end shrink-0">
                            <Button type="button" variant="outline" onClick={() => setHeldCartsModalOpen(false)}>Close</Button>
                        </div>
                    </div>
                </div>
            )}

            {/* Transfer Held Cart Modal (R071 — Design C) */}
            {transferringCart && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-md rounded-2xl bg-background border p-6 space-y-4">
                        <div className="flex items-center justify-between">
                            <div>
                                <h2 className="font-bold text-base">Transfer Held Cart</h2>
                                <p className="text-xs text-muted-foreground font-mono">{transferringCart.hold_reference}</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" onClick={() => setTransferringCart(null)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="grid grid-cols-2 gap-3 text-center text-xs">
                            <div className="rounded-xl border p-3">
                                <div className="text-muted-foreground">Original terminal</div>
                                <div className="font-bold mt-1">{transferringCart.assigned_terminal_id || 'Counter 01'}</div>
                            </div>
                            <div className="rounded-xl border bg-[#D5E8B7]/40 dark:bg-[#1E3823]/40 p-3">
                                <div className="text-muted-foreground">Receiving terminal</div>
                                <div className="font-bold mt-1">{transferDestTerminal}</div>
                            </div>
                        </div>

                        <div className="space-y-3">
                            <div>
                                <label className="text-xs font-medium block mb-1">Select receiving terminal</label>
                                <Input value={transferDestTerminal} onChange={(e) => setTransferDestTerminal(e.target.value)} placeholder="e.g. COUNTER-02" />
                            </div>
                            <div>
                                <label className="text-xs font-medium block mb-1">Transfer reason</label>
                                <Input value={transferReason} onChange={(e) => setTransferReason(e.target.value)} placeholder="Explain why the cart is being transferred..." />
                            </div>
                        </div>

                        <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-3 space-y-1 text-xs">
                            <div className="flex justify-between"><span>Cart quantity</span><span className="font-semibold">{transferringCart.line_count} items</span></div>
                            <div className="flex justify-between"><span>Saved payable preview</span><span className="font-bold">{formatPence(transferringCart.subtotal_pence)}</span></div>
                            <div className="flex justify-between"><span>Payment status</span><span className="text-amber-700 dark:text-amber-300 font-semibold">Unpaid</span></div>
                        </div>

                        <div className="flex justify-end gap-2 pt-2 border-t">
                            <Button type="button" variant="outline" onClick={() => setTransferringCart(null)}>Cancel</Button>
                            <Button
                                type="button"
                                className="bg-[#24432B] text-white"
                                onClick={async () => {
                                    const res = await fetch(`/restaurant/pos/held-carts/${transferringCart.draft_uid}/transfer`, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                        },
                                        body: JSON.stringify({
                                            destination_terminal_id: transferDestTerminal,
                                            reason: transferReason,
                                        }),
                                    });
                                    if (res.ok) {
                                        setTransferringCart(null);
                                    } else {
                                        const err = await res.json();
                                        setHeldActionError(err?.message ?? 'Transfer failed.');
                                        setTransferringCart(null);
                                    }
                                }}
                            >
                                Confirm Transfer
                            </Button>
                        </div>
                    </div>
                </div>
            )}
            {/* Hold Recovery & Expiry Centre Modal (R072) */}
            {recoveryOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-5xl rounded-2xl bg-background border flex flex-col max-h-[90dvh] overflow-hidden">
                        <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between shrink-0">
                            <div>
                                <h2 className="font-bold text-lg">Hold Recovery &amp; Expiry Centre</h2>
                                <p className="text-xs text-white/75">{context.business_name} · {context.branch_name} · Historical snapshots only</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white hover:text-white hover:bg-white/10" onClick={() => setRecoveryOpen(false)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="px-6 py-2.5 border-b flex gap-2 shrink-0">
                            <button
                                type="button"
                                onClick={() => setRecoveryTab('queue')}
                                className={`px-3 py-1.5 rounded-lg text-xs font-medium ${recoveryTab === 'queue' ? 'bg-[#24432B] text-white' : 'bg-muted/50 text-muted-foreground'}`}
                            >
                                Recovery Queue ({recoveryItems.length})
                            </button>
                            <button
                                type="button"
                                onClick={() => setRecoveryTab('audits')}
                                className={`px-3 py-1.5 rounded-lg text-xs font-medium ${recoveryTab === 'audits' ? 'bg-[#24432B] text-white' : 'bg-muted/50 text-muted-foreground'}`}
                            >
                                Audit Log ({recoveryAudits.length})
                            </button>
                        </div>

                        <div className="p-6 overflow-y-auto flex-1 space-y-3">
                            {recoveryError && (
                                <div className="rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs text-rose-700">{recoveryError}</div>
                            )}

                            {recoveryLoading ? (
                                <div className="text-sm text-muted-foreground py-8 text-center">Loading recovery queue...</div>
                            ) : recoveryTab === 'queue' ? (
                                recoveryItems.length === 0 ? (
                                    <div className="text-sm text-muted-foreground py-8 text-center border rounded-xl">No held or expired drafts requiring recovery.</div>
                                ) : (
                                    recoveryItems.map((item) => (
                                        <div key={item.draft_uid} className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                            <div className="space-y-1 text-xs">
                                                <div className="flex items-center gap-2 flex-wrap">
                                                    <span className="font-mono font-bold text-sm">{item.hold_reference}</span>
                                                    <span className="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">{item.lease_state}</span>
                                                    <span className="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">{item.draft_expiry_state}</span>
                                                    <span className="px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300">{item.pricing_state}</span>
                                                </div>
                                                <div className="text-muted-foreground">
                                                    {item.line_count} lines · {formatPence(item.subtotal_pence)} · v{item.version} (fence #{item.fencing_token})
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    className="text-rose-600"
                                                    onClick={async () => {
                                                        const reason = window.prompt('Enter required discard reason:');
                                                        if (!reason?.trim()) return;
                                                        const res = await fetch(`/restaurant/pos/recovery/${item.draft_uid}/discard`, {
                                                            method: 'POST',
                                                            headers: {
                                                                'Content-Type': 'application/json',
                                                                'Accept': 'application/json',
                                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                            },
                                                            body: JSON.stringify({ reason_code: reason.trim() }),
                                                        });
                                                        if (res.ok) {
                                                            setRecoveryItems((prev) => prev.filter((x) => x.draft_uid !== item.draft_uid));
                                                        } else {
                                                            const err = await res.json();
                                                            setRecoveryError(err?.message ?? 'Discard failed.');
                                                        }
                                                    }}
                                                >
                                                    Discard
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    className="bg-[#24432B] text-white"
                                                    onClick={async () => {
                                                        if (cartLines.length > 0 && !window.confirm('Your active cart has items. Discard active cart and restore this hold?')) {
                                                            return;
                                                        }
                                                        const res = await fetch(`/restaurant/pos/recovery/${item.draft_uid}/restore`, {
                                                            method: 'POST',
                                                            headers: {
                                                                'Content-Type': 'application/json',
                                                                'Accept': 'application/json',
                                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                            },
                                                            body: JSON.stringify({
                                                                expected_version: item.version,
                                                                expected_lease_token: item.fencing_token,
                                                                reason_code: 'RECOVERY_RESTORE',
                                                            }),
                                                        });
                                                        const data = await res.json();
                                                        if (!res.ok) {
                                                            setRecoveryError(data?.message ?? 'Restore failed.');
                                                            return;
                                                        }
                                                        const restoredLines: CartLine[] = (data.lines ?? [])
                                                            .map((l: any) => {
                                                                const product = products.find((p) => p.id === l.product_id);
                                                                if (!product) return null;
                                                                return {
                                                                    line_id: l.line_id,
                                                                    product,
                                                                    variant_id: l.variant_id ?? null,
                                                                    variant_name: l.variant_name ?? null,
                                                                    unit_price_pence: l.unit_price_pence,
                                                                    quantity: l.quantity,
                                                                    modifiers: l.modifiers ?? [],
                                                                    notes: l.notes ?? '',
                                                                };
                                                            })
                                                            .filter(Boolean);
                                                        setCartLines(restoredLines);
                                                        if (data.order_context) {
                                                            setOrderContext((prev) => ({
                                                                ...prev,
                                                                ...data.order_context,
                                                                order_type: data.order_context?.order_type || prev.order_type || 'takeaway',
                                                            }));
                                                        }
                                                        draftVersionRef.current = data.version ?? 1;
                                                        setRecoveryOpen(false);
                                                    }}
                                                >
                                                    Restore
                                                </Button>
                                            </div>
                                        </div>
                                    ))
                                )
                            ) : (
                                recoveryAudits.length === 0 ? (
                                    <div className="text-sm text-muted-foreground py-8 text-center border rounded-xl">No recovery audit events recorded yet.</div>
                                ) : (
                                    recoveryAudits.map((a) => (
                                        <div key={a.id} className="rounded-xl border p-3 text-xs flex items-center justify-between">
                                            <div>
                                                <span className="font-semibold">{a.action}</span> · <span className="font-mono">{a.hold_draft_uid}</span> · {a.reason_code ?? '—'}
                                            </div>
                                            <div className="text-muted-foreground">v{a.before_version ?? '?'} → v{a.after_version ?? '?'}</div>
                                        </div>
                                    ))
                                )
                            )}
                        </div>

                        <div className="px-6 py-3 border-t flex justify-end shrink-0">
                            <Button type="button" variant="outline" onClick={() => setRecoveryOpen(false)}>Close</Button>
                        </div>
                    </div>
                </div>
            )}
            {/* Reprice Held Cart Modal (R073) */}
            {repricingData && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-2xl rounded-2xl bg-background border flex flex-col max-h-[90dvh] overflow-hidden">
                        <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between shrink-0">
                            <div>
                                <h2 className="font-bold text-lg">Reprice Held Cart</h2>
                                <p className="text-xs text-white/75 font-mono">{repricingData.hold_reference} · v{repricingData.base_hold_version}</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white hover:text-white hover:bg-white/10" onClick={() => setRepricingData(null)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="p-6 overflow-y-auto flex-1 space-y-4 text-sm">
                            <div className="grid grid-cols-3 gap-3">
                                <div className="rounded-xl border p-3 bg-[#F9F6F1] dark:bg-[#171F16]">
                                    <div className="text-xs text-muted-foreground">Saved Total</div>
                                    <div className="text-lg font-bold">{formatPence(repricingData.saved_total_pence)}</div>
                                </div>
                                <div className="rounded-xl border p-3 bg-[#F9F6F1] dark:bg-[#171F16]">
                                    <div className="text-xs text-muted-foreground">Repriced Total</div>
                                    <div className="text-lg font-bold text-[#24432B] dark:text-[#CADFA4]">{formatPence(repricingData.repriced_total_pence)}</div>
                                </div>
                                <div className="rounded-xl border p-3 bg-[#F9F6F1] dark:bg-[#171F16]">
                                    <div className="text-xs text-muted-foreground">Delta</div>
                                    <div className="text-lg font-bold">{repricingData.delta_pence >= 0 ? `+${formatPence(repricingData.delta_pence)}` : `–${formatPence(Math.abs(repricingData.delta_pence))}`}</div>
                                </div>
                            </div>

                            <div className="space-y-2">
                                {(repricingData.line_diffs ?? []).map((d: any) => (
                                    <div key={d.line_id} className="rounded-xl border p-3 flex items-center justify-between text-xs">
                                        <div>
                                            <div className="font-semibold">{d.product_name}{d.variant_name ? ` — ${d.variant_name}` : ''} (×{d.quantity})</div>
                                            <div className="text-muted-foreground">
                                                Saved: {formatPence(d.saved_unit_pence)} · Current: {d.current_unit_pence !== null ? formatPence(d.current_unit_pence) : 'Unresolved'}
                                            </div>
                                        </div>
                                        <span className={`px-2 py-0.5 rounded-full font-medium ${d.status === 'OK' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}`}>
                                            {d.status}
                                        </span>
                                    </div>
                                ))}
                            </div>

                            {repriceError && (
                                <div className="rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs text-rose-700">{repriceError}</div>
                            )}
                        </div>

                        <div className="px-6 py-3 border-t flex justify-end gap-2 shrink-0">
                            <Button type="button" variant="outline" onClick={() => setRepricingData(null)}>Keep Held</Button>
                            <Button
                                type="button"
                                disabled={repriceConfirming || repricingData.blockers_count > 0}
                                className="bg-[#24432B] text-white"
                                onClick={async () => {
                                    setRepriceConfirming(true);
                                    setRepriceError(null);
                                    try {
                                        const res = await fetch(`/restaurant/pos/held-carts/${repricingData.draft_uid}/reprice-confirm`, {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                            },
                                            body: JSON.stringify({
                                                evaluation_ulid: repricingData.evaluation_ulid,
                                                expected_version: repricingData.base_hold_version,
                                                expected_lease_token: repricingData.fencing_token,
                                            }),
                                        });
                                        const data = await res.json();
                                        if (!res.ok) {
                                            setRepriceError(data?.message ?? 'Confirm reprice failed.');
                                            return;
                                        }
                                        setRepricingData(null);
                                    } finally {
                                        setRepriceConfirming(false);
                                    }
                                }}
                            >
                                {repriceConfirming ? 'Confirming...' : 'Confirm Repriced Cart'}
                            </Button>
                        </div>
                    </div>
                </div>
            )}
            {/* Held Cart Details / Lifecycle Inspector Modal (R074.1) */}
            {inspectingHeldCart && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-lg rounded-2xl bg-background border overflow-hidden">
                        <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between">
                            <div>
                                <h2 className="font-bold text-base">Held Cart Lifecycle Details</h2>
                                <p className="text-xs text-white/75 font-mono">{inspectingHeldCart.hold_reference}</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white hover:text-white hover:bg-white/10" onClick={() => setInspectingHeldCart(null)}><X className="h-4 w-4" /></Button>
                        </div>
                        <div className="p-6 space-y-3 text-xs">
                            <div className="grid grid-cols-2 gap-2">
                                <div className="rounded-xl border p-2.5"><span className="text-muted-foreground block">Order Status</span><strong>HELD_DRAFT</strong></div>
                                <div className="rounded-xl border p-2.5"><span className="text-muted-foreground block">Payment Status</span><strong>UNPAID</strong></div>
                                <div className="rounded-xl border p-2.5"><span className="text-muted-foreground block">Fulfilment Status</span><strong>NOT_STARTED</strong></div>
                                <div className="rounded-xl border p-2.5"><span className="text-muted-foreground block">Sync Status</span><strong>SYNCED</strong></div>
                            </div>
                            <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-3 space-y-1">
                                <div><strong>Draft UID:</strong> <span className="font-mono">{inspectingHeldCart.draft_uid}</span></div>
                                <div><strong>Saved Subtotal:</strong> {formatPence(inspectingHeldCart.subtotal_pence)} (HISTORICAL_SNAPSHOT_ONLY)</div>
                                <div><strong>Hold Reason:</strong> {inspectingHeldCart.hold_reason || '—'}</div>
                            </div>
                            <div className="flex justify-end pt-2">
                                <Button type="button" variant="outline" onClick={() => setInspectingHeldCart(null)}>Close</Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
            {/* Order Numbering & Receipt Identity Modal (R075) */}
            {orderNumOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-lg rounded-2xl bg-background border overflow-hidden">
                        <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between">
                            <div>
                                <h2 className="font-bold text-base">Order Numbering &amp; Receipt Identity</h2>
                                <p className="text-xs text-white/75">{context.business_name} · {context.branch_name} · Europe/London</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white hover:text-white hover:bg-white/10" onClick={() => setOrderNumOpen(false)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="p-6 space-y-4 text-xs">
                            <div className="flex items-center justify-between">
                                <span className="text-muted-foreground">Non-live development sequence allocator</span>
                                <Button
                                    type="button"
                                    size="sm"
                                    disabled={orderNumLoading}
                                    className="bg-[#24432B] text-white"
                                    onClick={async () => {
                                        setOrderNumLoading(true);
                                        try {
                                            const res = await fetch('/restaurant/pos/order-numbering/allocate', {
                                                method: 'POST',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                },
                                                body: JSON.stringify({
                                                    operation_ulid: `op_${Date.now()}`,
                                                    device_id: 'POS-01',
                                                }),
                                            });
                                            if (res.ok) {
                                                setAllocatedOrder(await res.json());
                                            }
                                        } finally {
                                            setOrderNumLoading(false);
                                        }
                                    }}
                                >
                                    {orderNumLoading ? 'Allocating...' : 'Allocate Order #'}
                                </Button>
                            </div>

                            {allocatedOrder && (
                                <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-4 space-y-2">
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Order Number</span>
                                        <span className="font-mono font-bold text-sm text-[#24432B] dark:text-[#CADFA4]">{allocatedOrder.order_number}</span>
                                    </div>
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Order ULID</span>
                                        <span className="font-mono">{allocatedOrder.order_ulid}</span>
                                    </div>
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Business Date</span>
                                        <span>{allocatedOrder.business_date}</span>
                                    </div>
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Status</span>
                                        <span className="font-semibold">{allocatedOrder.status}</span>
                                    </div>
                                    {allocatedOrder.reprint_count !== undefined && (
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">Reprint Previews</span>
                                            <span>{allocatedOrder.reprint_count}</span>
                                        </div>
                                    )}
                                    <div className="pt-2 border-t flex justify-end gap-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={async () => {
                                                const res = await fetch(`/restaurant/pos/order-numbering/${allocatedOrder.order_ulid}/reprint-preview`, {
                                                    method: 'POST',
                                                    headers: {
                                                        'Content-Type': 'application/json',
                                                        'Accept': 'application/json',
                                                        'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                    },
                                                });
                                                if (res.ok) {
                                                    const data = await res.json();
                                                    setAllocatedOrder((prev: any) => ({ ...prev, reprint_count: data.reprint_count, status: data.status }));
                                                }
                                            }}
                                        >
                                            Reprint Preview (Non-Live)
                                        </Button>
                                    </div>
                                </div>
                            )}

                            <div className="flex justify-end pt-2 border-t">
                                <Button type="button" variant="outline" onClick={() => setOrderNumOpen(false)}>Close</Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
            {/* Order Acceptance Gate Modal (R076) */}
            {acceptGateOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-2xl rounded-2xl bg-background border overflow-hidden">
                        <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between">
                            <div>
                                <h2 className="font-bold text-base">Order Acceptance Gate</h2>
                                <p className="text-xs text-white/75">Option B Dev Gate · Payment &amp; Kitchen Gates Closed</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white hover:text-white hover:bg-white/10" onClick={() => setAcceptGateOpen(false)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="p-6 space-y-4 text-xs">
                            <div className="rounded-xl border bg-amber-50 dark:bg-amber-950/30 p-3 space-y-1 text-amber-900 dark:text-amber-200">
                                <div className="font-bold">Gate Checklist (Isolated Dev Mode)</div>
                                <div>Payment Gate: <strong>CLOSED</strong> (no live payment)</div>
                                <div>Kitchen Gate: <strong>CLOSED</strong> (no KDS dispatch)</div>
                                <div>Live Checkout: <strong>BLOCKED</strong></div>
                            </div>

                            {acceptedOrderResult && (
                                <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-4 space-y-1.5">
                                    <div className="flex justify-between"><span>Status</span><span className="font-bold text-emerald-700 dark:text-emerald-400">{acceptedOrderResult.status}</span></div>
                                    <div className="flex justify-between"><span>Order Number</span><span className="font-mono font-bold">{acceptedOrderResult.order_number}</span></div>
                                    <div className="flex justify-between"><span>Order ULID</span><span className="font-mono">{acceptedOrderResult.order_ulid}</span></div>
                                    <div className="flex justify-between"><span>Outbox Event</span><span className="font-mono">{acceptedOrderResult.outbox_event}</span></div>
                                    <div className="flex justify-between"><span>Snapshot Hash</span><span className="font-mono truncate max-w-[200px]">{acceptedOrderResult.snapshot_hash}</span></div>
                                </div>
                            )}

                            <div className="flex flex-wrap justify-end gap-2 pt-2 border-t">
                                <Button type="button" variant="outline" onClick={() => setAcceptGateOpen(false)}>Close</Button>
                                {acceptedOrderResult && (
                                    <>
                                        <Button type="button" variant="outline" onClick={() => { setCashCheckoutResult(null); setCashCheckoutError(null); setCashCheckoutOpen(true); }}>
                                            Cash Checkout (Dev)
                                        </Button>
                                        <Button type="button" variant="outline" onClick={() => { setTenderAttemptResult(null); setTendersOpen(true); }}>
                                            Record Tender (Dev)
                                        </Button>
                                        <Button type="button" variant="outline" onClick={() => { setModResult(null); setModModalOpen(true); }}>
                                            Amend / Void
                                        </Button>
                                    </>
                                )}
                                <Button
                                    type="button"
                                    disabled={acceptLoading}
                                    className="bg-[#24432B] text-white"
                                    onClick={async () => {
                                        setAcceptLoading(true);
                                        try {
                                            const res = await fetch('/restaurant/pos/orders/accept', {
                                                method: 'POST',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                },
                                                body: JSON.stringify({
                                                    request_key: `acc_${Date.now()}`,
                                                    draft_uid: draftUidRef.current ?? draftCart?.draft_uid ?? null,
                                                    expected_version: draftVersionRef.current,
                                                    live_checkout_requested: false,
                                                }),
                                            });
                                            if (res.ok) {
                                                setAcceptedOrderResult(await res.json());
                                            }
                                        } finally {
                                            setAcceptLoading(false);
                                        }
                                    }}
                                >
                                    {acceptLoading ? 'Accepting...' : 'Accept Order (Dev Gate)'}
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
            {/* Order Changes & Voids Modal (R077) */}
            {modModalOpen && acceptedOrderResult && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-lg rounded-2xl bg-background border overflow-hidden">
                        <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between">
                            <div>
                                <h2 className="font-bold text-base">Order Changes &amp; Voids</h2>
                                <p className="text-xs text-white/75 font-mono">{acceptedOrderResult.order_number} · {acceptedOrderResult.order_ulid}</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white hover:text-white hover:bg-white/10" onClick={() => setModModalOpen(false)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="p-6 space-y-4 text-xs">
                            <div className="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    onClick={() => setModTier('amendment')}
                                    className={`rounded-xl border py-2 font-semibold ${modTier === 'amendment' ? 'bg-[#24432B] text-white' : 'bg-muted/40'}`}
                                >
                                    Accepted Amendment
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setModTier('reversal')}
                                    className={`rounded-xl border py-2 font-semibold ${modTier === 'reversal' ? 'bg-rose-700 text-white' : 'bg-muted/40'}`}
                                >
                                    Posted Reversal / Void
                                </button>
                            </div>

                            <div className="space-y-3">
                                <div>
                                    <label className="font-medium block mb-1">{modTier === 'amendment' ? 'Delta (pence)' : 'Reversed amount (pence)'}</label>
                                    <Input type="number" value={modDeltaPence} onChange={(e) => setModDeltaPence(e.target.value)} />
                                </div>
                                <div>
                                    <label className="font-medium block mb-1">Reason code</label>
                                    <Input value={modReasonCode} onChange={(e) => setModReasonCode(e.target.value)} />
                                </div>
                                <div>
                                    <label className="font-medium block mb-1">Reason note {modTier === 'reversal' ? '(required)' : '(optional)'}</label>
                                    <Input value={modReasonNote} onChange={(e) => setModReasonNote(e.target.value)} placeholder="Explain amendment or void..." />
                                </div>
                            </div>

                            {modResult && (
                                <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-3 space-y-1">
                                    <div><strong>Status:</strong> {modResult.status}</div>
                                    <div><strong>Outbox Event:</strong> <span className="font-mono">{modResult.outbox_event}</span></div>
                                </div>
                            )}

                            <div className="flex justify-end gap-2 pt-2 border-t">
                                <Button type="button" variant="outline" onClick={() => setModModalOpen(false)}>Close</Button>
                                <Button
                                    type="button"
                                    disabled={modTier === 'reversal' && !modReasonNote.trim()}
                                    className={modTier === 'reversal' ? 'bg-rose-700 text-white' : 'bg-[#24432B] text-white'}
                                    onClick={async () => {
                                        const url = modTier === 'amendment'
                                            ? `/restaurant/pos/orders/${acceptedOrderResult.order_ulid}/amendments`
                                            : `/restaurant/pos/orders/${acceptedOrderResult.order_ulid}/reversals`;
                                        const body = modTier === 'amendment'
                                            ? {
                                                operation_ulid: `op_amd_${Date.now()}`,
                                                delta_pence: Number(modDeltaPence) || 0,
                                                reason_code: modReasonCode,
                                                reason_note: modReasonNote,
                                            }
                                            : {
                                                operation_ulid: `op_rev_${Date.now()}`,
                                                reversed_pence: Math.max(0, Number(modDeltaPence) || 0),
                                                reason_code: modReasonCode,
                                                reason_note: modReasonNote.trim(),
                                            };
                                        const res = await fetch(url, {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                            },
                                            body: JSON.stringify(body),
                                        });
                                        if (res.ok) {
                                            setModResult(await res.json());
                                        }
                                    }}
                                >
                                    {modTier === 'amendment' ? 'Submit Amendment' : 'Submit Reversal'}
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
            {/* Keyboard Shortcuts Help Modal (R078) */}
            {shortcutsOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-label="Keyboard Shortcuts">
                    <div className="w-full max-w-md rounded-2xl bg-background border p-6 space-y-4">
                        <div className="flex items-center justify-between">
                            <h2 className="font-bold text-base">Keyboard Shortcuts</h2>
                            <Button type="button" variant="ghost" size="icon" onClick={() => setShortcutsOpen(false)}><X className="h-4 w-4" /></Button>
                        </div>
                        <div className="space-y-2 text-xs">
                            <div className="flex justify-between py-1 border-b"><span>Focus Search</span><kbd className="font-mono font-semibold">F2</kbd></div>
                            <div className="flex justify-between py-1 border-b"><span>Barcode Scan</span><kbd className="font-mono font-semibold">F3</kbd></div>
                            <div className="flex justify-between py-1 border-b"><span>Favourites</span><kbd className="font-mono font-semibold">F4</kbd></div>
                            <div className="flex justify-between py-1 border-b"><span>Held Drafts</span><kbd className="font-mono font-semibold">F6</kbd></div>
                            <div className="flex justify-between py-1 border-b"><span>Clear Search / Close</span><kbd className="font-mono font-semibold">Esc</kbd></div>
                            <div className="flex justify-between py-1"><span>This Help</span><kbd className="font-mono font-semibold">?</kbd></div>
                        </div>
                        <div className="flex justify-end">
                            <Button type="button" variant="outline" onClick={() => setShortcutsOpen(false)}>Close</Button>
                        </div>
                    </div>
                </div>
            )}
            {/* Tender Model & Payment Attempts Modal (R079) */}
            {tendersOpen && acceptedOrderResult && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-label="Tender Model">
                    <div className="w-full max-w-lg rounded-2xl bg-background border overflow-hidden">
                        <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between">
                            <div>
                                <h2 className="font-bold text-base">Tender Model &amp; Payment Attempts</h2>
                                <p className="text-xs text-white/75 font-mono">{acceptedOrderResult.order_number} · Sandbox / Dev Gate</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white hover:text-white hover:bg-white/10" onClick={() => setTendersOpen(false)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="p-6 space-y-4 text-xs">
                            <div className="grid grid-cols-3 sm:grid-cols-5 gap-1.5">
                                {(['CASH', 'CARD', 'ONLINE', 'VOUCHER', 'STORE_CREDIT'] as const).map((code) => (
                                    <button
                                        key={code}
                                        type="button"
                                        onClick={() => setTenderCode(code)}
                                        className={`rounded-lg border py-2 px-1 font-semibold text-[11px] ${tenderCode === code ? 'bg-[#24432B] text-white' : 'bg-muted/40'}`}
                                    >
                                        {code}
                                    </button>
                                ))}
                            </div>

                            <div>
                                <label className="font-medium block mb-1">Amount (pence)</label>
                                <Input type="number" min="1" value={tenderAmountPence} onChange={(e) => setTenderAmountPence(e.target.value)} />
                            </div>

                            {tenderAttemptResult && (
                                <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-3 space-y-1">
                                    <div><strong>Attempt ULID:</strong> <span className="font-mono">{tenderAttemptResult.attempt_ulid}</span></div>
                                    <div><strong>Status:</strong> <span className="font-bold text-emerald-700 dark:text-emerald-400">{tenderAttemptResult.status}</span></div>
                                    <div><strong>Amount:</strong> {formatPence(tenderAttemptResult.amount_pence)}</div>
                                </div>
                            )}

                            <div className="flex justify-end gap-2 pt-2 border-t">
                                <Button type="button" variant="outline" onClick={() => setTendersOpen(false)}>Close</Button>
                                <Button
                                    type="button"
                                    className="bg-[#24432B] text-white"
                                    onClick={async () => {
                                        const res = await fetch(`/restaurant/pos/orders/${acceptedOrderResult.order_ulid}/payment-attempts`, {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                            },
                                            body: JSON.stringify({
                                                tender_code: tenderCode,
                                                attempt_key: `att_${Date.now()}`,
                                                amount_pence: Math.max(1, Number(tenderAmountPence) || 1),
                                                live_capture_requested: false,
                                            }),
                                        });
                                        if (res.ok) {
                                            setTenderAttemptResult(await res.json());
                                        }
                                    }}
                                >
                                    Record Attempt (Dev)
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
            {/* Cash Shifts Modal (R080) */}
            {cashShiftOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-label="Cash Shifts">
                    <div className="w-full max-w-lg rounded-2xl bg-background border overflow-hidden">
                        <div className="px-6 py-4 bg-[#1E3823] text-white flex items-center justify-between">
                            <div>
                                <h2 className="font-bold text-base">Cash Shifts</h2>
                                <p className="text-xs text-white/75">{context.business_name} · {context.branch_name} · REG-01</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white hover:text-white hover:bg-white/10" onClick={() => setCashShiftOpen(false)}><X className="h-4 w-4" /></Button>
                        </div>

                        <div className="p-6 space-y-4 text-xs">
                            {shiftError && (
                                <div className="rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-rose-700">{shiftError}</div>
                            )}

                            {!currentShift || currentShift.status === 'CLOSED' ? (
                                <div className="space-y-3">
                                    <div className="text-muted-foreground">No active shift open on REG-01.</div>
                                    <div>
                                        <label className="font-medium block mb-1">Opening float (pence)</label>
                                        <Input type="number" min="0" value={shiftFloatPence} onChange={(e) => setShiftFloatPence(e.target.value)} />
                                    </div>
                                    <Button
                                        type="button"
                                        className="w-full bg-[#24432B] text-white"
                                        onClick={async () => {
                                            setShiftError(null);
                                            const res = await fetch('/restaurant/pos/cash-shifts/open', {
                                                method: 'POST',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                },
                                                body: JSON.stringify({
                                                    register_id: 'REG-01',
                                                    opening_float_pence: Math.max(0, Number(shiftFloatPence) || 0),
                                                    operation_ulid: `op_shf_${Date.now()}`,
                                                }),
                                            });
                                            const data = await res.json();
                                            if (!res.ok) {
                                                setShiftError(data?.message ?? 'Unable to open shift.');
                                                return;
                                            }
                                            setCurrentShift(data.shift);
                                        }}
                                    >
                                        Open Shift
                                    </Button>
                                </div>
                            ) : (
                                <div className="space-y-3">
                                    <div className="rounded-xl border bg-[#F9F6F1] dark:bg-[#171F16] p-4 space-y-1.5">
                                        <div className="flex justify-between"><span>Shift ULID</span><span className="font-mono">{currentShift.shift_ulid}</span></div>
                                        <div className="flex justify-between"><span>Status</span><span className="font-bold text-emerald-700 dark:text-emerald-400">{currentShift.status} (v{currentShift.shift_version})</span></div>
                                        <div className="flex justify-between"><span>Opening Float</span><span className="font-bold">{formatPence(currentShift.opening_float_pence)}</span></div>
                                        <div className="flex justify-between"><span>Expected Cash</span><span className="font-bold">{formatPence(currentShift.expected_cash_pence)}</span></div>
                                    </div>

                                    {currentShift.status === 'OPEN' && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="w-full"
                                            onClick={async () => {
                                                const res = await fetch(`/restaurant/pos/cash-shifts/${currentShift.shift_ulid}/lock`, {
                                                    method: 'POST',
                                                    headers: {
                                                        'Content-Type': 'application/json',
                                                        'Accept': 'application/json',
                                                        'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                    },
                                                });
                                                if (res.ok) {
                                                    const data = await res.json();
                                                    setCurrentShift(data.shift);
                                                }
                                            }}
                                        >
                                            Lock Shift for Count
                                        </Button>
                                    )}

                                    <div>
                                        <label className="font-medium block mb-1">Counted cash (pence)</label>
                                        <Input type="number" min="0" value={shiftCountedPence} onChange={(e) => setShiftCountedPence(e.target.value)} />
                                    </div>
                                    <Button
                                        type="button"
                                        className="w-full bg-[#24432B] text-white"
                                        onClick={async () => {
                                            const res = await fetch(`/restaurant/pos/cash-shifts/${currentShift.shift_ulid}/close`, {
                                                method: 'POST',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                                },
                                                body: JSON.stringify({
                                                    counted_cash_pence: Math.max(0, Number(shiftCountedPence) || 0),
                                                }),
                                            });
                                            if (res.ok) {
                                                const data = await res.json();
                                                setCurrentShift(data.shift);
                                            }
                                        }}
                                    >
                                        Close Shift
                                    </Button>
                                </div>
                            )}

                            <div className="flex justify-end pt-2 border-t">
                                <Button type="button" variant="outline" onClick={() => setCashShiftOpen(false)}>Close</Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {cashCheckoutOpen && acceptedOrderResult && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-md rounded-2xl border bg-background shadow-2xl overflow-hidden">
                        <div className="bg-[#183A26] px-6 py-4 text-white flex items-center justify-between">
                            <div>
                                <h2 className="text-lg font-bold">Cash Checkout (Dev)</h2>
                                <p className="text-xs text-white/75">{acceptedOrderResult.order_number} · R081</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white" onClick={() => setCashCheckoutOpen(false)}>
                                <X className="h-4 w-4" />
                            </Button>
                        </div>
                        <div className="p-5 space-y-4">
                            <div className="space-y-1.5">
                                <label className="text-xs font-medium">Payable (pence)</label>
                                <Input
                                    type="number"
                                    min={1}
                                    value={cashCheckoutPayablePence}
                                    onChange={(e) => setCashCheckoutPayablePence(e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <label className="text-xs font-medium">Tendered (pence)</label>
                                <Input
                                    type="number"
                                    min={1}
                                    value={cashCheckoutTenderedPence}
                                    onChange={(e) => setCashCheckoutTenderedPence(e.target.value)}
                                />
                            </div>
                            {cashCheckoutError && (
                                <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                                    {cashCheckoutError}
                                </div>
                            )}
                            {cashCheckoutResult && (
                                <div className="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs space-y-1">
                                    <div><strong>Change:</strong> £{((cashCheckoutResult.change_pence ?? 0) / 100).toFixed(2)}</div>
                                    <div><strong>Expected Cash:</strong> £{((cashCheckoutResult.expected_cash_pence ?? 0) / 100).toFixed(2)}</div>
                                    <div><strong>Attempt ULID:</strong> {cashCheckoutResult.attempt_ulid}</div>
                                    <div><strong>Outbox Event:</strong> {cashCheckoutResult.outbox_event}</div>
                                </div>
                            )}
                            <div className="flex justify-end gap-2 pt-2 border-t">
                                <Button type="button" variant="outline" onClick={() => setCashCheckoutOpen(false)}>Close</Button>
                                <Button
                                    type="button"
                                    onClick={async () => {
                                        setCashCheckoutError(null);
                                        try {
                                            const res = await fetch(`/restaurant/pos/orders/${acceptedOrderResult.order_ulid}/cash-checkout`, {
                                                method: 'POST',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '',
                                                },
                                                body: JSON.stringify({
                                                    payable_pence: Number(cashCheckoutPayablePence),
                                                    tendered_pence: Number(cashCheckoutTenderedPence),
                                                    checkout_key: `chk-${Date.now()}`,
                                                }),
                                            });
                                            const data = await res.json();
                                            if (!res.ok) {
                                                setCashCheckoutError(data.message || 'Cash checkout failed');
                                            } else {
                                                setCashCheckoutResult(data);
                                            }
                                        } catch (err: any) {
                                            setCashCheckoutError(err?.message || 'Cash checkout request failed');
                                        }
                                    }}
                                >
                                    Complete Cash Checkout
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {cardDiscoveryOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-4xl max-h-[90dvh] overflow-y-auto rounded-2xl border bg-[#FAF8F3] dark:bg-[#0D120E] shadow-2xl">
                        <div className="bg-[#1E3823] px-6 py-4 text-white flex items-center justify-between">
                            <div>
                                <h2 className="text-lg font-bold">Card Provider Discovery (R082)</h2>
                                <p className="text-xs text-[#CADFA4]">
                                    Isolated Sandbox Discovery · Production remains BLOCKED (B01–B16, A01–A08, E09 pending)
                                </p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white" onClick={() => setCardDiscoveryOpen(false)}>
                                <X className="h-4 w-4" />
                            </Button>
                        </div>

                        <div className="p-6 space-y-5">
                            {cardDiscoveryError && (
                                <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                                    {cardDiscoveryError}
                                </div>
                            )}

                            {cardDiscoveryGate && (
                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3">
                                        <div className="text-[11px] uppercase tracking-wide text-muted-foreground">Gate Status</div>
                                        <div className="text-sm font-bold mt-1">{cardDiscoveryGate.gate_status}</div>
                                    </div>
                                    <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3">
                                        <div className="text-[11px] uppercase tracking-wide text-muted-foreground">Live Capture</div>
                                        <div className="text-sm font-bold mt-1 text-red-600">
                                            {cardDiscoveryGate.live_capture_permitted ? 'PERMITTED' : 'BLOCKED (Dev Only)'}
                                        </div>
                                    </div>
                                    <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3">
                                        <div className="text-[11px] uppercase tracking-wide text-muted-foreground">Profile Version</div>
                                        <div className="text-sm font-bold mt-1">v{cardDiscoveryProfile?.profile_version ?? 1}</div>
                                    </div>
                                </div>
                            )}

                            {cardDiscoveryProfile && (
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div className="space-y-1.5">
                                        <label className="text-xs font-medium">Provider Code</label>
                                        <Input
                                            value={cardDiscoveryProfile.provider_code || ''}
                                            onChange={(e) => setCardDiscoveryProfile({ ...cardDiscoveryProfile, provider_code: e.target.value })}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <label className="text-xs font-medium">Merchant Status</label>
                                        <Input
                                            value={cardDiscoveryProfile.merchant_status || ''}
                                            onChange={(e) => setCardDiscoveryProfile({ ...cardDiscoveryProfile, merchant_status: e.target.value })}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <label className="text-xs font-medium">Terminal Model</label>
                                        <Input
                                            value={cardDiscoveryProfile.terminal_model || ''}
                                            onChange={(e) => setCardDiscoveryProfile({ ...cardDiscoveryProfile, terminal_model: e.target.value })}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <label className="text-xs font-medium">SDK / Adapter Version</label>
                                        <Input
                                            value={cardDiscoveryProfile.sdk_version || ''}
                                            onChange={(e) => setCardDiscoveryProfile({ ...cardDiscoveryProfile, sdk_version: e.target.value })}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <label className="text-xs font-medium">Offline Capability</label>
                                        <Input
                                            value={cardDiscoveryProfile.offline_capability || ''}
                                            onChange={(e) => setCardDiscoveryProfile({ ...cardDiscoveryProfile, offline_capability: e.target.value })}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <label className="text-xs font-medium">Evidence Reference (No PAN/CVV/Secrets)</label>
                                        <Input
                                            value={cardDiscoveryProfile.evidence_ref || ''}
                                            onChange={(e) => setCardDiscoveryProfile({ ...cardDiscoveryProfile, evidence_ref: e.target.value })}
                                        />
                                    </div>
                                </div>
                            )}

                            {cardDiscoveryAudits.length > 0 && (
                                <div className="space-y-2">
                                    <div className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Discovery Audit History</div>
                                    <div className="max-h-40 overflow-y-auto rounded-xl border bg-white dark:bg-[#171F16] divide-y text-xs">
                                        {cardDiscoveryAudits.map((audit: any) => (
                                            <div key={audit.ulid} className="px-3 py-2 flex items-center justify-between gap-2">
                                                <span className="font-medium">{audit.event_type}</span>
                                                <span className="text-muted-foreground">v{audit.from_version ?? '-'} → v{audit.to_version ?? '-'}</span>
                                                <span>{audit.gate_status}</span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            <div className="flex justify-end gap-2 pt-3 border-t">
                                <Button type="button" variant="outline" onClick={() => setCardDiscoveryOpen(false)}>Close</Button>
                                {cardDiscoveryProfile && (
                                    <Button
                                        type="button"
                                        disabled={cardDiscoverySaving}
                                        onClick={async () => {
                                            setCardDiscoverySaving(true);
                                            setCardDiscoveryError(null);
                                            try {
                                                const res = await fetch(`/restaurant/pos/payments/card-discovery/${cardDiscoveryProfile.ulid}`, {
                                                    method: 'PUT',
                                                    headers: {
                                                        'Content-Type': 'application/json',
                                                        'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '',
                                                    },
                                                    body: JSON.stringify({
                                                        ...cardDiscoveryProfile,
                                                        operation_ulid: `op-${Date.now()}`,
                                                    }),
                                                });
                                                const data = await res.json();
                                                if (!res.ok) {
                                                    setCardDiscoveryError(data.message || 'Failed to update discovery profile.');
                                                } else {
                                                    setCardDiscoveryProfile(data.profile);
                                                    setCardDiscoveryGate(data.gate);
                                                    const refreshRes = await fetch('/restaurant/pos/payments/card-discovery');
                                                    if (refreshRes.ok) {
                                                        const refreshed = await refreshRes.json();
                                                        setCardDiscoveryAudits(refreshed.audits ?? []);
                                                    }
                                                }
                                            } catch (err: any) {
                                                setCardDiscoveryError(err?.message || 'Discovery save failed.');
                                            } finally {
                                                setCardDiscoverySaving(false);
                                            }
                                        }}
                                    >
                                        {cardDiscoverySaving ? 'Saving...' : 'Save Discovery Profile'}
                                    </Button>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {offlineCashOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-4xl max-h-[90dvh] overflow-y-auto rounded-2xl border bg-[#FAF8F3] dark:bg-[#0D120E] shadow-2xl">
                        <div className="bg-[#1E3823] px-6 py-4 text-white flex items-center justify-between">
                            <div>
                                <h2 className="text-lg font-bold">Offline Cash Fallback (R084)</h2>
                                <p className="text-xs text-[#CADFA4]">
                                    Bounded Allowance · Manual Offline Kitchen Ticket · Fail-Closed Storage Guard
                                </p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white" onClick={() => setOfflineCashOpen(false)}>
                                <X className="h-4 w-4" />
                            </Button>
                        </div>

                        <div className="p-6 space-y-5">
                            {offlineCashError && (
                                <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                                    {offlineCashError}
                                </div>
                            )}

                            {offlineCashAllowance && (
                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3">
                                        <div className="text-[11px] uppercase tracking-wide text-muted-foreground">Remaining Allowance</div>
                                        <div className="text-sm font-bold mt-1">£{(offlineCashAllowance.remaining_pence / 100).toFixed(2)}</div>
                                    </div>
                                    <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3">
                                        <div className="text-[11px] uppercase tracking-wide text-muted-foreground">Used Allowance</div>
                                        <div className="text-sm font-bold mt-1">£{(offlineCashAllowance.used_pence / 100).toFixed(2)}</div>
                                    </div>
                                    <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3">
                                        <div className="text-[11px] uppercase tracking-wide text-muted-foreground">Device Status</div>
                                        <div className="text-sm font-bold mt-1">{offlineCashAllowance.revoked ? 'REVOKED' : 'ACTIVE (ISOLATED_NO_SHARED_LEASE)'}</div>
                                    </div>
                                </div>
                            )}

                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                <div className="space-y-1.5">
                                    <label className="text-xs font-medium">Payable (pence)</label>
                                    <Input
                                        type="number"
                                        min={1}
                                        value={offlineCashPayablePence}
                                        onChange={(e) => setOfflineCashPayablePence(e.target.value)}
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <label className="text-xs font-medium">Tendered (pence)</label>
                                    <Input
                                        type="number"
                                        min={1}
                                        value={offlineCashTenderedPence}
                                        onChange={(e) => setOfflineCashTenderedPence(e.target.value)}
                                    />
                                </div>
                                <Button
                                    type="button"
                                    onClick={async () => {
                                        setOfflineCashError(null);
                                        const res = await fetch('/restaurant/pos/payments/offline-cash/journal', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '',
                                            },
                                            body: JSON.stringify({
                                                payable_pence: Number(offlineCashPayablePence),
                                                tendered_pence: Number(offlineCashTenderedPence),
                                                storage_healthy: true,
                                            }),
                                        });
                                        const data = await res.json();
                                        if (!res.ok) {
                                            setOfflineCashError(data.message || 'Failed to record offline cash journal.');
                                        } else {
                                            const qRes = await fetch('/restaurant/pos/payments/offline-cash/queue');
                                            if (qRes.ok) {
                                                const qData = await qRes.json();
                                                setOfflineCashAllowance(qData.allowance ?? null);
                                                setOfflineCashJournals(qData.journals ?? []);
                                            }
                                        }
                                    }}
                                >
                                    Record Offline Cash
                                </Button>
                            </div>

                            {offlineCashJournals.length > 0 && (
                                <div className="space-y-2">
                                    <div className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Queued Offline Cash Journals</div>
                                    <div className="max-h-48 overflow-y-auto rounded-xl border bg-white dark:bg-[#171F16] divide-y text-xs">
                                        {offlineCashJournals.map((j: any) => (
                                            <div key={j.journal_ulid} className="px-3 py-2 flex items-center justify-between gap-2">
                                                <div>
                                                    <span className="font-medium">{j.order_number}</span>
                                                    <span className="ml-2 text-muted-foreground">£{(j.payable_pence / 100).toFixed(2)} (change £{(j.change_pence / 100).toFixed(2)})</span>
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <span>{j.status}</span>
                                                    {j.status === 'PENDING_RECONCILIATION' && (
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={async () => {
                                                                const rRes = await fetch(`/restaurant/pos/payments/offline-cash/${j.journal_ulid}/reconcile`, {
                                                                    method: 'POST',
                                                                    headers: {
                                                                        'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '',
                                                                    },
                                                                });
                                                                if (rRes.ok) {
                                                                    const qRes = await fetch('/restaurant/pos/payments/offline-cash/queue');
                                                                    if (qRes.ok) {
                                                                        const qData = await qRes.json();
                                                                        setOfflineCashAllowance(qData.allowance ?? null);
                                                                        setOfflineCashJournals(qData.journals ?? []);
                                                                    }
                                                                }
                                                            }}
                                                        >
                                                            Reconcile
                                                        </Button>
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            <div className="flex justify-end pt-3 border-t">
                                <Button type="button" variant="outline" onClick={() => setOfflineCashOpen(false)}>Close</Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {simpleCheckoutOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-4xl max-h-[90dvh] overflow-y-auto rounded-2xl border bg-[#FAF8F3] dark:bg-[#0D120E] shadow-2xl">
                        <div className="bg-[#1E3823] px-6 py-4 text-white flex items-center justify-between">
                            <div>
                                <div className="text-[11px] uppercase tracking-wider text-[#CADFA4]">SPICE N GRILL</div>
                                <h2 className="text-xl font-bold">Checkout</h2>
                                <p className="text-xs text-white/75">
                                    {acceptedOrderResult?.order_number ?? draftCart?.draft_uid ?? 'Draft Order'} · Counter 01 · {orderContext.order_type}
                                </p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white" onClick={() => setSimpleCheckoutOpen(false)}>
                                <X className="h-4 w-4" />
                            </Button>
                        </div>

                        {simpleCheckoutSuccess ? (
                            <div className="p-6 space-y-5">
                                <div className="rounded-2xl border border-emerald-200 bg-emerald-50 dark:bg-emerald-950/30 p-5 space-y-2">
                                    <div className="text-sm font-bold text-emerald-800 dark:text-emerald-300">Payment Successful (Isolated Dev Mode)</div>
                                    <div className="text-xs space-y-1">
                                        <div><strong>Order:</strong> {simpleCheckoutSuccess.order_number}</div>
                                        <div><strong>Total Paid:</strong> £{(simpleCheckoutSuccess.payable_pence / 100).toFixed(2)}</div>
                                        <div><strong>Method:</strong> {simpleCheckoutSuccess.method}</div>
                                        <div><strong>Change Due:</strong> £{(simpleCheckoutSuccess.change_pence / 100).toFixed(2)}</div>
                                        <div><strong>Expected Shift Cash:</strong> £{(simpleCheckoutSuccess.expected_cash_pence / 100).toFixed(2)}</div>
                                    </div>
                                </div>
                                <div className="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            const win = window.open('', '_blank', 'width=420,height=640');
                                            if (win) {
                                                const subtotalPence = Number(simpleCheckoutSuccess.subtotal_pence ?? simpleCheckoutSuccess.payable_pence ?? 0);
                                                const discountPence = Number(simpleCheckoutSuccess.discount_pence ?? 0);
                                                const vatPence = Number(simpleCheckoutSuccess.vat_pence ?? 0);
                                                const receivedPence = Number(simpleCheckoutSuccess.tendered_pence ?? simpleCheckoutSuccess.payable_pence ?? 0);
                                                const rows = (simpleCheckoutSuccess.items || [])
                                                    .map((it: any) => {
                                                        const variantHtml = it.variant_name ? `<div class="sub">${it.variant_name}</div>` : '';
                                                        const modsHtml = Array.isArray(it.modifiers) && it.modifiers.length > 0
                                                            ? `<div class="sub">${it.modifiers.map((m: any) => `+ ${m.name ?? m.option_name ?? ''}`).join(', ')}</div>`
                                                            : '';
                                                        return `<tr><td class="item-cell"><div class="item-name">${it.name}</div>${variantHtml}${modsHtml}<div class="sub">${it.quantity} &times; &pound;${(it.unit_price_pence / 100).toFixed(2)}</div></td><td class="amt-cell">&pound;${((it.unit_price_pence * it.quantity) / 100).toFixed(2)}</td></tr>`;
                                                    })
                                                    .join('');
                                                const dateStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
                                                win.document.write(`<!doctype html><html><head><title>Receipt ${simpleCheckoutSuccess.order_number}</title><style>*{box-sizing:border-box}body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#f3f4f6;color:#111827;margin:0;padding:10px}.card{max-width:310px;margin:0 auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;box-shadow:0 2px 10px rgba(0,0,0,.04)}.center{text-align:center}.brand{margin:4px 0 2px;font-size:15px;font-weight:800;letter-spacing:.5px;color:#1E3823}.addr{font-size:11px;color:#4b5563;margin:0}.doc-title{font-size:11px;color:#6b7280;margin:4px 0 6px}.pill{display:inline-block;background:#f3f4f6;color:#374151;font-size:9.5px;font-weight:700;letter-spacing:.5px;padding:2px 8px;border-radius:999px}.line{border:none;border-top:1px solid #e5e7eb;margin:8px 0}table{width:100%;border-collapse:collapse;font-size:12px}td{padding:2px 0}.lbl{color:#4b5563}.val{text-align:right;font-weight:600;color:#111827}.hdr{font-size:10.5px;font-weight:700;color:#4b5563;letter-spacing:.4px;padding-bottom:4px}.item-cell{padding:3px 0;vertical-align:top}.item-name{font-weight:700;color:#111827}.sub{font-size:11px;color:#6b7280;margin-top:1px}.amt-cell{padding:3px 0;text-align:right;vertical-align:top;font-weight:600}.tot-row td{font-size:15px;font-weight:800;padding:2px 0}.foot{text-align:center;margin-top:8px}.foot strong{display:block;font-size:12px;color:#111827}.foot span{display:block;font-size:11px;color:#6b7280;margin-top:2px}@media print{body{background:#fff;padding:0}.card{border:none;box-shadow:none;padding:6px}}</style></head><body><div class="card"><div class="center"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#1E3823" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg><div class="brand">${context.business_name.toUpperCase()}</div><p class="addr">Southampton, United Kingdom</p><div class="doc-title">Customer Receipt</div><span class="pill">DEVELOPMENT</span></div><hr class="line"/><table><tr><td class="lbl">Order No.</td><td class="val">${simpleCheckoutSuccess.order_number}</td></tr><tr><td class="lbl">Date</td><td class="val">${dateStr}</td></tr><tr><td class="lbl">Order type</td><td class="val">${orderContext.order_type === 'dine_in' ? 'Dine-in' : 'Takeaway'}</td></tr></table><hr class="line"/><table><tr><td class="hdr">ITEM</td><td class="hdr" style="text-align:right">AMOUNT</td></tr>${rows}</table><hr class="line"/><table><tr><td class="lbl">Subtotal</td><td class="val">&pound;${(subtotalPence / 100).toFixed(2)}</td></tr><tr><td class="lbl">Discount</td><td class="val">&pound;${(discountPence / 100).toFixed(2)}</td></tr><tr><td class="lbl">VAT (Test: OFF)</td><td class="val">&pound;${(vatPence / 100).toFixed(2)}</td></tr></table><hr class="line"/><table><tr class="tot-row"><td>TOTAL</td><td style="text-align:right">&pound;${(simpleCheckoutSuccess.payable_pence / 100).toFixed(2)}</td></tr></table><hr class="line"/><table><tr><td class="lbl">Payment method</td><td class="val">${simpleCheckoutSuccess.method === 'Cash (Dev)' ? 'Cash' : simpleCheckoutSuccess.method}</td></tr><tr><td class="lbl">Cash received</td><td class="val">&pound;${(receivedPence / 100).toFixed(2)}</td></tr><tr><td class="lbl">Change</td><td class="val">&pound;${(Number(simpleCheckoutSuccess.change_pence ?? 0) / 100).toFixed(2)}</td></tr></table><hr class="line"/><div class="foot"><strong>Thank you for your order!</strong><span>We look forward to seeing you again.</span></div></div></body></html>`);
                                                win.document.close();
                                                win.focus();
                                                win.print();
                                            }
                                        }}
                                    >
                                        Print Receipt
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => { setSimpleCheckoutOpen(false); }}
                                    >
                                        Close
                                    </Button>
                                    <Button
                                        type="button"
                                        className="bg-[#24432B] text-white"
                                        onClick={() => {
                                            setSimpleCheckoutSuccess(null);
                                            setSimpleCheckoutOpen(false);
                                            setAcceptedOrderResult(null);
                                        }}
                                    >
                                        New Order
                                    </Button>
                                </div>
                            </div>
                        ) : (
                            <div className="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div className="space-y-4">
                                    <div className="flex items-center justify-between">
                                        <span className="inline-flex items-center rounded-full bg-sky-100 text-sky-800 px-2.5 py-0.5 text-xs font-medium">
                                            Ready for test payment
                                        </span>
                                        <span className="text-xs text-muted-foreground">Cashier: {context.cashier_name ?? 'Cashier'}</span>
                                    </div>
                                    <div className="text-sm font-semibold">Order items ({cartLines.length})</div>
                                    <div className="max-h-60 overflow-y-auto divide-y rounded-xl border bg-white dark:bg-[#171F16]">
                                        {cartLines.map((line: any, idx: number) => {
                                            const previewLines = Array.isArray(pricingPreview?.lines) ? pricingPreview.lines : [];
                                            const previewLine = previewLines.find((pl: any) => Number(pl.product_id) === Number(line.product_id)) ?? previewLines[idx] ?? null;
                                            const itemName = line.product_name ?? line.name ?? line.title ?? previewLine?.product_name ?? 'Item';
                                            return (
                                                <div key={line.line_id ?? idx} className="px-3 py-2.5 flex items-center justify-between text-xs">
                                                    <div>
                                                        <div className="font-medium">{itemName}</div>
                                                        <div className="text-muted-foreground">Quantity: {line.quantity}</div>
                                                    </div>
                                                    <div className="font-semibold">£{((Number(line.unit_price_pence ?? 0) * Number(line.quantity ?? 1)) / 100).toFixed(2)}</div>
                                                </div>
                                            );
                                        })}
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setSimpleBillBreakdownOpen(!simpleBillBreakdownOpen)}
                                        className="w-full text-left rounded-xl border bg-white dark:bg-[#171F16] px-3 py-2 text-xs font-medium flex items-center justify-between"
                                    >
                                        <span>Bill breakdown</span>
                                        <span>{simpleBillBreakdownOpen ? '▲' : '▼'}</span>
                                    </button>
                                    {simpleBillBreakdownOpen && (
                                        <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3 text-xs space-y-1">
                                            <div className="flex justify-between"><span>Subtotal</span><span>£{((Number(pricingPreview?.original_subtotal_pence ?? pricingPreview?.gross_total_pence ?? 0)) / 100).toFixed(2)}</span></div>
                                            <div className="flex justify-between"><span>Discount</span><span>-£{((Number(pricingPreview?.discount_total_pence ?? 0)) / 100).toFixed(2)}</span></div>
                                            <div className="flex justify-between"><span>VAT</span><span>£{((Number(pricingPreview?.vat_total_pence ?? 0)) / 100).toFixed(2)}</span></div>
                                        </div>
                                    )}
                                </div>

                                <div className="space-y-4">
                                    <div className="rounded-xl border bg-white dark:bg-[#171F16] p-4 flex items-center justify-between">
                                        <span className="text-sm font-medium">Total payable</span>
                                        <span className="text-3xl font-bold text-[#1E3823] dark:text-[#CADFA4]">
                                            £{((Number(pricingPreview?.gross_total_pence ?? pricingPreview?.net_total_pence ?? 0)) / 100).toFixed(2)}
                                        </span>
                                    </div>

                                    <div>
                                        <div className="flex items-center justify-between mb-2">
                                            <span className="text-xs font-medium">Payment method</span>
                                            <span className="text-[11px] text-muted-foreground">Use ← → to select a payment method</span>
                                        </div>
                                        <div
                                            role="radiogroup"
                                            aria-label="Payment method"
                                            className="grid grid-cols-3 gap-2"
                                            onKeyDown={(e) => {
                                                const methods: Array<'CASH' | 'CARD' | 'SPLIT'> = ['CASH', 'CARD', 'SPLIT'];
                                                const idx = methods.indexOf(simplePaymentMethod);
                                                let nextIdx = -1;
                                                if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
                                                    nextIdx = (idx + 1) % methods.length;
                                                } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                                                    nextIdx = (idx - 1 + methods.length) % methods.length;
                                                } else if (e.key === 'Home') {
                                                    nextIdx = 0;
                                                } else if (e.key === 'End') {
                                                    nextIdx = methods.length - 1;
                                                }
                                                if (nextIdx !== -1) {
                                                    e.preventDefault();
                                                    const nextMethod = methods[nextIdx];
                                                    setSimplePaymentMethod(nextMethod);
                                                    document.getElementById(`payment-method-${nextMethod}`)?.focus();
                                                }
                                            }}
                                        >
                                            {(['CASH', 'CARD', 'SPLIT'] as const).map((m) => (
                                                <button
                                                    id={`payment-method-${m}`}
                                                    key={m}
                                                    type="button"
                                                    role="radio"
                                                    aria-checked={simplePaymentMethod === m}
                                                    tabIndex={simplePaymentMethod === m ? 0 : -1}
                                                    autoFocus={m === 'CASH'}
                                                    onClick={() => setSimplePaymentMethod(m)}
                                                    onKeyDown={(e) => {
                                                        if (e.key === 'Enter' || e.key === ' ') {
                                                            e.preventDefault();
                                                            setSimplePaymentMethod(m);
                                                        }
                                                    }}
                                                    className={`h-14 rounded-xl border text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E3823] focus-visible:ring-offset-2 ${
                                                        simplePaymentMethod === m
                                                            ? 'bg-[#1E3823] text-white border-[#1E3823]'
                                                            : 'bg-white dark:bg-[#171F16] hover:bg-neutral-50'
                                                    }`}
                                                >
                                                    {m === 'CASH' ? 'Cash' : m === 'CARD' ? 'Card' : 'Split'}
                                                </button>
                                            ))}
                                        </div>
                                    </div>

                                    {simplePaymentMethod === 'CASH' && (() => {
                                        const payablePence = Number(pricingPreview?.gross_total_pence ?? pricingPreview?.net_total_pence ?? 0);
                                        const receivedPence = Math.round((parseFloat(simpleCashReceivedGbp || '0') || 0) * 100);
                                        const changePence = Math.max(0, receivedPence - payablePence);
                                        const exactGbp = (payablePence / 100).toFixed(2);
                                        return (
                                            <div className="space-y-3">
                                                <div className="space-y-1">
                                                    <label className="text-xs font-medium">Cash received (£)</label>
                                                    <Input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        value={simpleCashReceivedGbp}
                                                        onChange={(e) => setSimpleCashReceivedGbp(e.target.value)}
                                                        onKeyDown={(e) => {
                                                            if (e.key === 'Enter' && !simpleCheckoutBusy) {
                                                                e.preventDefault();
                                                                document.getElementById('confirm-simple-checkout-btn')?.click();
                                                            }
                                                        }}
                                                    />
                                                </div>
                                                <div className="grid grid-cols-4 gap-2">
                                                    <Button type="button" variant="outline" size="sm" onClick={() => setSimpleCashReceivedGbp(exactGbp)}>Exact</Button>
                                                    <Button type="button" variant="outline" size="sm" onClick={() => setSimpleCashReceivedGbp('30.00')}>£30</Button>
                                                    <Button type="button" variant="outline" size="sm" onClick={() => setSimpleCashReceivedGbp('40.00')}>£40</Button>
                                                    <Button type="button" variant="outline" size="sm" onClick={() => setSimpleCashReceivedGbp('50.00')}>£50</Button>
                                                </div>
                                                <div className="rounded-xl border border-emerald-200 bg-emerald-50/70 dark:bg-emerald-950/20 p-3 flex items-center justify-between">
                                                    <span className="text-xs font-medium">Change due</span>
                                                    <span className="text-xl font-bold text-emerald-800 dark:text-emerald-300">£{(changePence / 100).toFixed(2)}</span>
                                                </div>
                                            </div>
                                        );
                                    })()}

                                    {simplePaymentMethod === 'CARD' && (
                                        <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3 text-xs space-y-1">
                                            <div className="font-semibold">Sandbox Card Terminal (R083)</div>
                                            <div className="text-muted-foreground">Isolated dev sandbox only · No live card charge.</div>
                                        </div>
                                    )}

                                    {simplePaymentMethod === 'SPLIT' && (
                                        <div className="rounded-xl border bg-white dark:bg-[#171F16] p-3 text-xs space-y-1">
                                            <div className="font-semibold">Split Tender (R086)</div>
                                            <div className="text-muted-foreground">Combine Cash + Sandbox Card legs up to £{((Number(pricingPreview?.gross_total_pence ?? pricingPreview?.net_total_pence ?? 0)) / 100).toFixed(2)}.</div>
                                        </div>
                                    )}

                                    {simpleCheckoutError && (
                                        <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                                            {simpleCheckoutError}
                                        </div>
                                    )}

                                    <Button
                                        id="confirm-simple-checkout-btn"
                                        type="button"
                                        disabled={simpleCheckoutBusy}
                                        className="w-full h-12 bg-[#1E3823] text-white hover:bg-[#24432B] text-sm font-bold"
                                        onClick={async () => {
                                            setSimpleCheckoutError(null);
                                            setSimpleCheckoutBusy(true);
                                            try {
                                                const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
                                                let orderResult = acceptedOrderResult;
                                                if (!orderResult) {
                                                    const accRes = await fetch('/restaurant/pos/orders/accept', {
                                                        method: 'POST',
                                                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                                                        body: JSON.stringify({
                                                            request_key: `acc_${Date.now()}`,
                                                            draft_uid: draftUidRef.current ?? draftCart?.draft_uid ?? null,
                                                        }),
                                                    });
                                                    const accData = await accRes.json();
                                                    if (!accRes.ok) {
                                                        setSimpleCheckoutError(accData.message || 'Order acceptance failed.');
                                                        setSimpleCheckoutBusy(false);
                                                        return;
                                                    }
                                                    orderResult = accData;
                                                    setAcceptedOrderResult(accData);
                                                }

                                                const payablePence = Number(pricingPreview?.gross_total_pence ?? pricingPreview?.net_total_pence ?? 0);
                                                const tenderedPence = simplePaymentMethod === 'CASH'
                                                    ? Math.round((parseFloat(simpleCashReceivedGbp || '0') || 0) * 100)
                                                    : payablePence;

                                                if (simplePaymentMethod === 'CASH') {
                                                    const chkRes = await fetch(`/restaurant/pos/orders/${orderResult.order_ulid}/cash-checkout`, {
                                                        method: 'POST',
                                                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                                                        body: JSON.stringify({
                                                            payable_pence: payablePence,
                                                            tendered_pence: tenderedPence,
                                                            checkout_key: `chk_${Date.now()}`,
                                                        }),
                                                    });
                                                    const chkData = await chkRes.json();
                                                    if (!chkRes.ok) {
                                                        setSimpleCheckoutError(chkData.message || 'Cash checkout failed (ensure Cash Shift is open).');
                                                    } else {
                                                        const completedItems = cartLines.map((l: any, idx: number) => {
                                                            const previewLines = Array.isArray(pricingPreview?.lines) ? pricingPreview.lines : [];
                                                            const previewLine = previewLines.find((pl: any) => Number(pl.product_id) === Number(l.product_id)) ?? previewLines[idx] ?? null;
                                                            return {
                                                                name: l.product_name ?? l.name ?? l.title ?? previewLine?.product_name ?? 'Item',
                                                                variant_name: l.variant_name ?? previewLine?.variant_name ?? null,
                                                                modifiers: l.modifiers ?? [],
                                                                quantity: Number(l.quantity ?? 1),
                                                                unit_price_pence: Number(l.unit_price_pence ?? previewLine?.unit_price_pence ?? 0),
                                                            };
                                                        });
                                                        setSimpleCheckoutSuccess({
                                                            order_number: orderResult.order_number,
                                                            payable_pence: payablePence,
                                                            tendered_pence: tenderedPence,
                                                            change_pence: chkData.change_pence ?? 0,
                                                            expected_cash_pence: chkData.expected_cash_pence ?? 0,
                                                            method: 'Cash (Dev)',
                                                            items: completedItems,
                                                        });
                                                        setCartLines([]);
                                                        setPricingPreview(null);
                                                        draftUidRef.current = null;
                                                        setDraftCart(null);
                                                        fetch('/restaurant/pos/cart/save', {
                                                            method: 'POST',
                                                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                                                            body: JSON.stringify({ lines: [], order_context: orderContext }),
                                                        }).catch(() => {});
                                                    }
                                                } else {
                                                    setSimpleCheckoutSuccess({
                                                        order_number: orderResult.order_number,
                                                        payable_pence: payablePence,
                                                        change_pence: 0,
                                                        expected_cash_pence: 0,
                                                        method: simplePaymentMethod === 'CARD' ? 'Card (Sandbox)' : 'Split (Dev)',
                                                    });
                                                }
                                            } catch (err: any) {
                                                setSimpleCheckoutError(err?.message || 'Checkout failed.');
                                            } finally {
                                                setSimpleCheckoutBusy(false);
                                            }
                                        }}
                                    >
                                        {simpleCheckoutBusy
                                            ? 'Processing...'
                                            : `Confirm ${simplePaymentMethod === 'CASH' ? 'Cash' : simplePaymentMethod === 'CARD' ? 'Card' : 'Split'} Payment · £${((Number(pricingPreview?.gross_total_pence ?? pricingPreview?.net_total_pence ?? 0)) / 100).toFixed(2)}`}
                                    </Button>
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            )}

            {orderHistoryOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-3xl max-h-[90dvh] overflow-y-auto rounded-2xl border bg-[#FAF8F3] dark:bg-[#0D120E] shadow-2xl">
                        <div className="bg-[#1E3823] px-6 py-4 text-white flex items-center justify-between">
                            <div>
                                <h2 className="text-lg font-bold">Order History & Previous Receipts</h2>
                                <p className="text-xs text-[#CADFA4]">Branch-scoped persisted orders · Active cart remains untouched</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" className="text-white" onClick={() => setOrderHistoryOpen(false)}>
                                <X className="h-4 w-4" />
                            </Button>
                        </div>
                        <div className="p-6 space-y-4">
                            <div className="flex gap-2">
                                <Input
                                    placeholder="Search order number (e.g. SNG-20261220-0014)..."
                                    value={orderHistorySearch}
                                    onChange={(e) => setOrderHistorySearch(e.target.value)}
                                />
                                <Button
                                    type="button"
                                    onClick={async () => {
                                        setOrderHistoryLoading(true);
                                        try {
                                            const res = await fetch(`/restaurant/pos/orders/history?search=${encodeURIComponent(orderHistorySearch)}`);
                                            if (res.ok) {
                                                const data = await res.json();
                                                setOrderHistoryList(data.orders ?? []);
                                            }
                                        } finally {
                                            setOrderHistoryLoading(false);
                                        }
                                    }}
                                >
                                    Search
                                </Button>
                            </div>

                            {orderHistoryLoading ? (
                                <div className="text-xs text-muted-foreground py-6 text-center">Loading order history...</div>
                            ) : orderHistoryList.length === 0 ? (
                                <div className="text-xs text-muted-foreground py-6 text-center">No matching orders found.</div>
                            ) : (
                                <div className="divide-y rounded-xl border bg-white dark:bg-[#171F16]">
                                    {orderHistoryList.map((ord: any) => (
                                        <div key={ord.order_ulid} className="px-4 py-3 flex items-center justify-between gap-3 text-xs">
                                            <div>
                                                <div className="font-bold text-sm">{ord.order_number}</div>
                                                <div className="text-muted-foreground">
                                                    {ord.order_type} · {ord.payment_status} · £{(Number(ord.payable_pence ?? 0) / 100).toFixed(2)}
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setSimpleCheckoutSuccess({
                                                            order_number: ord.order_number,
                                                            payable_pence: ord.payable_pence,
                                                            tendered_pence: ord.tendered_pence,
                                                            change_pence: ord.change_pence,
                                                            expected_cash_pence: 0,
                                                            method: ord.method || 'Cash',
                                                            items: (ord.items || []).map((it: any) => ({
                                                                name: it.product_name ?? it.name ?? 'Item',
                                                                variant_name: it.variant_name ?? null,
                                                                modifiers: it.modifiers ?? [],
                                                                quantity: Number(it.quantity ?? 1),
                                                                unit_price_pence: Number(it.unit_price_pence ?? 0),
                                                            })),
                                                        });
                                                        setOrderHistoryOpen(false);
                                                        setSimpleCheckoutOpen(true);
                                                    }}
                                                >
                                                    View Receipt
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}

                            <div className="flex justify-end pt-2 border-t">
                                <Button type="button" variant="outline" onClick={() => setOrderHistoryOpen(false)}>Close</Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}

// Dedicated full-viewport POS workspace without the Administration sidebar
(PosWorkspace as unknown as { layout?: (page: React.ReactNode) => React.ReactNode }).layout = (page: React.ReactNode) => page;
