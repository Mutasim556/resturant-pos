import { router } from '@inertiajs/react';
import { motion, AnimatePresence } from 'motion/react';
import { Check, Wheat } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export interface IngredientItem {
    id: string;
    category_id: string | null;
    category_name: string;
    name: string;
    code: string;
    description: string | null;
    dimension: 'mass' | 'volume' | 'count';
    canonical_unit: string;
    purchase_unit_name: string | null;
    purchase_unit_quantity: number | null;
    purchase_unit_code: string | null;
    image_url: string | null;
    status: 'draft' | 'active' | 'inactive' | 'archived';
    version: number;
    specifications: Array<{
        id: string;
        supplier_name: string;
        supplier_product_code: string | null;
        verification_status: string;
        spec_version: number;
    }>;
}

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    editingItem: IngredientItem | null;
}

const STEPS = [
    { id: 1, label: 'Basic Information' },
    { id: 2, label: 'Measurement Units' },
    { id: 3, label: 'Purchase Packaging' },
    { id: 4, label: 'Supplier Specifications' },
    { id: 5, label: 'Images & Appearance' },
    { id: 6, label: 'Review & Save' },
];

export function IngredientFormWorkspace({ open, onOpenChange, editingItem }: Props) {
    const [step, setStep] = useState(1);
    const [name, setName] = useState('');
    const [code, setCode] = useState('');
    const [description, setDescription] = useState('');
    const [dimension, setDimension] = useState<'mass' | 'volume' | 'count'>('mass');
    const [purchaseUnitName, setPurchaseUnitName] = useState('');
    const [purchaseUnitQty, setPurchaseUnitQty] = useState('');
    const [purchaseUnitCode, setPurchaseUnitCode] = useState('kg');
    const [supplierName, setSupplierName] = useState('');
    const [supplierCode, setSupplierCode] = useState('');
    const [imageFile, setImageFile] = useState<File | null>(null);
    const [imagePreviewUrl, setImagePreviewUrl] = useState<string | null>(null);
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        if (imageFile) {
            const url = URL.createObjectURL(imageFile);
            setImagePreviewUrl(url);
            return () => URL.revokeObjectURL(url);
        }
        setImagePreviewUrl(editingItem?.image_url ?? null);
    }, [imageFile, editingItem]);

    useEffect(() => {
        if (!open) return;
        setStep(1);
        if (editingItem) {
            setName(editingItem.name);
            setCode(editingItem.code);
            setDescription(editingItem.description ?? '');
            setDimension(editingItem.dimension);
            setPurchaseUnitName(editingItem.purchase_unit_name ?? '');
            setPurchaseUnitQty(editingItem.purchase_unit_quantity ? String(editingItem.purchase_unit_quantity) : '');
            setPurchaseUnitCode(editingItem.purchase_unit_code ?? editingItem.canonical_unit);
            setSupplierName(editingItem.specifications[0]?.supplier_name ?? '');
            setSupplierCode(editingItem.specifications[0]?.supplier_product_code ?? '');
            setImageFile(null);
        } else {
            setName('');
            setCode('');
            setDescription('');
            setDimension('mass');
            setPurchaseUnitName('');
            setPurchaseUnitQty('');
            setPurchaseUnitCode('kg');
            setSupplierName('');
            setSupplierCode('');
            setImageFile(null);
        }
    }, [open, editingItem]);

    const canonicalUnit = dimension === 'volume' ? 'ml' : dimension === 'count' ? 'piece' : 'g';
    const qtyNum = parseFloat(purchaseUnitQty) || 0;
    const factor = purchaseUnitCode === 'kg' || purchaseUnitCode === 'l' ? 1000 : 1;
    const canonicalConverted = qtyNum * factor;

    const submit = (status: 'draft' | 'active') => {
        setSubmitting(true);
        const payload: Record<string, unknown> = {
            name,
            code,
            description: description || null,
            dimension,
            purchase_unit_name: purchaseUnitName || null,
            purchase_unit_quantity: purchaseUnitQty || null,
            purchase_unit_code: purchaseUnitCode || null,
            supplier_name: supplierName || null,
            supplier_product_code: supplierCode || null,
            status,
            version: editingItem?.version ?? 1,
        };
        if (imageFile) {
            payload.image = imageFile;
        }
        const url = editingItem ? `/restaurant/ingredients/${editingItem.id}` : '/restaurant/ingredients';
        if (editingItem) {
            payload._method = 'PATCH';
        }
        router.post(url, payload as never, {
            forceFormData: true,
            onSuccess: () => onOpenChange(false),
            onFinish: () => setSubmitting(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1220px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1220px]">
                <DialogHeader className="border-b bg-[#24432B] px-6 py-4 text-white dark:bg-[#1A2E1E]">
                    <DialogTitle className="text-white">{editingItem ? `Edit Ingredient — ${editingItem.name}` : 'Add Ingredient'}</DialogTitle>
                    <p className="text-xs text-white/80">Ingredient Master / Complete configuration</p>
                </DialogHeader>

                <div className="grid min-h-0 flex-1 grid-cols-1 lg:grid-cols-[220px_1fr_300px]">
                    <div className="border-b bg-muted/30 p-4 lg:border-b-0 lg:border-r">
                        <div className="space-y-1.5">
                            {STEPS.map((s) => (
                                <button
                                    key={s.id}
                                    type="button"
                                    onClick={() => setStep(s.id)}
                                    className={`flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-medium transition ${
                                        step === s.id
                                            ? 'bg-[#E5F0D2] text-[#203D24] dark:bg-[#263D24] dark:text-[#DCECC1]'
                                            : 'text-muted-foreground hover:bg-muted'
                                    }`}
                                >
                                    <span className={`flex h-5 w-5 items-center justify-center rounded-full text-[11px] ${step === s.id ? 'bg-[#24432B] text-white' : 'border border-current'}`}>
                                        {step > s.id ? <Check className="h-3 w-3" /> : s.id}
                                    </span>
                                    {s.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="overflow-y-auto p-6">
                        <AnimatePresence mode="wait">
                            {step === 1 && (
                                <motion.div key="s1" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Ingredient Name *</label>
                                            <Input className="mt-1 rounded-full" value={name} onChange={(e) => setName(e.target.value)} placeholder="e.g. Chicken Breast" />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Ingredient Code</label>
                                            <Input className="mt-1 rounded-full font-mono" value={code} onChange={(e) => setCode(e.target.value)} placeholder="Auto-generated if blank" />
                                        </div>
                                    </div>
                                    <div>
                                        <label className="text-sm font-medium">Description</label>
                                        <Input className="mt-1 rounded-full" value={description} onChange={(e) => setDescription(e.target.value)} placeholder="Optional notes" />
                                    </div>
                                </motion.div>
                            )}

                            {step === 2 && (
                                <motion.div key="s2" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        {[
                                            { id: 'mass', title: 'Mass', sub: 'Canonical: Gram (g)' },
                                            { id: 'volume', title: 'Volume', sub: 'Canonical: Millilitre (ml)' },
                                            { id: 'count', title: 'Count', sub: 'Canonical: Piece' },
                                        ].map((d) => (
                                            <button
                                                key={d.id}
                                                type="button"
                                                disabled={!!editingItem}
                                                onClick={() => setDimension(d.id as 'mass' | 'volume' | 'count')}
                                                className={`rounded-2xl border p-4 text-left transition ${
                                                    dimension === d.id ? 'border-primary bg-primary/5 ring-1 ring-primary/30' : 'hover:bg-muted/40'
                                                }`}
                                            >
                                                <div className="font-semibold">{d.title}</div>
                                                <div className="text-xs text-muted-foreground">{d.sub}</div>
                                            </button>
                                        ))}
                                    </div>
                                </motion.div>
                            )}

                            {step === 3 && (
                                <motion.div key="s3" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <div>
                                            <label className="text-sm font-medium">Package Name</label>
                                            <Input className="mt-1 rounded-full" value={purchaseUnitName} onChange={(e) => setPurchaseUnitName(e.target.value)} placeholder="Box" />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Quantity</label>
                                            <Input type="number" step="0.01" min="0" className="mt-1 rounded-full" value={purchaseUnitQty} onChange={(e) => setPurchaseUnitQty(e.target.value)} placeholder="5" />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Unit</label>
                                            <select value={purchaseUnitCode} onChange={(e) => setPurchaseUnitCode(e.target.value)} className="mt-1 w-full rounded-full border bg-background px-3 py-2 text-sm">
                                                <option value="g">g</option>
                                                <option value="kg">kg</option>
                                                <option value="ml">ml</option>
                                                <option value="l">L</option>
                                                <option value="piece">piece</option>
                                            </select>
                                        </div>
                                    </div>
                                    {qtyNum > 0 && (
                                        <div className="rounded-2xl bg-[#DBEAFE] p-4 text-[#1E3A8A] dark:bg-[#1D3557] dark:text-[#DBEAFE]">
                                            <div className="text-[11px] font-semibold uppercase">Canonical Conversion</div>
                                            <div className="mt-1 text-xl font-bold">
                                                1 {purchaseUnitName || 'Pack'} = {canonicalConverted.toLocaleString()} {canonicalUnit}
                                            </div>
                                        </div>
                                    )}
                                </motion.div>
                            )}

                            {step === 4 && (
                                <motion.div key="s4" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="text-sm font-medium">Supplier Name</label>
                                            <Input className="mt-1 rounded-full" value={supplierName} onChange={(e) => setSupplierName(e.target.value)} placeholder="e.g. UK Poultry" />
                                        </div>
                                        <div>
                                            <label className="text-sm font-medium">Supplier Product Code</label>
                                            <Input className="mt-1 rounded-full font-mono" value={supplierCode} onChange={(e) => setSupplierCode(e.target.value)} placeholder="Optional" />
                                        </div>
                                    </div>
                                </motion.div>
                            )}

                            {step === 5 && (
                                <motion.div key="s5" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-4">
                                    <label className="text-sm font-medium">Ingredient Image (optional)</label>
                                    <Input type="file" accept="image/jpeg,image/png,image/webp" className="rounded-full" onChange={(e) => setImageFile(e.target.files?.[0] ?? null)} />
                                    {imagePreviewUrl && <img src={imagePreviewUrl} alt="Preview" className="max-h-48 rounded-2xl border object-cover" />}
                                </motion.div>
                            )}

                            {step === 6 && (
                                <motion.div key="s6" initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} className="space-y-3 text-sm">
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Name</span><span className="font-semibold">{name || '—'}</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Dimension</span><span className="capitalize">{dimension} ({canonicalUnit})</span></div>
                                    <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Packaging</span><span>{qtyNum > 0 ? `1 ${purchaseUnitName || 'Pack'} = ${qtyNum} ${purchaseUnitCode}` : 'Not configured'}</span></div>
                                    <div className="flex justify-between"><span className="text-muted-foreground">Supplier</span><span>{supplierName || '—'}</span></div>
                                </motion.div>
                            )}
                        </AnimatePresence>
                    </div>

                    <div className="hidden border-l bg-muted/20 p-5 lg:block">
                        <div className="mb-3 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Live Preview</div>
                        <div className="overflow-hidden rounded-2xl border bg-card shadow-sm">
                            <div className="relative bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] p-4 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                <div className="font-mono text-xs opacity-80">{code || 'AUTO-CODE'}</div>
                                <div className="text-base font-bold">{name || 'Ingredient Name'}</div>
                                <div className="mt-1 text-lg font-bold">{qtyNum > 0 ? `${qtyNum} ${purchaseUnitCode}` : canonicalUnit}</div>
                            </div>
                            <div className="space-y-2 p-4 text-xs">
                                <div className="flex justify-between"><span className="text-muted-foreground">Dimension</span><span className="capitalize">{dimension}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Base unit</span><span>{canonicalUnit}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Specifications</span><span>{editingItem?.specifications.length ?? (supplierName ? 1 : 0)}</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    <Button type="button" variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Cancel</Button>
                    <div className="flex items-center gap-2">
                        {step > 1 && <Button type="button" variant="outline" className="rounded-full" onClick={() => setStep(step - 1)}>Previous</Button>}
                        {step < 6 ? (
                            <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => setStep(step + 1)}>Next →</Button>
                        ) : (
                            <>
                                <Button type="button" variant="outline" className="rounded-full" disabled={submitting} onClick={() => submit('draft')}>Save Draft</Button>
                                <Button type="button" className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" disabled={submitting} onClick={() => submit('active')}>
                                    {submitting ? 'Saving...' : 'Save Ingredient'}
                                </Button>
                            </>
                        )}
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
