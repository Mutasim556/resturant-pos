import { useForm } from '@inertiajs/react';
import { Calendar, CheckCircle2, FileText, Layers, Package, ShieldAlert, X } from 'lucide-react';
import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface Props {
    open: boolean;
    onClose: () => void;
    products: Array<{ id: number; name: string; sku: string; product_type: string }>;
}

const STEPS = [
    { id: 1, label: 'Basic Information', icon: FileText },
    { id: 2, label: 'Supply Context', icon: Layers },
    { id: 3, label: 'Product Assignments', icon: Package },
    { id: 4, label: 'Effective Dates', icon: Calendar },
    { id: 5, label: 'Supporting Evidence', icon: ShieldAlert },
    { id: 6, label: 'Review & Save', icon: CheckCircle2 },
];

export default function TaxClassificationWorkspace({ open, onClose, products }: Props) {
    const [step, setStep] = useState(1);

    const form = useForm({
        code: '',
        name: '',
        eat_in_treatment: 'unknown',
        takeaway_treatment: 'unknown',
        delivery_treatment: 'unknown',
        supply_type: 'unresolved',
        supporting_reference: '',
    });

    if (!open) return null;

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/restaurant/pricing/vat/classifications', {
            onSuccess: () => {
                form.reset();
                setStep(1);
                onClose();
            },
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-2 sm:p-4">
            <div className="w-[96vw] max-w-[1250px] h-[90dvh] rounded-2xl overflow-hidden flex flex-col bg-[#FAF8F3] dark:bg-[#0D120E] border border-black/10 dark:border-white/10 shadow-2xl">
                {/* Fixed Header */}
                <div className="flex items-center justify-between px-6 py-4 bg-[#24432B] text-white shrink-0">
                    <div>
                        <h2 className="text-lg font-semibold">Add Tax Classification Workspace</h2>
                        <p className="text-xs text-white/80">New classifications start as Unresolved and require explicit supply-context selection & accountant review.</p>
                    </div>
                    <button type="button" onClick={onClose} className="p-1.5 rounded-lg hover:bg-white/10" aria-label="Close">
                        <X className="w-5 h-5" />
                    </button>
                </div>

                {/* 3-Column Body */}
                <div className="flex flex-1 min-h-0 overflow-hidden">
                    {/* Left Vertical Steps */}
                    <aside className="w-[220px] shrink-0 border-r border-black/10 dark:border-white/10 p-4 bg-[#F9F6F1] dark:bg-[#171F16] hidden md:block overflow-y-auto">
                        <nav className="space-y-1.5">
                            {STEPS.map((s) => {
                                const Icon = s.icon;
                                const active = step === s.id;
                                return (
                                    <button
                                        key={s.id}
                                        type="button"
                                        onClick={() => setStep(s.id)}
                                        className={`w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-left text-sm font-medium ${
                                            active
                                                ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#0D120E]'
                                                : 'text-neutral-700 dark:text-neutral-300 hover:bg-black/5'
                                        }`}
                                    >
                                        <Icon className="w-4 h-4 shrink-0" />
                                        <span className="truncate">{s.id}. {s.label}</span>
                                    </button>
                                );
                            })}
                        </nav>
                    </aside>

                    {/* Central Scrollable Editor */}
                    <main className="flex-1 overflow-y-auto p-6">
                        <form id="tax-classification-form" onSubmit={handleSubmit} className="space-y-5">
                            {step === 1 && (
                                <div className="space-y-4">
                                    <h3 className="text-base font-semibold">Step 1 — Basic Information</h3>
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <Label>Classification Code</Label>
                                            <Input value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} placeholder="e.g. COLD-SANDWICH" required />
                                        </div>
                                        <div>
                                            <Label>Classification Name</Label>
                                            <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="e.g. Cold Takeaway Sandwich" required />
                                        </div>
                                    </div>
                                </div>
                            )}

                            {step === 2 && (
                                <div className="space-y-4">
                                    <h3 className="text-base font-semibold">Step 2 — Supply Context (No Unsafe Defaults)</h3>
                                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <Label>Eat-in Treatment</Label>
                                            <select value={form.data.eat_in_treatment} onChange={(e) => form.setData('eat_in_treatment', e.target.value)} className="w-full h-10 rounded-xl border px-3 text-sm bg-white dark:bg-[#171F16]">
                                                <option value="unknown">Unresolved / Select Treatment</option>
                                                <option value="standard_rated">Standard Rated (20%)</option>
                                                <option value="reduced_rated">Reduced Rated (5%)</option>
                                                <option value="zero_rated">Zero Rated (0%)</option>
                                                <option value="exempt">Exempt</option>
                                                <option value="outside_scope">Outside Scope</option>
                                            </select>
                                        </div>
                                        <div>
                                            <Label>Takeaway Treatment</Label>
                                            <select value={form.data.takeaway_treatment} onChange={(e) => form.setData('takeaway_treatment', e.target.value)} className="w-full h-10 rounded-xl border px-3 text-sm bg-white dark:bg-[#171F16]">
                                                <option value="unknown">Unresolved / Select Treatment</option>
                                                <option value="standard_rated">Standard Rated (20%)</option>
                                                <option value="reduced_rated">Reduced Rated (5%)</option>
                                                <option value="zero_rated">Zero Rated (0%)</option>
                                                <option value="exempt">Exempt</option>
                                                <option value="outside_scope">Outside Scope</option>
                                            </select>
                                        </div>
                                        <div>
                                            <Label>Delivery Treatment</Label>
                                            <select value={form.data.delivery_treatment} onChange={(e) => form.setData('delivery_treatment', e.target.value)} className="w-full h-10 rounded-xl border px-3 text-sm bg-white dark:bg-[#171F16]">
                                                <option value="unknown">Unresolved / Select Treatment</option>
                                                <option value="standard_rated">Standard Rated (20%)</option>
                                                <option value="reduced_rated">Reduced Rated (5%)</option>
                                                <option value="zero_rated">Zero Rated (0%)</option>
                                                <option value="exempt">Exempt</option>
                                                <option value="outside_scope">Outside Scope</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <Label>Supply Classification</Label>
                                        <select value={form.data.supply_type} onChange={(e) => form.setData('supply_type', e.target.value)} className="w-full h-10 rounded-xl border px-3 text-sm bg-white dark:bg-[#171F16]">
                                            <option value="unresolved">Unresolved</option>
                                            <option value="single_supply">Single Supply</option>
                                            <option value="multiple_supplies">Multiple Separate Supplies</option>
                                            <option value="principal_with_ancillary">Principal Supply with Ancillary</option>
                                        </select>
                                    </div>
                                </div>
                            )}

                            {step === 3 && (
                                <div className="space-y-3">
                                    <h3 className="text-base font-semibold">Step 3 — Product Assignments ({products.length} Catalogue Products)</h3>
                                    <div className="space-y-2 max-h-72 overflow-y-auto">
                                        {products.map((p) => (
                                            <div key={p.id} className="p-3 rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#171F16] flex justify-between text-sm">
                                                <span>{p.name} ({p.sku})</span>
                                                <span className="text-xs text-neutral-500">{p.product_type}</span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {step === 4 && (
                                <div className="space-y-3">
                                    <h3 className="text-base font-semibold">Step 4 — Effective Dates</h3>
                                    <p className="text-sm text-neutral-600 dark:text-neutral-400">
                                        Effective-dated VAT rate intervals are enforced in UTC / Europe/London and cannot overlap.
                                    </p>
                                </div>
                            )}

                            {step === 5 && (
                                <div className="space-y-3">
                                    <h3 className="text-base font-semibold">Step 5 — Supporting HMRC Evidence</h3>
                                    <Label>HMRC Notice / Accountant Reference</Label>
                                    <Input value={form.data.supporting_reference} onChange={(e) => form.setData('supporting_reference', e.target.value)} placeholder="e.g. VAT Notice 709/1 & 701/14" />
                                </div>
                            )}

                            {step === 6 && (
                                <div className="space-y-4">
                                    <h3 className="text-base font-semibold">Step 6 — Review & Save Draft</h3>
                                    <div className="p-4 rounded-xl bg-white dark:bg-[#171F16] border border-black/10 dark:border-white/10 text-sm space-y-1.5">
                                        <div><strong>Code:</strong> {form.data.code || '—'}</div>
                                        <div><strong>Name:</strong> {form.data.name || '—'}</div>
                                        <div><strong>Eat-in:</strong> {form.data.eat_in_treatment}</div>
                                        <div><strong>Takeaway:</strong> {form.data.takeaway_treatment}</div>
                                        <div><strong>Delivery:</strong> {form.data.delivery_treatment}</div>
                                        <div><strong>Supply Type:</strong> {form.data.supply_type}</div>
                                    </div>
                                    <Button type="submit" disabled={form.processing} className="bg-[#24432B] text-white">
                                        Save Classification Draft
                                    </Button>
                                </div>
                            )}
                        </form>
                    </main>

                    {/* Right Live Summary */}
                    <aside className="w-[300px] shrink-0 border-l border-black/10 dark:border-white/10 p-4 bg-[#F9F6F1] dark:bg-[#171F16] hidden lg:block space-y-3 text-sm">
                        <div className="text-xs font-semibold uppercase tracking-wider text-neutral-500">Live Policy Summary</div>
                        <div><strong>Code:</strong> {form.data.code || 'Not set'}</div>
                        <div><strong>Eat-in:</strong> {form.data.eat_in_treatment}</div>
                        <div><strong>Takeaway:</strong> {form.data.takeaway_treatment}</div>
                        <div><strong>Delivery:</strong> {form.data.delivery_treatment}</div>
                        <div><strong>Status:</strong> Draft (Requires Accountant Review)</div>
                    </aside>
                </div>

                {/* Fixed Footer */}
                <div className="flex items-center justify-between px-6 py-3.5 border-t border-black/10 dark:border-white/10 bg-[#F9F6F1] dark:bg-[#171F16] shrink-0">
                    <Button type="button" variant="outline" onClick={onClose}>Cancel</Button>
                    <div className="flex gap-2">
                        <Button type="button" variant="outline" disabled={step === 1} onClick={() => setStep((s) => Math.max(1, s - 1))}>Previous</Button>
                        <Button type="button" disabled={step === 6} onClick={() => setStep((s) => Math.min(6, s + 1))} className="bg-[#24432B] text-white">Next</Button>
                    </div>
                </div>
            </div>
        </div>
    );
}
