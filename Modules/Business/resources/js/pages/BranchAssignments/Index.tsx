import { Head, router } from '@inertiajs/react';
import { Building2, Clock, GitBranch, History, Plus, Search, ShieldAlert, Users, XCircle } from 'lucide-react';
import { useState } from 'react';
import { AnimatedEntityCard } from '@/components/shared/animated-entity-card';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { EntityCardHeader } from '@/components/shared/entity-card-header';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';
import { AssignBranchWorkspace, type AssignmentBranchOption, type AssignmentEmployeeOption } from '../../components/AssignBranchWorkspace';

interface AssignmentItem {
    id: string;
    branch_id: string;
    assignment_type: 'permanent' | 'temporary';
    is_primary: boolean;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
    branch?: { id: string; name: string; code: string } | null;
    employee?: { id: string; first_name: string; last_name: string; employee_code: string; job_title: string } | null;
}

interface EmployeeWithAssignments extends AssignmentEmployeeOption {
    employment_status: string;
    primary_branch?: { id: string; name: string; code: string } | null;
    branch_assignments?: AssignmentItem[];
}

interface HistoryEntry {
    id: string;
    action: string;
    created_at: string;
    actor?: { id: number; name: string; email: string } | null;
}

interface BranchAssignmentsIndexProps {
    employees: EmployeeWithAssignments[];
    branches: AssignmentBranchOption[];
    assignments: AssignmentItem[];
    history: HistoryEntry[];
    metrics: {
        assigned_employees: number;
        active_assignments: number;
        multi_branch_employees: number;
        unassigned_employees: number;
    };
    filters: {
        tab: string;
        search: string;
    };
    hasBusiness: boolean;
}

const TABS = [
    { key: 'employees', label: 'By Employee' },
    { key: 'branches', label: 'By Branch' },
    { key: 'unassigned', label: 'Unassigned' },
    { key: 'temporary', label: 'Temporary Access' },
    { key: 'history', label: 'Assignment History' },
];

