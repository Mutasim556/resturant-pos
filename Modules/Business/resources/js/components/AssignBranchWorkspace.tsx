import { useForm } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { Building2, Check, CheckCircle2, Clock, Star, User, X } from 'lucide-react';
import { useEffect, useState } from 'react';

export interface AssignmentBranchOption {
    id: string;
    name: string;
    code: string;
    status: string;
}

export interface AssignmentEmployeeOption {
    id: string;
    first_name: string;
    last_name: string;
    employee_code: string;
    job_title: string;
    primary_branch_id: string | null;
}

const STEPS = [
    { id: 1, title: 'Select Employee', icon: User },
    { id: 2, title: 'Select Branches', icon: Building2 },
    { id: 3, title: 'Access Configuration', icon: Clock },
    { id: 4, title: 'Review & Save', icon: CheckCircle2 },
];

interface AssignBranchWorkspaceProps {
    open: boolean;
    onClose: () => void;
    employees: AssignmentEmployeeOption[];
    branches: AssignmentBranchOption[];
    preselectedEmployeeId?: string;
}

export function AssignBranchWorkspace({
    open,
    onClose,
    employees,
    branches,
    preselectedEmployeeId = '',
}: AssignBranchWorkspaceProps) {
    const [step, setStep] = useState(1);

    const form = useForm({
        employee_id: preselectedEmployeeId,
        branch_ids: [] as string[],
        primary_branch_id: '',
        assignment_type: 'permanent' as 'permanent' | 'temporary',
        starts_at: '',
        ends_at: '',
        assignment_reason: '',
    });

    useEffect(() => {
        if (open) {
            setStep(preselectedEmployeeId ? 2 : 1);
            form.setData({
                employee_id: preselectedEmployeeId,
                branch_ids: [],
                primary_branch_id: '',
                assignment_type: 'permanent',
                starts_at: '',
                ends_at: '',
                assignment_reason: '',
            });
            form.clearErrors();
        }
    }, [open, preselectedEmployeeId]);

    if (!open) return null;

    const selectedEmployee = employees.find((e) => e.id === form.data.employee_id);

    const toggleBranch = (branchId: string) => {
        const current = form.data.branch_ids;
        const next = current.includes(branchId) ? current.filter((id) => id !== branchId) : [...current, branchId];
        form.setData('branch_ids', next);
        if (next.length === 1 && !form.data.primary_branch_id) {
            form.setData('primary_branch_id', next[0]);
        }
    };

    const handleSubmit = () => {
        form.post('/restaurant/branch-assignments', {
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
                        <h2 className="text-lg font-semibold">Assign Employee to Branches</h2>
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
                                            active
                                                ? 'bg-[#1C452C] text-white shadow-sm dark:bg-[#2E5A3E]'
                                                : 'text-muted-foreground hover:bg-muted hover:text-foreground'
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
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        {employees.map((emp) => {
                                            const selected = form.data.employee_id === emp.id;
                                            return (
                                                <button
                                                    key={emp.id}
                                                    type="button"
                                                    onClick={() => form.setData('employee_id', emp.id)}
                                                    className={`flex items-center justify-between rounded-2xl border p-3.5 text-left transition ${
                                                        selected
                                                            ? 'border-[#1C452C] bg-[#DCECC1]/40 dark:border-[#86D7B5] dark:bg-[#205C47]/30'
                                                            : 'border-border hover:bg-muted/40'
                                                    }`}
                                                >
                                                    <div>
                                                        <p className="text-sm font-semibold">
                                                            {emp.first_name} {emp.last_name}
                                                        </p>
                                                        <p className="text-xs text-muted-foreground">
                                                            {emp.employee_code} · {emp.job_title}
                                                        </p>
                                                    </div>
                                                    {selected && <Check className="h-4 w-4 text-[#1C452C] dark:text-[#86D7B5]" />}
                                                </button>
                                            );
                                        })}
                                    </div>
                                )}

                                {step === 2 && (
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        {branches.map((branch) => {
                                            const selected = form.data.branch_ids.includes(branch.id);
                                            return (
                                                <button
                                                    key={branch.id}
                                                    type="button"
                                                    onClick={() => toggleBranch(branch.id)}
                                                    className={`flex items-center justify-between rounded-2xl border p-4 text-left transition ${
                                                        selected
                                                            ? 'border-[#1C452C] bg-[#D1FAE5]/40 dark:border-[#86D7B5] dark:bg-[#205C47]/30'
                                                            : 'border-border hover:bg-muted/40'
                                                    }`}
                                                >
                                                    <div>
                                                        <p className="text-sm font-semibold">{branch.name}</p>
                                                        <p className="text-xs text-muted-foreground">{branch.code}</p>
                                                    </div>
                                                    {selected && <Check className="h-4 w-4 text-[#1C452C] dark:text-[#86D7B5]" />}
                                                </button>
                                            );
                                        })}
                                    </div>
                                )}

                                {step === 3 && (
                                    <div className="space-y-4">
                                        <div className="grid grid-cols-2 gap-3">
                                            <button
                                                type="button"
                                                onClick={() => form.setData('assignment_type', 'permanent')}
                                                className={`rounded-2xl border p-3.5 text-left ${
                                                    form.data.assignment_type === 'permanent' ? 'border-[#1C452C] bg-[#DCECC1]/40' : 'border-border'
                                                }`}
                                            >
                                                <p className="text-sm font-semibold">Permanent Access</p>
                                                <p className="text-xs text-muted-foreground">Ongoing location access until revoked.</p>
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => form.setData('assignment_type', 'temporary')}
                                                className={`rounded-2xl border p-3.5 text-left ${
                                                    form.data.assignment_type === 'temporary' ? 'border-[#1C452C] bg-[#DCECC1]/40' : 'border-border'
                                                }`}
                                            >
                                                <p className="text-sm font-semibold">Temporary Access</p>
                                                <p className="text-xs text-muted-foreground">Time-bounded UTC validity interval.</p>
                                            </button>
                                        </div>

                                        {form.data.assignment_type === 'temporary' && (
                                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                                <div>
                                                    <label className="mb-1 block text-xs font-medium">Start Date & Time</label>
                                                    <input
                                                        type="datetime-local"
                                                        value={form.data.starts_at}
                                                        onChange={(e) => form.setData('starts_at', e.target.value)}
                                                        className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                    />
                                                </div>
                                                <div>
                                                    <label className="mb-1 block text-xs font-medium">End Date & Time</label>
                                                    <input
                                                        type="datetime-local"
                                                        value={form.data.ends_at}
                                                        onChange={(e) => form.setData('ends_at', e.target.value)}
                                                        className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                    />
                                                    {form.errors.ends_at && <p className="mt-1 text-xs text-destructive">{form.errors.ends_at}</p>}
                                                </div>
                                            </div>
                                        )}

                                        {form.data.branch_ids.length > 0 && (
                                            <div>
                                                <label className="mb-2 flex items-center gap-1.5 text-xs font-medium">
                                                    <Star className="h-3.5 w-3.5 text-amber-500" />
                                                    Primary Branch
                                                </label>
                                                <div className="flex flex-wrap gap-2">
                                                    {branches
                                                        .filter((b) => form.data.branch_ids.includes(b.id))
                                                        .map((b) => (
                                                            <button
                                                                key={b.id}
                                                                type="button"
                                                                onClick={() => form.setData('primary_branch_id', b.id)}
                                                                className={`rounded-full border px-3 py-1 text-xs font-medium ${
                                                                    form.data.primary_branch_id === b.id
                                                                        ? 'border-[#1C452C] bg-[#1C452C] text-white'
                                                                        : 'border-border hover:bg-muted'
                                                                }`}
                                                            >
                                                                {b.name}
                                                            </button>
                                                        ))}
                                                </div>
                                            </div>
                                        )}

                                        <div>
                                            <label className="mb-1 block text-xs font-medium">Assignment Reason</label>
                                            <input
                                                type="text"
                                                value={form.data.assignment_reason}
                                                onChange={(e) => form.setData('assignment_reason', e.target.value)}
                                                placeholder="Optional reason"
                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                            />
                                        </div>
                                    </div>
                                )}

                                {step === 4 && (
                                    <div className="space-y-3 rounded-2xl border border-border bg-muted/20 p-5 text-sm">
                                        <h3 className="font-semibold">Review Branch Assignment</h3>
                                        <p>
                                            Employee:{' '}
                                            <strong>
                                                {selectedEmployee ? `${selectedEmployee.first_name} ${selectedEmployee.last_name}` : 'None selected'}
                                            </strong>
                                        </p>
                                        <p>
                                            Selected Branches: <strong>{form.data.branch_ids.length}</strong>
                                        </p>
                                        <p>
                                            Type: <strong className="capitalize">{form.data.assignment_type}</strong>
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
                            {form.processing ? 'Saving...' : 'Save Branch Assignments'}
                        </button>
                    )}
                </div>
            </motion.div>
        </div>
    );
}
