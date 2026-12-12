import { useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    Check,
    Clock,
    MapPin,
    Package,
    Phone,
    ShoppingBag,
    Store,
    Truck,
    Utensils,
} from 'lucide-react';
import { AnimatePresence, motion } from 'motion/react';
import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export interface OperatingHourDraft {
    day_of_week: number;
    is_closed: boolean;
    is_24_hours: boolean;
    open_time: string;
    close_time: string;
    crosses_midnight: boolean;
    session_index: number;
}

const DAY_NAMES = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

const DEFAULT_HOURS: OperatingHourDraft[] = [1, 2, 3, 4, 5, 6, 0].map((dow) => ({
    day_of_week: dow,
    is_closed: false,
    is_24_hours: false,
    open_time: '15:00',
    close_time: '23:00',
    crosses_midnight: false,
    session_index: 0,
}));

const STEPS = [
    { id: 1, title: 'Basic Information', desc: 'Branch identity & status', icon: Store },
    { id: 2, title: 'Address & Contact', desc: 'UK address & phone', icon: MapPin },
    { id: 3, title: 'Opening Hours', desc: 'Europe/London schedule', icon: Clock },
    { id: 4, title: 'Service Preferences', desc: 'Channels & dining', icon: Utensils },
    { id: 5, title: 'Review & Save', desc: 'Confirm & create', icon: Check },
] as const;

const SERVICES = [
    { key: 'service_dine_in', label: 'Dine-in', desc: 'Table service & open bills', icon: Utensils, bg: 'bg-[#C5D9A5]' },
    { key: 'service_takeaway', label: 'Takeaway', desc: 'Walk-in counter orders', icon: ShoppingBag, bg: 'bg-[#F2D0BA]' },
    { key: 'service_collection', label: 'Collection', desc: 'Scheduled pickup orders', icon: Package, bg: 'bg-[#EADAA6]' },
    { key: 'service_telephone', label: 'Telephone', desc: 'Phone-in customer orders', icon: Phone, bg: 'bg-[#D1E2E9]' },
    { key: 'service_delivery', label: 'Delivery', desc: 'Local driver dispatch', icon: Truck, bg: 'bg-[#C0DFCD]' },
] as const;

export interface BranchEditable {
    id: string;
    name: string;
    display_name?: string;
    code: string;
    description?: string | null;
    status: string;
    is_main_branch: boolean;
    address_line_1: string | null;
    city: string | null;
    postcode: string | null;
    country: string;
    telephone: string | null;
    email?: string | null;
    timezone: string;
    version: number;
}