export default function BranchAssignmentsIndex({
    employees,
    branches,
    assignments,
    history,
    metrics,
    filters,
    hasBusiness,
}: BranchAssignmentsIndexProps) {
    const [tab, setTab] = useState(filters.tab || 'employees');
    const [search, setSearch] = useState(filters.search || '');
    const [wizardOpen, setWizardOpen] = useState(false);
    const [preselectedEmployeeId, setPreselectedEmployeeId] = useState('');

    const filteredEmployees = employees.filter((e) => {
        if (tab === 'unassigned' && (e.branch_assignments?.length ?? 0) > 0) return false;
        if (!search) return true;
        const q = search.toLowerCase();
        return (
            `${e.first_name} ${e.last_name}`.toLowerCase().includes(q) ||
            e.employee_code.toLowerCase().includes(q) ||
            e.job_title.toLowerCase().includes(q)
        );
    });

    const temporaryAssignments = assignments.filter((a) => a.assignment_type === 'temporary');

    return (
        <RestaurantLayout breadcrumbs={[{ title: 'Branch Assignments', href: '/restaurant/branch-assignments' }]}>
            <Head title="Branch Assignments" />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title="Branch Assignments"
                    description="Manage employee access across your restaurant locations."
                    primaryAction={
                        <button
                            type="button"
                            disabled={!hasBusiness}
                            onClick={() => {
                                setPreselectedEmployeeId('');
                                setWizardOpen(true);
                            }}
                            className="inline-flex items-center gap-2 rounded-full bg-[#1C452C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#14301E] disabled:opacity-50 dark:bg-[#2E5A3E] dark:hover:bg-[#3A704E]"
                        >
                            <Plus className="h-4 w-4" />
                            Assign Employees
                        </button>
                    }
                />

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Assigned Employees" value={metrics.assigned_employees} icon={Users} variant="violet" index={0} />
                    <ColorfulMetricCard title="Active Assignments" value={metrics.active_assignments} icon={GitBranch} variant="emerald" index={1} />
                    <ColorfulMetricCard title="Multi-Branch Employees" value={metrics.multi_branch_employees} icon={Building2} variant="blue" index={2} />
                    <ColorfulMetricCard title="Unassigned Employees" value={metrics.unassigned_employees} icon={ShieldAlert} variant="amber" index={3} />
                </div>

                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-sm lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-wrap items-center gap-1.5 rounded-full bg-muted p-1">
                        {TABS.map((t) => (
                            <button
                                key={t.key}
                                type="button"
                                onClick={() => setTab(t.key)}
                                className={`rounded-full px-3.5 py-1.5 text-xs font-medium transition ${
                                    tab === t.key ? 'bg-[#1C452C] text-white shadow-sm dark:bg-[#2E5A3E]' : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                {t.label}
                            </button>
                        ))}
                    </div>

                    <div className="relative min-w-[220px]">
                        <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search employee or code..."
                            className="w-full rounded-full border border-border bg-background py-1.5 pr-3 pl-9 text-sm"
                        />
                    </div>
                </div>

                {(tab === 'employees' || tab === 'unassigned') && (
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {filteredEmployees.map((emp, idx) => (
                            <AnimatedEntityCard key={emp.id} index={idx} variant={idx % 2 === 0 ? 'sage' : 'blue'}>
                                <EntityCardHeader
                                    variant={idx % 2 === 0 ? 'sage' : 'blue'}
                                    icon={Users}
                                    title={`${emp.first_name} ${emp.last_name}`}
                                    subtitle={`${emp.employee_code} · ${emp.job_title}`}
                                    badge={<StatusBadge label={emp.employment_status} variant="success" />}
                                />
                                <div className="flex flex-1 flex-col gap-3 p-4 text-xs">
                                    <div className="flex flex-wrap gap-1.5">
                                        {emp.branch_assignments && emp.branch_assignments.length > 0 ? (
                                            emp.branch_assignments.map((a) => (
                                                <span
                                                    key={a.id}
                                                    className="inline-flex items-center gap-1 rounded-full border border-border bg-muted/50 px-2.5 py-1 font-medium"
                                                >
                                                    {a.branch?.name} {a.is_primary && '(Primary)'}
                                                    <button
                                                        type="button"
                                                        onClick={() => router.post(`/restaurant/branch-assignments/${a.id}/revoke`)}
                                                        className="ml-1 text-muted-foreground hover:text-destructive"
                                                        title="Revoke branch access"
                                                    >
                                                        <XCircle className="h-3.5 w-3.5" />
                                                    </button>
                                                </span>
                                            ))
                                        ) : (
                                            <span className="text-muted-foreground">No branches assigned</span>
                                        )}
                                    </div>
                                    <div className="mt-auto pt-2">
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setPreselectedEmployeeId(emp.id);
                                                setWizardOpen(true);
                                            }}
                                            className="rounded-full bg-[#1C452C] px-3.5 py-1.5 text-xs font-medium text-white hover:bg-[#14301E]"
                                        >
                                            Manage Assignments
                                        </button>
                                    </div>
                                </div>
                            </AnimatedEntityCard>
                        ))}
                    </div>
                )}

                {tab === 'branches' && (
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {branches.map((b, idx) => {
                            const branchAssignments = assignments.filter((a) => a.branch_id === b.id);
                            return (
                                <AnimatedEntityCard key={b.id} index={idx} variant="emerald">
                                    <EntityCardHeader
                                        variant="emerald"
                                        icon={Building2}
                                        title={b.name}
                                        subtitle={b.code}
                                        badge={<StatusBadge label={`${branchAssignments.length} assigned`} variant="info" />}
                                    />
                                    <div className="p-4 text-xs text-muted-foreground">
                                        {branchAssignments.length > 0
                                            ? branchAssignments.map((a) => `${a.employee?.first_name} ${a.employee?.last_name}`).join(', ')
                                            : 'No employees assigned to this branch yet.'}
                                    </div>
                                </AnimatedEntityCard>
                            );
                        })}
                    </div>
                )}

                {tab === 'temporary' && (
                    <div className="rounded-2xl border border-border bg-card p-5 text-sm">
                        {temporaryAssignments.length > 0 ? (
                            <div className="space-y-3">
                                {temporaryAssignments.map((a) => (
                                    <div key={a.id} className="flex items-center justify-between border-b border-border/60 pb-2 last:border-b-0">
                                        <div className="flex items-center gap-2">
                                            <Clock className="h-4 w-4 text-amber-500" />
                                            <span>
                                                <strong>
                                                    {a.employee?.first_name} {a.employee?.last_name}
                                                </strong>{' '}
                                                → {a.branch?.name} ({a.starts_at} to {a.ends_at})
                                            </span>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => router.post(`/restaurant/branch-assignments/${a.id}/revoke`)}
                                            className="rounded-full border border-destructive/40 px-3 py-1 text-xs text-destructive hover:bg-destructive/10"
                                        >
                                            Revoke
                                        </button>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <p className="text-muted-foreground">No temporary branch assignments active.</p>
                        )}
                    </div>
                )}

                {tab === 'history' && (
                    <div className="rounded-2xl border border-border bg-card p-5 text-sm">
                        {history.length > 0 ? (
                            <div className="space-y-2.5">
                                {history.map((h) => (
                                    <div key={h.id} className="flex items-center justify-between border-b border-border/60 pb-2 last:border-b-0">
                                        <span className="flex items-center gap-2">
                                            <History className="h-4 w-4 text-muted-foreground" />
                                            <span className="font-mono text-xs">{h.action}</span>
                                            {h.actor && <span className="text-xs text-muted-foreground">by {h.actor.email}</span>}
                                        </span>
                                        <span className="text-xs text-muted-foreground">{h.created_at}</span>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <p className="text-muted-foreground">No branch assignment history recorded yet.</p>
                        )}
                    </div>
                )}
            </div>

            <AssignBranchWorkspace
                open={wizardOpen}
                onClose={() => setWizardOpen(false)}
                employees={employees}
                branches={branches}
                preselectedEmployeeId={preselectedEmployeeId}
            />
        </RestaurantLayout>
    );
}
