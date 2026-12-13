import { useForm } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { Building2, Check, CheckCircle2, MonitorSmartphone, ShieldCheck, X } from 'lucide-react';
import { useEffect, useState } from 'react';

const DEVICE_TYPES = [
    { value: 'pos_terminal', label: 'POS Terminal', desc: 'Fixed billing counter terminal.' },
    { value: 'mobile_pos', label: 'Mobile POS', desc: 'Handheld or tablet POS.' },
    { value: 'kitchen_display', label: 'Kitchen Display', desc: 'Kitchen order display screen.' },
    { value: 'customer_display', label: 'Customer Display', desc: 'Customer-facing order screen.' },
    { value: 'admin_device', label: 'Administration Device', desc: 'Back-office management station.' },
    { value: 'collection_display', label: 'Collection Display', desc: 'Order collection status board.' },
    { value: 'kiosk', label: 'Self-Service Kiosk', desc: 'Customer self-ordering kiosk.' },
    { value: 'branch_server', label: 'Branch Server', desc: 'Local branch server node.' },
];

const STEPS = [
    { id: 1, title: 'Device Information', icon: MonitorSmartphone },
    { id: 2, title: 'Branch & Counter', icon: Building2 },
    { id: 3, title: 'Registration & Security', icon: ShieldCheck },
    { id: 4, title: 'Review & Generate', icon: CheckCircle2 },
];

interface DeviceFormWorkspaceProps {
    open: boolean;
    onClose: () => void;
    branches: { id: string; name: string; code: string }[];
    counters: { id: string; branch_id: string; name: string; code: string }[];
}

export function DeviceFormWorkspace({ open, onClose, branches, counters }: DeviceFormWorkspaceProps) {
    const [step, setStep] = useState(1);

    const form = useForm({
        branch_id: branches[0]?.id ?? '',
        counter_id: '',
        code: '',
        name: '',
        device_type: 'pos_terminal',
        location_description: '',
    });

    useEffect(() => {
        if (open) {
            setStep(1);
            form.setData({
                branch_id: branches[0]?.id ?? '',
                counter_id: '',
                code: '',
                name: '',
                device_type: 'pos_terminal',
                location_description: '',
            });
            form.clearErrors();
        }
    }, [open]);

    if (!open) return null;

    const branchCounters = counters.filter((c) => c.branch_id === form.data.branch_id);

    const handleSubmit = () => {
        form.post('/restaurant/devices', {
            onSuccess: () => onClose(),
        });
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
                        <h2 className="text-lg font-semibold">Register New Device</h2>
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
                                                <label className="mb-1 block text-xs font-medium">Device Name *</label>
                                                <input
                                                    type="text"
                                                    value={form.data.name}
                                                    onChange={(e) => form.setData('name', e.target.value)}
                                                    placeholder="e.g. Front Counter iPad"
                                                    className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                />
                                                {form.errors.name && <p className="mt-1 text-xs text-destructive">{form.errors.name}</p>}
                                            </div>
                                            <div>
                                                <label className="mb-1 block text-xs font-medium">Device Code (auto if blank)</label>
                                                <input
                                                    type="text"
                                                    value={form.data.code}
                                                    onChange={(e) => form.setData('code', e.target.value.toUpperCase())}
                                                    placeholder="DEV-001"
                                                    className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm font-mono"
                                                />
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                            {DEVICE_TYPES.map((t) => (
                                                <button
                                                    key={t.value}
                                                    type="button"
                                                    onClick={() => form.setData('device_type', t.value)}
                                                    className={`rounded-2xl border p-3 text-left transition ${
                                                        form.data.device_type === t.value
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
                                )}

                                {step === 2 && (
                                    <div className="space-y-4">
                                        <div>
                                            <label className="mb-2 block text-xs font-medium">Branch *</label>
                                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                                {branches.map((b) => (
                                                    <button
                                                        key={b.id}
                                                        type="button"
                                                        onClick={() => {
                                                            form.setData('branch_id', b.id);
                                                            form.setData('counter_id', '');
                                                        }}
                                                        className={`flex items-center justify-between rounded-2xl border p-3 text-left ${
                                                            form.data.branch_id === b.id ? 'border-[#1C452C] bg-[#D1FAE5]/40' : 'border-border'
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

                                        <div>
                                            <label className="mb-1 block text-xs font-medium">Assigned Billing Counter (optional)</label>
                                            <select
                                                value={form.data.counter_id}
                                                onChange={(e) => form.setData('counter_id', e.target.value)}
                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                            >
                                                <option value="">No counter assigned</option>
                                                {branchCounters.map((c) => (
                                                    <option key={c.id} value={c.id}>
                                                        {c.name} ({c.code})
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>
                                )}

                                {step === 3 && (
                                    <div className="space-y-3 rounded-2xl border border-border bg-muted/20 p-5 text-sm">
                                        <h3 className="font-semibold">Security & Pairing Policy</h3>
                                        <ul className="list-disc space-y-1.5 pl-5 text-xs text-muted-foreground">
                                            <li>Generates an 8-character single-use pairing code valid for 5 minutes.</li>
                                            <li>Target device must submit the code at `/device/register` and await administrator approval.</li>
                                            <li>Credentials are stored as SHA-256 digests and issued via HttpOnly cookies.</li>
                                        </ul>
                                    </div>
                                )}

                                {step === 4 && (
                                    <div className="space-y-3 rounded-2xl border border-border bg-muted/20 p-5 text-sm">
                                        <h3 className="font-semibold">Review Device Registration</h3>
                                        <p>
                                            Device Name: <strong>{form.data.name || '—'}</strong>
                                        </p>
                                        <p>
                                            Type: <strong className="capitalize">{form.data.device_type.replace('_', ' ')}</strong>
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
                            {form.processing ? 'Generating...' : 'Create Registration'}
                        </button>
                    )}
                </div>
            </motion.div>
        </div>
    );
}
