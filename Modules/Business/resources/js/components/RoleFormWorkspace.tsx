import { useForm } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { AlertTriangle, Check, CheckCircle2, ChevronDown, ChevronRight, Lock, Search, Shield, ShieldCheck, X } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import type { PermissionRecord, RoleRecord } from './RoleCard';

const COLOUR_OPTIONS = ['violet', 'sage', 'blue', 'mint', 'amber', 'peach', 'cyan', 'rose'];

const STEPS = [
    { id: 1, title: 'Role Information', icon: Shield },
    { id: 2, title: 'Permission Selection', icon: Lock },
    { id: 3, title: 'Access Restrictions', icon: ShieldCheck },
    { id: 4, title: 'Review & Save', icon: CheckCircle2 },
];

interface RoleFormWorkspaceProps {
    open: boolean;
    onClose: () => void;
    role: RoleRecord | null;
    permissions: PermissionRecord[];
}

export function RoleFormWorkspace({ open, onClose, role, permissions }: RoleFormWorkspaceProps) {
    const isEdit = Boolean(role);
    const [step, setStep] = useState(1);
    const [permSearch, setPermSearch] = useState('');
    const [expandedModules, setExpandedModules] = useState<Record<string, boolean>>({});

    const form = useForm({
        version: role?.version ?? 1,
        name: role?.name ?? '',
        description: role?.description ?? '',
        colour_variant: role?.colour_variant ?? 'violet',
        icon: role?.icon ?? 'shield',
        status: (role?.status === 'inactive' ? 'inactive' : 'active') as 'active' | 'inactive',
        permission_ids: role?.permissions?.map((p) => p.id) ?? ([] as number[]),
    });

    useEffect(() => {
        if (open) {
            setStep(1);
            setPermSearch('');
            form.setData({
                version: role?.version ?? 1,
                name: role?.name ?? '',
                description: role?.description ?? '',
                colour_variant: role?.colour_variant ?? 'violet',
                icon: role?.icon ?? 'shield',
                status: role?.status === 'inactive' ? 'inactive' : 'active',
                permission_ids: role?.permissions?.map((p) => p.id) ?? [],
            });
            form.clearErrors();
        }
    }, [open, role]);

    const availablePermissions = useMemo(() => permissions.filter((p) => p.is_available), [permissions]);

    const groupedPermissions = useMemo(() => {
        const q = permSearch.trim().toLowerCase();
        const filtered = q
            ? permissions.filter(
                  (p) =>
                      p.display_name.toLowerCase().includes(q) ||
                      p.name.toLowerCase().includes(q) ||
                      p.module.toLowerCase().includes(q),
              )
            : permissions;

        const map: Record<string, PermissionRecord[]> = {};
        for (const p of filtered) {
            if (!map[p.module]) map[p.module] = [];
            map[p.module].push(p);
        }
        return map;
    }, [permissions, permSearch]);

    if (!open) return null;

    const togglePermission = (id: number) => {
        const current = form.data.permission_ids;
        form.setData(
            'permission_ids',
            current.includes(id) ? current.filter((pid) => pid !== id) : [...current, id],
        );
    };

    const toggleModule = (perms: PermissionRecord[]) => {
        const eligibleIds = perms.filter((p) => p.is_available).map((p) => p.id);
        const allSelected = eligibleIds.every((id) => form.data.permission_ids.includes(id));
        if (allSelected) {
            form.setData(
                'permission_ids',
                form.data.permission_ids.filter((id) => !eligibleIds.includes(id)),
            );
        } else {
            form.setData('permission_ids', Array.from(new Set([...form.data.permission_ids, ...eligibleIds])));
        }
    };

    const handleSubmit = () => {
        if (isEdit && role) {
            form.patch(`/restaurant/roles/${role.id}`, { onSuccess: () => onClose() });
        } else {
            form.post('/restaurant/roles', { onSuccess: () => onClose() });
        }
    };

    const selectedSensitive = availablePermissions.filter(
        (p) => form.data.permission_ids.includes(p.id) && (p.risk_level === 'high' || p.risk_level === 'critical'),
    );

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
            <motion.div
                initial={{ opacity: 0, scale: 0.96, y: 12 }}
                animate={{ opacity: 1, scale: 1, y: 0 }}
                exit={{ opacity: 0, scale: 0.96, y: 12 }}
                transition={{ duration: 0.25 }}
                className="flex max-h-[85dvh] w-full max-w-[1080px] flex-col overflow-hidden rounded-[22px] border border-border bg-background shadow-2xl"
            >
                <div className="flex items-center justify-between border-b border-border px-6 py-4">
                    <div>
                        <h2 className="text-lg font-semibold">{isEdit ? `Edit Role · ${role?.name}` : 'Create Custom Role'}</h2>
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
                                className="space-y-5"
                            >
                                {step === 1 && (
                                    <div className="space-y-4">
                                        <div>
                                            <label className="mb-1 block text-xs font-medium">Role Name *</label>
                                            <input
                                                type="text"
                                                value={form.data.name}
                                                onChange={(e) => form.setData('name', e.target.value)}
                                                placeholder="e.g. Senior Cashier"
                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                            />
                                            {form.errors.name && <p className="mt-1 text-xs text-destructive">{form.errors.name}</p>}
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-medium">Description</label>
                                            <textarea
                                                rows={3}
                                                value={form.data.description}
                                                onChange={(e) => form.setData('description', e.target.value)}
                                                className="w-full rounded-xl border border-border bg-background px-3 py-2 text-sm"
                                            />
                                        </div>
                                        <div>
                                            <label className="mb-2 block text-xs font-medium">Colour Variant</label>
                                            <div className="flex flex-wrap gap-2">
                                                {COLOUR_OPTIONS.map((c) => (
                                                    <button
                                                        key={c}
                                                        type="button"
                                                        onClick={() => form.setData('colour_variant', c)}
                                                        className={`rounded-full border px-3 py-1 text-xs font-medium capitalize transition ${
                                                            form.data.colour_variant === c
                                                                ? 'border-[#1C452C] bg-[#1C452C] text-white'
                                                                : 'border-border hover:bg-muted'
                                                        }`}
                                                    >
                                                        {c}
                                                    </button>
                                                ))}
                                            </div>
                                        </div>
                                    </div>
                                )}

                                {step === 2 && (
                                    <div className="space-y-4">
                                        <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-muted/20 p-3">
                                            <div className="text-xs font-medium">
                                                Selected permissions:{' '}
                                                <span className="font-bold text-foreground">
                                                    {form.data.permission_ids.length} of {availablePermissions.length}
                                                </span>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        form.setData(
                                                            'permission_ids',
                                                            availablePermissions.map((p) => p.id),
                                                        )
                                                    }
                                                    className="rounded-full border border-border px-3 py-1 text-xs font-medium hover:bg-muted"
                                                >
                                                    Select All Eligible
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => form.setData('permission_ids', [])}
                                                    className="rounded-full border border-border px-3 py-1 text-xs font-medium hover:bg-muted"
                                                >
                                                    Clear All
                                                </button>
                                            </div>
                                        </div>

                                        <div className="relative">
                                            <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                                            <input
                                                type="text"
                                                value={permSearch}
                                                onChange={(e) => setPermSearch(e.target.value)}
                                                placeholder="Search permissions by name or identifier..."
                                                className="w-full rounded-full border border-border bg-background py-2 pr-3 pl-9 text-sm"
                                            />
                                        </div>

                                        <div className="space-y-3">
                                            {Object.entries(groupedPermissions).map(([moduleName, perms]) => {
                                                const isExpanded = expandedModules[moduleName] ?? true;
                                                const eligible = perms.filter((p) => p.is_available);
                                                const selectedCount = eligible.filter((p) => form.data.permission_ids.includes(p.id)).length;

                                                return (
                                                    <div key={moduleName} className="overflow-hidden rounded-2xl border border-border">
                                                        <div className="flex items-center justify-between bg-muted/30 px-4 py-3">
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    setExpandedModules((prev) => ({
                                                                        ...prev,
                                                                        [moduleName]: !isExpanded,
                                                                    }))
                                                                }
                                                                className="flex items-center gap-2 text-sm font-semibold"
                                                            >
                                                                {isExpanded ? <ChevronDown className="h-4 w-4" /> : <ChevronRight className="h-4 w-4" />}
                                                                {moduleName}
                                                                <span className="text-xs font-normal text-muted-foreground">
                                                                    ({selectedCount}/{eligible.length})
                                                                </span>
                                                            </button>
                                                            {eligible.length > 0 && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => toggleModule(perms)}
                                                                    className="text-xs font-medium text-[#1C452C] hover:underline dark:text-[#86D7B5]"
                                                                >
                                                                    {selectedCount === eligible.length ? 'Deselect Group' : 'Select Group'}
                                                                </button>
                                                            )}
                                                        </div>

                                                        {isExpanded && (
                                                            <div className="divide-y divide-border/60 p-2">
                                                                {perms.map((p) => {
                                                                    const checked = form.data.permission_ids.includes(p.id);
                                                                    return (
                                                                        <label
                                                                            key={p.id}
                                                                            className={`flex items-start gap-3 rounded-xl p-2.5 text-sm ${
                                                                                p.is_available ? 'cursor-pointer hover:bg-muted/30' : 'opacity-50'
                                                                            }`}
                                                                        >
                                                                            <input
                                                                                type="checkbox"
                                                                                disabled={!p.is_available}
                                                                                checked={checked}
                                                                                onChange={() => togglePermission(p.id)}
                                                                                className="mt-1 h-4 w-4 rounded"
                                                                            />
                                                                            <div className="flex-1">
                                                                                <div className="flex items-center gap-2">
                                                                                    <span className="font-medium">{p.display_name}</span>
                                                                                    <span className="font-mono text-[11px] text-muted-foreground">
                                                                                        {p.name}
                                                                                    </span>
                                                                                    {!p.is_available && (
                                                                                        <span className="rounded-full bg-muted px-2 py-0.5 text-[10px]">
                                                                                            Future Module
                                                                                        </span>
                                                                                    )}
                                                                                </div>
                                                                                {p.description && (
                                                                                    <p className="text-xs text-muted-foreground">{p.description}</p>
                                                                                )}
                                                                            </div>
                                                                        </label>
                                                                    );
                                                                })}
                                                            </div>
                                                        )}
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    </div>
                                )}

                                {step === 3 && (
                                    <div className="space-y-4 rounded-2xl border border-border bg-muted/20 p-5 text-sm">
                                        <h3 className="font-semibold">Approved Access Boundaries</h3>
                                        <ul className="list-disc space-y-2 pl-5 text-xs text-muted-foreground">
                                            <li>Roles are scoped to the authorised restaurant business.</li>
                                            <li>Branch access is enforced at the employee-branch assignment level.</li>
                                            <li>Future monetary approval limits (discounts, refunds) will be configured in POS modules.</li>
                                        </ul>
                                    </div>
                                )}

                                {step === 4 && (
                                    <div className="space-y-4 rounded-2xl border border-border bg-muted/20 p-5 text-sm">
                                        <h3 className="font-semibold">Review Role Configuration</h3>
                                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            <div>
                                                <span className="text-xs text-muted-foreground">Role Name</span>
                                                <p className="font-medium">{form.data.name || '—'}</p>
                                            </div>
                                            <div>
                                                <span className="text-xs text-muted-foreground">Permissions Selected</span>
                                                <p className="font-medium">{form.data.permission_ids.length}</p>
                                            </div>
                                        </div>
                                        {selectedSensitive.length > 0 && (
                                            <div className="flex items-start gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-200">
                                                <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
                                                <div>
                                                    <strong>Sensitive Permissions Included:</strong>{' '}
                                                    {selectedSensitive.map((p) => p.display_name).join(', ')}
                                                </div>
                                            </div>
                                        )}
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
                            {form.processing ? 'Saving...' : isEdit ? 'Save Changes' : 'Create Role'}
                        </button>
                    )}
                </div>
            </motion.div>
        </div>
    );
}
