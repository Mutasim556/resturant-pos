import { useForm } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { Building2, Check, CheckCircle2, Monitor, Settings, Users, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { CounterRecord } from './CounterCard';

const COUNTER_TYPES = [
    { value: 'main_billing', label: 'Main Billing Counter', desc: 'Primary front-of-house POS counter.' },
    { value: 'takeaway', label: 'Takeaway Counter', desc: 'Dedicated takeaway order desk.' },
    { value: 'dine_in', label: 'Dine-in Counter', desc: 'Table service & floor billing.' },
    { value: 'collection', label: 'Collection Counter', desc: 'Online & click-and-collect handoff.' },
    { value: 'telephone', label: 'Telephone Counter', desc: 'Phone order entry station.' },
    { value: 'mobile_pos', label: 'Mobile POS Counter', desc: 'Tablet or handheld terminal.' },
    { value: 'backup', label: 'Backup Counter', desc: 'Overflow or contingency counter.' },
];

const SERVICE_CHANNELS = ['dine_in', 'takeaway', 'collection', 'telephone', 'delivery'];

const STEPS = [
    { id: 1, title: 'Counter Information', icon: Monitor },
    { id: 2, title: 'Branch & Location', icon: Building2 },
    { id: 3, title: 'Operational Preferences', icon: Settings },
    { id: 4, title: 'Employee Access', icon: Users },
    { id: 5, title: 'Review & Save', icon: CheckCircle2 },
];

interface CounterFormWorkspaceProps {
    open: boolean;
    onClose: () => void;
    counter: CounterRecord | null;
    branches: { id: string; name: string; code: string; status: string }[];
    employees: { id: string; first_name: string; last_name: string; employee_code: string; job_title: string }[];
}

export function CounterFormWorkspace({ open, onClose, counter, branches, employees }: CounterFormWorkspaceProps) {
    const isEdit = Boolean(counter);
    const [step, setStep] = useState(1);

    const form = useForm({
        version: counter?.version ?? 1,
        branch_id: counter?.branch_id ?? branches[0]?.id ?? '',
        code: counter?.code ?? '',
        name: counter?.name ?? '',
        display_name: counter?.display_name ?? '',
        description: counter?.description ?? '',
        counter_type: counter?.counter_type ?? 'main_billing',
        location_description: counter?.location_description ?? '',
        status: (counter?.status === 'inactive' ? 'inactive' : 'active') as 'active' | 'inactive',
        is_default: counter?.is_default ?? false,
        settings: {
            channels: (counter?.settings?.channels as string[]) ?? ['dine_in', 'takeaway'],
        },
        employee_ids: [] as string[],
    });

    useEffect(() => {
        if (open) {
            setStep(1);
            form.setData({
                version: counter?.version ?? 1,
                branch_id: counter?.branch_id ?? branches[0]?.id ?? '',
                code: counter?.code ?? '',
                name: counter?.name ?? '',
                display_name: counter?.display_name ?? '',
                description: counter?.description ?? '',
                counter_type: counter?.counter_type ?? 'main_billing',
                location_description: counter?.location_description ?? '',
                status: counter?.status === 'inactive' ? 'inactive' : 'active',
                is_default: counter?.is_default ?? false,
                settings: {
                    channels: (counter?.settings?.channels as string[]) ?? ['dine_in', 'takeaway'],
                },
                employee_ids: [],
            });
            form.clearErrors();
        }
    }, [open, counter]);

    if (!open) return null;

    const toggleChannel = (ch: string) => {
        const current = form.data.settings.channels;
        const next = current.includes(ch) ? current.filter((c) => c !== ch) : [...current, ch];
        form.setData('settings', { ...form.data.settings, channels: next });
    };

    const toggleEmployee = (id: string) => {
        const current = form.data.employee_ids;
        form.setData('employee_ids', current.includes(id) ? current.filter((e) => e !== id) : [...current, id]);
    };

    const handleSubmit = () => {
        if (isEdit && counter) {
            form.patch(`/restaurant/counters/${counter.id}`, { onSuccess: () => onClose() });
        } else {
            form.post('/restaurant/counters', { onSuccess: () => onClose() });
        }
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
            <motion.div
                initial={{ opacity: 0, scale: 0.96, y: 12 }}
                animate={{ opacity: 1, scale: 1, y: 0 }}
                exit={{ opacity: 0, scale: 0.96, y: 12 }}
                transition={{ duration: 0.25 }}
                className="flex max-h-[85dvh] w-full max-w-[1040px] flex-col overflow-hidden rounded-[22px] border border-border bg-background shadow-2xl"
            >
                <div className="flex items-center justify-between border-b border-border px-6 py-4">
                    <div>
                        <h2 className="text-lg font-semibold">{isEdit ? `Edit Counter · ${counter?.name}` : 'Add Billing Counter'}</h2>
                        <p className="text-xs text-muted-foreground">
                            Step {step} of {STEPS.length} — {STEPS[step - 1].title}
                        </p>
                    </div>
                    <button type="button" onClick={onClose} className="rounded-full p-2 text-muted-foreground hover:bg-muted">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <div className="flex min-h-0 flex-1 flex-col md:flex-row">
                    <aside className="w-full border-b border-border bg-muted/30 p-4 md:w-64 md:border-r md:border-b-0">
                        <nav className="flex flex-row gap-2 overflow-x-auto md:flex-col">
                            {STEPS.map((s) => {
                                const Icon = s.icon;
                                const active = step === s.id;
                                const completed = step > s.id;
                                return (
                                    <button
                                        key={s.id}
                                        type="button"
                                        onClick={() => setStep(s.id)}
                                        className={`flex items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium transition ${
                                            active ? 'bg-[#1C452C] text-white shadow-sm' : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                        }`}
                                    >
                                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/15">
                                            {completed ? <Check className="h-4 w-4" /> : <Icon className="h-4 w-4" />}
                                        </span>
                                        <span className="whitespace-nowrap">{s.title}</span>
                                    </button>
                                );
                            })}
                        </nav>
                    </aside>

                    <div className="flex-1 overflow-y-auto p-6">
                        <AnimatePresence mode="wait">
                            <motion.div
                                key={step}
                                initial={{ opacity: 0, x: 10 }}
                                animate={{ opacity: 1, x: 0 }}
                                exit={{ opacity: 0, x: -10 }}
                                transition={{ duration: 0.18 }}
                                className="space-y-4"
                            >
                                {step === 1 && (
                                    <div className="space-y-4">
                                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <div>
                                                <label className="mb-1 block text-xs font-medium">Counter Name *</label>
                                                <input
                                                    type="text"
                                                    value={form.data.name}
                                                    onChange={(e) => form.setData('name', e.target.value)}
                                                    placeholder="e.g. Front Counter 1"
                                                    className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                />
                                                {form.errors.name && <p className="mt-1 text-xs text-destructive">{form.errors.name}</p>}
                                            </div>
                                            <div>
                                                <label className="mb-1 block text-xs font-medium">Counter Code (auto if blank)</label>
                                                <input
                                                    type="text"
                                                    value={form.data.code}
                                                    onChange={(e) => form.setData('code', e.target.value.toUpperCase())}
                                                    placeholder="CTR-001"
                                                    className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm font-mono"
                                                />
                                            </div>
                                        </div>

                                        <div>
                                            <label className="mb-2 block text-xs font-medium">Counter Type</label>
                                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                                {COUNTER_TYPES.map((t) => (
                                                    <button
                                                        key={t.value}
                                                        type="button"
                                                        onClick={() => form.setData('counter_type', t.value)}
                                                        className={`rounded-2xl border p-3 text-left transition ${
                                                            form.data.counter_type === t.value
                                                                ? 'border-[#1C452C] bg-[#DCECC1]/40 dark:border-[#86D7B5] dark:bg-[#205C47]/30'
                                                                : 'border-border hover:bg-muted/40'
                                                        }`}
                                                    >
                                                        <p className="text-sm font-semibold">{t.label}</p>
                                                        <p className="text-xs text-muted-foreground">{t.desc}</p>
                                                    </button>
                                                ))}
                                            </div>
                                        </div>
                                    </div>
                                )}

                                {step === 2 && (
                                    <div className="space-y-4">
                                        {!isEdit && (
                                            <div>
                                                <label className="mb-2 block text-xs font-medium">Branch *</label>
                                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                    {branches.map((b) => (
                                                        <button
                                                            key={b.id}
                                                            type="button"
                                                            onClick={() => form.setData('branch_id', b.id)}
                                                            className={`flex items-center justify-between rounded-2xl border p-3.5 text-left ${
                                                                form.data.branch_id === b.id
                                                                    ? 'border-[#1C452C] bg-[#D1FAE5]/40'
                                                                    : 'border-border'
                                                            }`}
                                                        >
                                                            <div>
                                                                <p className="text-sm font-semibold">{b.name}</p>
                                                                <p className="text-xs text-muted-foreground">{b.code}</p>
                                                            </div>
                                                            {form.data.branch_id === b.id && <Check className="h-4 w-4 text-[#1C452C]" />}
                                                        </button>
                                                    ))}
                                                </div>
                                            </div>
                                        )}

                                        <div>
                                            <label className="mb-1 block text-xs font-medium">Physical Location Description</label>
                                            <input
                                                type="text"
                                                value={form.data.location_description}
                                                onChange={(e) => form.setData('location_description', e.target.value)}
                                                placeholder="e.g. Front entrance, Collection desk"
                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                            />
                                        </div>

                                        <label className="flex items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={form.data.is_default}
                                                onChange={(e) => form.setData('is_default', e.target.checked)}
                                                className="h-4 w-4 rounded"
                                            />
                                            Designate as default counter for this branch
                                        </label>
                                    </div>
                                )}

                                {step === 3 && (
                                    <div className="space-y-4">
                                        <label className="block text-xs font-medium">Permitted Service Channels</label>
                                        <div className="flex flex-wrap gap-2">
                                            {SERVICE_CHANNELS.map((ch) => {
                                                const active = form.data.settings.channels.includes(ch);
                                                return (
                                                    <button
                                                        key={ch}
                                                        type="button"
                                                        onClick={() => toggleChannel(ch)}
                                                        className={`rounded-full border px-3.5 py-1.5 text-xs font-medium capitalize ${
                                                            active ? 'border-[#1C452C] bg-[#1C452C] text-white' : 'border-border hover:bg-muted'
                                                        }`}
                                                    >
                                                        {ch.replace('_', ' ')}
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    </div>
                                )}

                                {step === 4 && (
                                    <div className="space-y-3">
                                        <p className="text-xs text-muted-foreground">Select employees authorised to operate this counter.</p>
                                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                            {employees.map((emp) => {
                                                const selected = form.data.employee_ids.includes(emp.id);
                                                return (
                                                    <button
                                                        key={emp.id}
                                                        type="button"
                                                        onClick={() => toggleEmployee(emp.id)}
                                                        className={`flex items-center justify-between rounded-2xl border p-3 text-left ${
                                                            selected ? 'border-[#1C452C] bg-[#DCECC1]/40' : 'border-border'
                                                        }`}
                                                    >
                                                        <div>
                                                            <p className="text-sm font-medium">
                                                                {emp.first_name} {emp.last_name}
                                                            </p>
                                                            <p className="text-xs text-muted-foreground">
                                                                {emp.employee_code} · {emp.job_title}
                                                            </p>
                                                        </div>
                                                        {selected && <Check className="h-4 w-4 text-[#1C452C]" />}
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    </div>
                                )}

                                {step === 5 && (
                                    <div className="space-y-3 rounded-2xl border border-border bg-muted/20 p-5 text-sm">
                                        <h3 className="font-semibold">Review Billing Counter</h3>
                                        <p>
                                            Name: <strong>{form.data.name || '—'}</strong>
                                        </p>
                                        <p>
                                            Type: <strong className="capitalize">{form.data.counter_type.replace('_', ' ')}</strong>
                                        </p>
                                        <p>
                                            Default Counter: <strong>{form.data.is_default ? 'Yes' : 'No'}</strong>
                                        </p>
                                    </div>
                                )}
                            </motion.div>
                        </AnimatePresence>
                    </div>
                </div>

                <div className="flex items-center justify-between border-t border-border px-6 py-4">
                    <button
                        type="button"
                        onClick={() => (step > 1 ? setStep(step - 1) : onClose())}
                        className="rounded-full border border-border px-4 py-2 text-sm font-medium hover:bg-muted"
                    >
                        {step > 1 ? 'Previous' : 'Cancel'}
                    </button>
                    {step < STEPS.length ? (
                        <button
                            type="button"
                            onClick={() => setStep(step + 1)}
                            className="rounded-full bg-[#1C452C] px-5 py-2 text-sm font-medium text-white hover:bg-[#14301E]"
                        >
                            Next Step
                        </button>
                    ) : (
                        <button
                            type="button"
                            disabled={form.processing}
                            onClick={handleSubmit}
                            className="rounded-full bg-[#1C452C] px-6 py-2 text-sm font-medium text-white hover:bg-[#14301E] disabled:opacity-50"
                        >
                            {form.processing ? 'Saving...' : isEdit ? 'Save Changes' : 'Create Counter'}
                        </button>
                    )}
                </div>
            </motion.div>
        </div>
    );
}
