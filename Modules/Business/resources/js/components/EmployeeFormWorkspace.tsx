import { useForm } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { Briefcase, Building2, Check, CheckCircle2, KeyRound, Upload, User, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { EmployeeBranchSummary, EmployeeRecord } from './EmployeeCard';

const JOB_TITLES = [
    'Restaurant Manager',
    'Assistant Manager',
    'Supervisor',
    'Cashier',
    'Chef',
    'Kitchen Staff',
    'Waiter / Waitress',
    'Delivery Driver',
    'Inventory Assistant',
    'Accountant',
    'Cleaner',
];

const EMPLOYMENT_TYPES = [
    { value: 'full_time', label: 'Full-time' },
    { value: 'part_time', label: 'Part-time' },
    { value: 'temporary', label: 'Temporary' },
    { value: 'casual', label: 'Casual' },
    { value: 'contractor', label: 'Contractor' },
    { value: 'other', label: 'Other' },
];

const STEPS = [
    { id: 1, title: 'Personal Information', icon: User },
    { id: 2, title: 'Employment Details', icon: Briefcase },
    { id: 3, title: 'Branch Assignment', icon: Building2 },
    { id: 4, title: 'System Access', icon: KeyRound },
    { id: 5, title: 'Review & Save', icon: CheckCircle2 },
];

interface EmployeeFormWorkspaceProps {
    open: boolean;
    onClose: () => void;
    employee: EmployeeRecord | null;
    branches: EmployeeBranchSummary[];
    nextEmployeeCode: string;
}

export function EmployeeFormWorkspace({
    open,
    onClose,
    employee,
    branches,
    nextEmployeeCode,
}: EmployeeFormWorkspaceProps) {
    const isEdit = Boolean(employee);
    const [step, setStep] = useState(1);
    const [photoPreview, setPhotoPreview] = useState<string | null>(null);

    const form = useForm({
        version: employee?.version ?? 1,
        employee_code: employee?.employee_code ?? nextEmployeeCode,
        first_name: employee?.first_name ?? '',
        last_name: employee?.last_name ?? '',
        display_name: employee?.display_name ?? '',
        work_email: employee?.work_email ?? '',
        telephone: employee?.telephone ?? '',
        secondary_telephone: employee?.secondary_telephone ?? '',
        job_title: employee?.job_title ?? 'Cashier',
        employment_type: employee?.employment_type ?? 'full_time',
        employment_status: employee?.employment_status ?? 'active',
        joined_at: employee?.joined_at ?? '',
        internal_notes: employee?.internal_notes ?? '',
        primary_branch_id: employee?.primary_branch_id ?? '',
        additional_branch_ids: employee?.branches?.map((b) => b.id) ?? ([] as string[]),
        photo: null as File | null,
        create_login: false,
        login_email: '',
        login_password: '',
        login_enabled: true,
    });

    useEffect(() => {
        if (open) {
            setStep(1);
            setPhotoPreview(employee?.profile_photo_path ? `/restaurant/employees/${employee.id}/photo` : null);
            form.setData({
                version: employee?.version ?? 1,
                employee_code: employee?.employee_code ?? nextEmployeeCode,
                first_name: employee?.first_name ?? '',
                last_name: employee?.last_name ?? '',
                display_name: employee?.display_name ?? '',
                work_email: employee?.work_email ?? '',
                telephone: employee?.telephone ?? '',
                secondary_telephone: employee?.secondary_telephone ?? '',
                job_title: employee?.job_title ?? 'Cashier',
                employment_type: employee?.employment_type ?? 'full_time',
                employment_status: employee?.employment_status ?? 'active',
                joined_at: employee?.joined_at ?? '',
                internal_notes: employee?.internal_notes ?? '',
                primary_branch_id: employee?.primary_branch_id ?? '',
                additional_branch_ids: employee?.branches?.map((b) => b.id) ?? [],
                photo: null,
                create_login: false,
                login_email: '',
                login_password: '',
                login_enabled: true,
            });
            form.clearErrors();
        }
    }, [open, employee, nextEmployeeCode]);

    if (!open) return null;

    const handlePhotoChange = (file: File | null) => {
        form.setData('photo', file);
        if (file) {
            const reader = new FileReader();
            reader.onload = () => setPhotoPreview(String(reader.result));
            reader.readAsDataURL(file);
        }
    };

    const toggleAdditionalBranch = (branchId: string) => {
        const current = form.data.additional_branch_ids;
        if (current.includes(branchId)) {
            form.setData('additional_branch_ids', current.filter((id) => id !== branchId));
        } else {
            form.setData('additional_branch_ids', [...current, branchId]);
        }
    };

    const handleSubmit = () => {
        if (isEdit && employee) {
            form.post(`/restaurant/employees/${employee.id}?_method=PATCH`, {
                forceFormData: true,
                onSuccess: () => onClose(),
            });
        } else {
            form.post('/restaurant/employees', {
                forceFormData: true,
                onSuccess: () => onClose(),
            });
        }
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm">
            <motion.div
                initial={{ opacity: 0, scale: 0.96, y: 12 }}
                animate={{ opacity: 1, scale: 1, y: 0 }}
                exit={{ opacity: 0, scale: 0.96, y: 12 }}
                transition={{ duration: 0.25 }}
                className="flex max-h-[85dvh] w-full max-w-[1040px] flex-col overflow-hidden rounded-[22px] border border-border bg-background shadow-2xl"
            >
                <div className="flex items-center justify-between border-b border-border px-6 py-4">
                    <div>
                        <h2 className="text-lg font-semibold text-foreground">
                            {isEdit ? `Edit Employee · ${employee?.first_name} ${employee?.last_name}` : 'Add New Employee'}
                        </h2>
                        <p className="text-xs text-muted-foreground">
                            Step {step} of {STEPS.length} — {STEPS[step - 1].title}
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-full p-2 text-muted-foreground transition hover:bg-muted hover:text-foreground"
                        aria-label="Close workspace"
                    >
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
                                        <span
                                            className={`flex h-7 w-7 shrink-0 items-center justify-center rounded-lg ${
                                                active
                                                    ? 'bg-white/20 text-white'
                                                    : completed
                                                      ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                                      : 'bg-background text-muted-foreground'
                                            }`}
                                        >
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
                                className="space-y-5"
                            >
                                {step === 1 && (
                                    <div className="space-y-5">
                                        <div className="flex items-center gap-4 rounded-2xl border border-dashed border-border bg-muted/20 p-4">
                                            {photoPreview ? (
                                                <img src={photoPreview} alt="Preview" className="h-16 w-16 rounded-2xl object-cover" />
                                            ) : (
                                                <div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-[#DCECC1] text-lg font-bold text-[#1C452C]">
                                                    {(form.data.first_name[0] ?? 'E').toUpperCase()}
                                                    {(form.data.last_name[0] ?? 'M').toUpperCase()}
                                                </div>
                                            )}
                                            <div className="space-y-1">
                                                <label className="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#1C452C] px-4 py-1.5 text-xs font-medium text-white transition hover:bg-[#14301E]">
                                                    <Upload className="h-3.5 w-3.5" />
                                                    Upload Photograph
                                                    <input
                                                        type="file"
                                                        accept="image/png,image/jpeg,image/webp"
                                                        className="hidden"
                                                        onChange={(e) => handlePhotoChange(e.target.files?.[0] ?? null)}
                                                    />
                                                </label>
                                                <p className="text-xs text-muted-foreground">PNG, JPEG or WebP up to 2MB.</p>
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <div>
                                                <label className="mb-1 block text-xs font-medium">First Name *</label>
                                                <input
                                                    type="text"
                                                    value={form.data.first_name}
                                                    onChange={(e) => form.setData('first_name', e.target.value)}
                                                    className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                />
                                                {form.errors.first_name && <p className="mt-1 text-xs text-destructive">{form.errors.first_name}</p>}
                                            </div>
                                            <div>
                                                <label className="mb-1 block text-xs font-medium">Last Name *</label>
                                                <input
                                                    type="text"
                                                    value={form.data.last_name}
                                                    onChange={(e) => form.setData('last_name', e.target.value)}
                                                    className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                />
                                                {form.errors.last_name && <p className="mt-1 text-xs text-destructive">{form.errors.last_name}</p>}
                                            </div>
                                            <div>
                                                <label className="mb-1 block text-xs font-medium">Display Name</label>
                                                <input
                                                    type="text"
                                                    value={form.data.display_name}
                                                    onChange={(e) => form.setData('display_name', e.target.value)}
                                                    placeholder="Optional preferred name"
                                                    className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label className="mb-1 block text-xs font-medium">Work Email</label>
                                                <input
                                                    type="email"
                                                    value={form.data.work_email}
                                                    onChange={(e) => form.setData('work_email', e.target.value)}
                                                    className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                />
                                                {form.errors.work_email && <p className="mt-1 text-xs text-destructive">{form.errors.work_email}</p>}
                                            </div>
                                            <div>
                                                <label className="mb-1 block text-xs font-medium">Telephone</label>
                                                <input
                                                    type="text"
                                                    value={form.data.telephone}
                                                    onChange={(e) => form.setData('telephone', e.target.value)}
                                                    className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                )}

                                {step === 2 && (
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="mb-1 block text-xs font-medium">Employee Code *</label>
                                            <input
                                                type="text"
                                                value={form.data.employee_code}
                                                onChange={(e) => form.setData('employee_code', e.target.value.toUpperCase())}
                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm font-mono"
                                            />
                                            {form.errors.employee_code && <p className="mt-1 text-xs text-destructive">{form.errors.employee_code}</p>}
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-medium">Job Title *</label>
                                            <select
                                                value={form.data.job_title}
                                                onChange={(e) => form.setData('job_title', e.target.value)}
                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                            >
                                                {JOB_TITLES.map((t) => (
                                                    <option key={t} value={t}>
                                                        {t}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-medium">Employment Type *</label>
                                            <select
                                                value={form.data.employment_type}
                                                onChange={(e) => form.setData('employment_type', e.target.value)}
                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                            >
                                                {EMPLOYMENT_TYPES.map((t) => (
                                                    <option key={t.value} value={t.value}>
                                                        {t.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-medium">Joining Date</label>
                                            <input
                                                type="date"
                                                value={form.data.joined_at}
                                                onChange={(e) => form.setData('joined_at', e.target.value)}
                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                            />
                                        </div>
                                        <div className="sm:col-span-2">
                                            <label className="mb-1 block text-xs font-medium">Internal Notes</label>
                                            <textarea
                                                rows={3}
                                                value={form.data.internal_notes}
                                                onChange={(e) => form.setData('internal_notes', e.target.value)}
                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                            />
                                        </div>
                                    </div>
                                )}

                                {step === 3 && (
                                    <div className="space-y-4">
                                        <div>
                                            <label className="mb-2 block text-xs font-medium">Primary Branch</label>
                                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                {branches.map((branch) => {
                                                    const selected = form.data.primary_branch_id === branch.id;
                                                    return (
                                                        <button
                                                            key={branch.id}
                                                            type="button"
                                                            onClick={() => form.setData('primary_branch_id', selected ? '' : branch.id)}
                                                            className={`flex items-center justify-between rounded-2xl border p-3 text-left transition ${
                                                                selected
                                                                    ? 'border-[#1C452C] bg-[#DCECC1]/40 dark:border-[#86D7B5] dark:bg-[#205C47]/30'
                                                                    : 'border-border hover:bg-muted/40'
                                                            }`}
                                                        >
                                                            <div>
                                                                <p className="text-sm font-medium">{branch.name}</p>
                                                                <p className="text-xs text-muted-foreground">{branch.code}</p>
                                                            </div>
                                                            {selected && <Check className="h-4 w-4 text-[#1C452C] dark:text-[#86D7B5]" />}
                                                        </button>
                                                    );
                                                })}
                                                {branches.length === 0 && (
                                                    <p className="text-sm text-muted-foreground">No active branches configured yet.</p>
                                                )}
                                            </div>
                                        </div>

                                        {branches.length > 0 && (
                                            <div>
                                                <label className="mb-2 block text-xs font-medium">Additional Accessible Branches</label>
                                                <div className="flex flex-wrap gap-2">
                                                    {branches.map((branch) => {
                                                        const active = form.data.additional_branch_ids.includes(branch.id);
                                                        return (
                                                            <button
                                                                key={branch.id}
                                                                type="button"
                                                                onClick={() => toggleAdditionalBranch(branch.id)}
                                                                className={`rounded-full border px-3 py-1 text-xs font-medium transition ${
                                                                    active
                                                                        ? 'border-[#1C452C] bg-[#1C452C] text-white dark:border-[#86D7B5] dark:bg-[#2E5A3E]'
                                                                        : 'border-border bg-background hover:bg-muted'
                                                                }`}
                                                            >
                                                                {branch.name}
                                                            </button>
                                                        );
                                                    })}
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {step === 4 && (
                                    <div className="space-y-4">
                                        {isEdit ? (
                                            <div className="rounded-2xl border border-border bg-muted/30 p-4 text-sm">
                                                {employee?.user ? (
                                                    <p>
                                                        Linked login account: <strong>{employee.user.email}</strong> ({employee.user.status}). Use the
                                                        Employee Profile page to enable or disable login access.
                                                    </p>
                                                ) : (
                                                    <p>This employee is currently a Profile Only record without a system login.</p>
                                                )}
                                            </div>
                                        ) : (
                                            <>
                                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                    <button
                                                        type="button"
                                                        onClick={() => form.setData('create_login', false)}
                                                        className={`rounded-2xl border p-4 text-left transition ${
                                                            !form.data.create_login
                                                                ? 'border-[#1C452C] bg-[#DCECC1]/40 dark:border-[#86D7B5] dark:bg-[#205C47]/30'
                                                                : 'border-border'
                                                        }`}
                                                    >
                                                        <p className="text-sm font-semibold">Profile Only</p>
                                                        <p className="text-xs text-muted-foreground">No system login account required.</p>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => form.setData('create_login', true)}
                                                        className={`rounded-2xl border p-4 text-left transition ${
                                                            form.data.create_login
                                                                ? 'border-[#1C452C] bg-[#DCECC1]/40 dark:border-[#86D7B5] dark:bg-[#205C47]/30'
                                                                : 'border-border'
                                                        }`}
                                                    >
                                                        <p className="text-sm font-semibold">Create System Login</p>
                                                        <p className="text-xs text-muted-foreground">
                                                            Provision a non-admin login account (RBAC roles pending R014).
                                                        </p>
                                                    </button>
                                                </div>

                                                {form.data.create_login && (
                                                    <div className="grid grid-cols-1 gap-4 rounded-2xl border border-border p-4 sm:grid-cols-2">
                                                        <div>
                                                            <label className="mb-1 block text-xs font-medium">Login Email *</label>
                                                            <input
                                                                type="email"
                                                                value={form.data.login_email}
                                                                onChange={(e) => form.setData('login_email', e.target.value)}
                                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                            />
                                                            {form.errors.login_email && (
                                                                <p className="mt-1 text-xs text-destructive">{form.errors.login_email}</p>
                                                            )}
                                                        </div>
                                                        <div>
                                                            <label className="mb-1 block text-xs font-medium">Temporary Password *</label>
                                                            <input
                                                                type="password"
                                                                value={form.data.login_password}
                                                                onChange={(e) => form.setData('login_password', e.target.value)}
                                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                                            />
                                                            {form.errors.login_password && (
                                                                <p className="mt-1 text-xs text-destructive">{form.errors.login_password}</p>
                                                            )}
                                                        </div>
                                                    </div>
                                                )}
                                            </>
                                        )}
                                    </div>
                                )}

                                {step === 5 && (
                                    <div className="space-y-4 rounded-2xl border border-border bg-muted/20 p-5 text-sm">
                                        <h3 className="font-semibold">Review Employee Details</h3>
                                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            <div>
                                                <span className="text-xs text-muted-foreground">Name</span>
                                                <p className="font-medium">
                                                    {form.data.first_name} {form.data.last_name}
                                                </p>
                                            </div>
                                            <div>
                                                <span className="text-xs text-muted-foreground">Employee Code</span>
                                                <p className="font-mono font-medium">{form.data.employee_code}</p>
                                            </div>
                                            <div>
                                                <span className="text-xs text-muted-foreground">Job Title</span>
                                                <p className="font-medium">{form.data.job_title}</p>
                                            </div>
                                            <div>
                                                <span className="text-xs text-muted-foreground">System Access</span>
                                                <p className="font-medium">
                                                    {isEdit
                                                        ? employee?.user
                                                            ? `Linked (${employee.user.email})`
                                                            : 'Profile Only'
                                                        : form.data.create_login
                                                          ? `Create Login (${form.data.login_email})`
                                                          : 'Profile Only'}
                                                </p>
                                            </div>
                                        </div>
                                        {form.errors.version && <p className="text-xs text-destructive">{form.errors.version}</p>}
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
                        className="rounded-full border border-border px-4 py-2 text-sm font-medium transition hover:bg-muted"
                    >
                        {step > 1 ? 'Previous' : 'Cancel'}
                    </button>

                    {step < STEPS.length ? (
                        <button
                            type="button"
                            onClick={() => setStep(step + 1)}
                            className="rounded-full bg-[#1C452C] px-5 py-2 text-sm font-medium text-white transition hover:bg-[#14301E] dark:bg-[#2E5A3E]"
                        >
                            Next Step
                        </button>
                    ) : (
                        <button
                            type="button"
                            disabled={form.processing}
                            onClick={handleSubmit}
                            className="rounded-full bg-[#1C452C] px-6 py-2 text-sm font-medium text-white transition hover:bg-[#14301E] disabled:opacity-50 dark:bg-[#2E5A3E]"
                        >
                            {form.processing ? 'Saving...' : isEdit ? 'Save Changes' : 'Create Employee'}
                        </button>
                    )}
                </div>
            </motion.div>
        </div>
    );
}