export function BranchFormWorkspace({
    open,
    onOpenChange,
    branch = null,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    branch?: BranchEditable | null;
}) {
    const isEdit = Boolean(branch);
    const [step, setStep] = useState(1);

    const form = useForm({
        name: branch?.name ?? '',
        display_name: branch?.display_name ?? '',
        code: branch?.code ?? '',
        description: branch?.description ?? '',
        status: branch?.status ?? 'active',
        is_main_branch: branch?.is_main_branch ?? false,
        address_line_1: branch?.address_line_1 ?? '',
        address_line_2: '',
        city: branch?.city ?? '',
        county: '',
        postcode: branch?.postcode ?? '',
        country: branch?.country ?? 'United Kingdom',
        telephone: branch?.telephone ?? '',
        secondary_telephone: '',
        email: branch?.email ?? '',
        timezone: branch?.timezone ?? 'Europe/London',
        version: branch?.version ?? 1,
        operating_hours: DEFAULT_HOURS,
        settings: {
            service_dine_in: true,
            service_takeaway: true,
            service_collection: true,
            service_telephone: false,
            service_delivery: false,
        } as Record<string, boolean>,
    });

    const updateHour = (dow: number, patch: Partial<OperatingHourDraft>) => {
        const next = form.data.operating_hours.map((h) => (h.day_of_week === dow ? { ...h, ...patch } : h));
        form.setData('operating_hours', next);
    };

    const copyMondayToAll = () => {
        const mon = form.data.operating_hours.find((h) => h.day_of_week === 1);
        if (!mon) return;
        form.setData(
            'operating_hours',
            form.data.operating_hours.map((h) => ({ ...mon, day_of_week: h.day_of_week })),
        );
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (isEdit && branch) {
            form.patch(`/restaurant/branches/${branch.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success('Branch updated successfully.');
                    onOpenChange(false);
                    setStep(1);
                },
                onError: () => {
                    toast.error('Please fix the validation errors before saving.');
                },
            });
            return;
        }
        form.post('/restaurant/branches', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Branch created successfully.');
                onOpenChange(false);
                setStep(1);
                form.reset();
            },
            onError: () => {
                toast.error('Please fix the validation errors before saving.');
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[85dvh] w-[94vw] max-w-[1040px] sm:max-w-[1040px] flex-col overflow-hidden rounded-[22px] border-[#E8E4DA] bg-[#FAF8F3] p-0 shadow-2xl dark:border-[#293326] dark:bg-[#0D120E]">
                {/* Fixed Header */}
                <DialogHeader className="flex flex-row items-center gap-3 border-b border-[#E8E4DA] bg-[#F8F5F0] px-6 py-4 dark:border-[#293326] dark:bg-[#171F16]">
                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#C5D9A5] text-[#203324]">
                        <Building2 className="h-5 w-5" />
                    </span>
                    <div>
                        <DialogTitle className="text-lg font-semibold">
                            {isEdit ? `Edit ${branch?.name}` : 'Add Restaurant Branch'}
                        </DialogTitle>
                        <p className="text-xs text-[#73776C] dark:text-[#9FA99B]">
                            {isEdit ? 'Update branch details, schedule, and preferences.' : 'Set up a new restaurant location, schedule, and service preferences.'}
                        </p>
                    </div>
                </DialogHeader>

                {/* Two-column Body */}
                <div className="grid flex-1 overflow-hidden md:grid-cols-[240px_1fr]">
                    {/* Left Step Navigation */}
                    <div className="hidden flex-col gap-1.5 border-r border-[#E8E4DA] bg-[#F1EEE5]/70 p-4 md:flex dark:border-[#293326] dark:bg-[#171F16]/60">
                        {STEPS.map((s) => {
                            const Icon = s.icon;
                            const active = step === s.id;
                            const done = step > s.id;
                            return (
                                <button
                                    key={s.id}
                                    type="button"
                                    onClick={() => setStep(s.id)}
                                    className={`flex items-center gap-3 rounded-xl px-3 py-2.5 text-left transition ${
                                        active
                                            ? 'bg-[#24432B] text-[#F8F5EB] shadow-sm dark:bg-[#CADFA4] dark:text-[#20301D]'
                                            : 'text-[#73776C] hover:bg-[#E8E4DA]/60 dark:text-[#9FA99B] dark:hover:bg-[#20291D]'
                                    }`}
                                >
                                    <span
                                        className={`flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs ${
                                            active
                                                ? 'bg-white/20'
                                                : done
                                                  ? 'bg-[#C5D9A5] text-[#203324]'
                                                  : 'bg-[#E8E4DA] dark:bg-[#293326]'
                                        }`}
                                    >
                                        {done ? <Check className="h-3.5 w-3.5" /> : <Icon className="h-3.5 w-3.5" />}
                                    </span>
                                    <div>
                                        <div className="text-xs font-semibold">{s.title}</div>
                                        <div className="text-[10px] opacity-80">{s.desc}</div>
                                    </div>
                                </button>
                            );
                        })}
                    </div>

                    {/* Right Scrollable Form Body */}
                    <form id="branch-wizard-form" onSubmit={handleSubmit} className="overflow-y-auto p-6">
                        <AnimatePresence mode="wait">
                            <motion.div
                                key={step}
                                initial={{ opacity: 0, x: 10 }}
                                animate={{ opacity: 1, x: 0 }}
                                exit={{ opacity: 0, x: -10 }}
                                transition={{ duration: 0.2 }}
                                className="space-y-4"
                            >
                                {step === 1 && (
                                    <div className="space-y-4">
                                        <div className="grid gap-4 md:grid-cols-2">
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="wiz-name">Branch Name *</Label>
                                                <Input
                                                    id="wiz-name"
                                                    value={form.data.name}
                                                    onChange={(e) => form.setData('name', e.target.value)}
                                                    placeholder="e.g. Southampton Main Branch"
                                                    required
                                                />
                                                <InputError message={form.errors.name} />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="wiz-code">Branch Code (optional)</Label>
                                                <Input
                                                    id="wiz-code"
                                                    value={form.data.code}
                                                    onChange={(e) => form.setData('code', e.target.value)}
                                                    placeholder="e.g. SOT-001"
                                                />
                                                <InputError message={form.errors.code} />
                                            </div>
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="wiz-desc">Description</Label>
                                            <Input
                                                id="wiz-desc"
                                                value={form.data.description}
                                                onChange={(e) => form.setData('description', e.target.value)}
                                                placeholder="Short description of this location"
                                            />
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => form.setData('is_main_branch', !form.data.is_main_branch)}
                                            className={`flex w-full items-start gap-3 rounded-xl border p-4 text-left transition ${
                                                form.data.is_main_branch
                                                    ? 'border-[#536B43] bg-[#C5D9A5]/35 dark:border-[#CADFA4] dark:bg-[#294732]/40'
                                                    : 'border-[#E8E4DA] bg-[#F8F5F0] dark:border-[#293326] dark:bg-[#171F16]'
                                            }`}
                                        >
                                            <span className="mt-0.5 flex h-5 w-5 items-center justify-center rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#20301D]">
                                                {form.data.is_main_branch && <Check className="h-3 w-3" />}
                                            </span>
                                            <div>
                                                <div className="text-sm font-semibold">Set as main branch</div>
                                                <div className="text-xs text-[#73776C] dark:text-[#9FA99B]">
                                                    Designate this location as your primary restaurant branch.
                                                </div>
                                            </div>
                                        </button>
                                    </div>
                                )}

                                {step === 2 && (
                                    <div className="grid gap-4 md:grid-cols-2">
                                        <div className="grid gap-1.5 md:col-span-2">
                                            <Label htmlFor="wiz-addr1">Address Line 1</Label>
                                            <Input
                                                id="wiz-addr1"
                                                value={form.data.address_line_1}
                                                onChange={(e) => form.setData('address_line_1', e.target.value)}
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="wiz-city">Town / City</Label>
                                            <Input
                                                id="wiz-city"
                                                value={form.data.city}
                                                onChange={(e) => form.setData('city', e.target.value)}
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="wiz-postcode">UK Postcode</Label>
                                            <Input
                                                id="wiz-postcode"
                                                value={form.data.postcode}
                                                onChange={(e) => form.setData('postcode', e.target.value)}
                                                placeholder="SO14 0JD"
                                            />
                                            <InputError message={form.errors.postcode} />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="wiz-tel">Telephone</Label>
                                            <Input
                                                id="wiz-tel"
                                                value={form.data.telephone}
                                                onChange={(e) => form.setData('telephone', e.target.value)}
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="wiz-email">Branch Email</Label>
                                            <Input
                                                id="wiz-email"
                                                type="email"
                                                value={form.data.email}
                                                onChange={(e) => form.setData('email', e.target.value)}
                                            />
                                        </div>
                                    </div>
                                )}

                                {step === 3 && (
                                    <div className="space-y-3">
                                        <div className="flex items-center justify-between">
                                            <span className="text-xs font-medium text-[#73776C]">
                                                Schedule Timezone: Europe/London
                                            </span>
                                            <Button type="button" variant="outline" size="sm" onClick={copyMondayToAll} className="rounded-full text-xs">
                                                Copy Monday to all days
                                            </Button>
                                        </div>
                                        <div className="space-y-2">
                                            {form.data.operating_hours.map((h) => (
                                                <div
                                                    key={h.day_of_week}
                                                    className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E8E4DA] bg-[#F8F5F0] px-3 py-2 text-xs dark:border-[#293326] dark:bg-[#171F16]"
                                                >
                                                    <span className="w-24 font-semibold">{DAY_NAMES[h.day_of_week]}</span>
                                                    <label className="flex items-center gap-1.5">
                                                        <input
                                                            type="checkbox"
                                                            checked={!h.is_closed}
                                                            onChange={(e) => updateHour(h.day_of_week, { is_closed: !e.target.checked })}
                                                        />
                                                        <span>{h.is_closed ? 'Closed' : 'Open'}</span>
                                                    </label>
                                                    {!h.is_closed && (
                                                        <div className="flex items-center gap-2">
                                                            <Input
                                                                type="time"
                                                                value={h.open_time}
                                                                onChange={(e) => updateHour(h.day_of_week, { open_time: e.target.value })}
                                                                className="h-8 w-28"
                                                            />
                                                            <span>to</span>
                                                            <Input
                                                                type="time"
                                                                value={h.close_time}
                                                                onChange={(e) =>
                                                                    updateHour(h.day_of_week, {
                                                                        close_time: e.target.value,
                                                                        crosses_midnight: e.target.value <= h.open_time,
                                                                    })
                                                                }
                                                                className="h-8 w-28"
                                                            />
                                                            {h.crosses_midnight && (
                                                                <span className="rounded-full bg-[#EADAA6] px-2 py-0.5 text-[10px] font-medium text-[#20251F]">
                                                                    Next day
                                                                </span>
                                                            )}
                                                        </div>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                {step === 4 && (
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        {SERVICES.map((svc) => {
                                            const Icon = svc.icon;
                                            const selected = Boolean(form.data.settings[svc.key]);
                                            return (
                                                <button
                                                    key={svc.key}
                                                    type="button"
                                                    onClick={() =>
                                                        form.setData('settings', {
                                                            ...form.data.settings,
                                                            [svc.key]: !selected,
                                                        })
                                                    }
                                                    className={`flex items-center gap-3 rounded-xl border p-3.5 text-left transition ${
                                                        selected
                                                            ? 'border-[#536B43] bg-[#C5D9A5]/35 dark:border-[#CADFA4] dark:bg-[#294732]/40'
                                                            : 'border-[#E8E4DA] bg-[#F8F5F0] dark:border-[#293326] dark:bg-[#171F16]'
                                                    }`}
                                                >
                                                    <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ${svc.bg} text-[#203324]`}>
                                                        <Icon className="h-4 w-4" />
                                                    </span>
                                                    <div className="flex-1">
                                                        <div className="text-xs font-semibold">{svc.label}</div>
                                                        <div className="text-[11px] text-[#73776C] dark:text-[#9FA99B]">{svc.desc}</div>
                                                    </div>
                                                    {selected && <Check className="h-4 w-4 text-[#24432B] dark:text-[#CADFA4]" />}
                                                </button>
                                            );
                                        })}
                                    </div>
                                )}

                                {step === 5 && (
                                    <div className="space-y-3 rounded-xl border border-[#E8E4DA] bg-[#F8F5F0] p-4 text-xs dark:border-[#293326] dark:bg-[#171F16]">
                                        <div className="flex justify-between">
                                            <span className="text-[#73776C]">Branch Name</span>
                                            <span className="font-semibold">{form.data.name || '—'}</span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-[#73776C]">Code</span>
                                            <span className="font-semibold">{form.data.code || 'Auto-generated'}</span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-[#73776C]">Address</span>
                                            <span className="font-semibold">
                                                {[form.data.address_line_1, form.data.city, form.data.postcode].filter(Boolean).join(', ') || '—'}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-[#73776C]">Main Branch</span>
                                            <span className="font-semibold">{form.data.is_main_branch ? 'Yes' : 'No'}</span>
                                        </div>
                                    </div>
                                )}
                            </motion.div>
                        </AnimatePresence>
                    </form>
                </div>

                {/* Fixed Footer */}
                <div className="flex items-center justify-between border-t border-[#E8E4DA] bg-[#F8F5F0] px-6 py-3.5 dark:border-[#293326] dark:bg-[#171F16]">
                    <Button
                        type="button"
                        variant="outline"
                        disabled={step === 1}
                        onClick={() => setStep((s) => Math.max(1, s - 1))}
                        className="gap-1.5 rounded-full"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        Previous
                    </Button>
                    <span className="text-xs text-[#73776C]">Step {step} of 5</span>
                    {step < 5 ? (
                        <Button
                            key="continue-btn"
                            type="button"
                            onClick={() => setStep((s) => Math.min(5, s + 1))}
                            className="gap-1.5 rounded-full bg-[#24432B] text-[#F8F5EB] hover:bg-[#305638] dark:bg-[#CADFA4] dark:text-[#20301D]"
                        >
                            Continue
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Button>
                    ) : (
                        <Button
                            key="submit-btn"
                            type="submit"
                            form="branch-wizard-form"
                            disabled={form.processing}
                            className="gap-1.5 rounded-full bg-[#24432B] text-[#F8F5EB] hover:bg-[#305638] dark:bg-[#CADFA4] dark:text-[#20301D]"
                        >
                            <Check className="h-3.5 w-3.5" />
                            {isEdit ? 'Save Changes' : 'Create Branch'}
                        </Button>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}
