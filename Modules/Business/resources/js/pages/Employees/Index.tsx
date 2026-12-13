import { Head, Link, router } from '@inertiajs/react';
import { KeyRound, LayoutGrid, Plus, Search, Table as TableIcon, UserCheck, Users, UserX } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';
import { EmployeeCard, type EmployeeBranchSummary, type EmployeeRecord } from '../../components/EmployeeCard';
import { EmployeeFormWorkspace } from '../../components/EmployeeFormWorkspace';

interface EmployeesIndexProps {
    employees: {
        data: EmployeeRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    metrics: {
        total: number;
        active: number;
        login_enabled: number;
        inactive: number;
    };
    branches: EmployeeBranchSummary[];
    nextEmployeeCode: string;
    filters: {
        search: string;
        status: string;
        branch_id: string;
        job_title: string;
        per_page: number;
    };
    hasBusiness: boolean;
}

const STATUS_TABS = [
    { key: 'all', label: 'All Employees' },
    { key: 'active', label: 'Active' },
    { key: 'inactive', label: 'Inactive' },
    { key: 'archived', label: 'Archived' },
];

export default function EmployeesIndex({
    employees,
    metrics,
    branches,
    nextEmployeeCode,
    filters,
    hasBusiness,
}: EmployeesIndexProps) {
    const [search, setSearch] = useState(filters.search);
    const [viewMode, setViewMode] = useState<'cards' | 'table'>(() => {
        if (typeof window !== 'undefined') {
            return (localStorage.getItem('employees_view_mode') as 'cards' | 'table') || 'cards';
        }
        return 'cards';
    });
    const [workspaceOpen, setWorkspaceOpen] = useState(false);
    const [editingEmployee, setEditingEmployee] = useState<EmployeeRecord | null>(null);
    const [viewingEmployee, setViewingEmployee] = useState<EmployeeRecord | null>(null);

    useEffect(() => {
        if (typeof window !== 'undefined') {
            localStorage.setItem('employees_view_mode', viewMode);
        }
    }, [viewMode]);

    useEffect(() => {
        const timeout = setTimeout(() => {
            if (search !== filters.search) {
                router.get(
                    '/restaurant/employees',
                    { ...filters, search, page: 1 },
                    { preserveState: true, replace: true },
                );
            }
        }, 300);
        return () => clearTimeout(timeout);
    }, [search]);

    const applyFilter = (patch: Partial<typeof filters>) => {
        router.get('/restaurant/employees', { ...filters, ...patch, page: 1 }, { preserveState: true, replace: true });
    };

    const handleToggleStatus = (employee: EmployeeRecord, nextStatus: 'active' | 'inactive') => {
        router.patch(`/restaurant/employees/${employee.id}/status`, { employment_status: nextStatus }, { preserveScroll: true });
    };

    const handleArchive = (employee: EmployeeRecord) => {
        router.post(`/restaurant/employees/${employee.id}/archive`, {}, { preserveScroll: true });
    };

    const handleRestore = (employee: EmployeeRecord) => {
        router.post(`/restaurant/employees/${employee.id}/restore`, {}, { preserveScroll: true });
    };

    return (
        <RestaurantLayout breadcrumbs={[{ title: 'Employees', href: '/restaurant/employees' }]}>
            <Head title="Employees" />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title="Employees"
                    description="Manage your restaurant team, employee profiles and system access."
                    primaryAction={
                        <button
                            type="button"
                            disabled={!hasBusiness}
                            onClick={() => {
                                setEditingEmployee(null);
                                setWorkspaceOpen(true);
                            }}
                            className="inline-flex items-center gap-2 rounded-full bg-[#1C452C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#14301E] disabled:opacity-50 dark:bg-[#2E5A3E] dark:hover:bg-[#3A704E]"
                        >
                            <Plus className="h-4 w-4" />
                            Add Employee
                        </button>
                    }
                />

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Total Employees" value={metrics.total} icon={Users} variant="sage" index={0} />
                    <ColorfulMetricCard title="Active Employees" value={metrics.active} icon={UserCheck} variant="emerald" index={1} />
                    <ColorfulMetricCard title="Login Enabled" value={metrics.login_enabled} icon={KeyRound} variant="violet" index={2} />
                    <ColorfulMetricCard title="Inactive Employees" value={metrics.inactive} icon={UserX} variant="coral" index={3} />
                </div>

                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-sm lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-wrap items-center gap-1.5 rounded-full bg-muted p-1">
                        {STATUS_TABS.map((tab) => {
                            const active = filters.status === tab.key;
                            return (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => applyFilter({ status: tab.key })}
                                    className={`rounded-full px-3.5 py-1.5 text-xs font-medium transition ${
                                        active
                                            ? 'bg-[#1C452C] text-white shadow-sm dark:bg-[#2E5A3E]'
                                            : 'text-muted-foreground hover:text-foreground'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            );
                        })}
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative min-w-[220px] flex-1 sm:flex-initial">
                            <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search name, code, email..."
                                className="w-full rounded-full border border-border bg-background py-1.5 pr-3 pl-9 text-sm"
                            />
                        </div>

                        <select
                            value={filters.branch_id}
                            onChange={(e) => applyFilter({ branch_id: e.target.value })}
                            className="rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium"
                        >
                            <option value="">All Branches</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.name}
                                </option>
                            ))}
                        </select>

                        <div className="flex items-center rounded-full border border-border bg-muted/40 p-0.5">
                            <button
                                type="button"
                                onClick={() => setViewMode('cards')}
                                className={`rounded-full p-1.5 transition ${
                                    viewMode === 'cards' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground'
                                }`}
                                aria-label="Card view"
                            >
                                <LayoutGrid className="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewMode('table')}
                                className={`rounded-full p-1.5 transition ${
                                    viewMode === 'table' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground'
                                }`}
                                aria-label="Table view"
                            >
                                <TableIcon className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>

                {employees.data.length === 0 ? (
                    <div className="flex flex-col items-center justify-center rounded-3xl border border-dashed border-border bg-card/60 px-6 py-16 text-center">
                        <div className="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-[#DCECC1] text-[#1C452C] dark:bg-[#263D24] dark:text-[#B8D68D]">
                            <Users className="h-8 w-8" />
                        </div>
                        <h3 className="text-lg font-semibold">
                            {filters.search || filters.branch_id || filters.status !== 'all'
                                ? 'No matching employees found'
                                : 'Build your restaurant team'}
                        </h3>
                        <p className="mt-1 max-w-md text-sm text-muted-foreground">
                            {filters.search || filters.branch_id || filters.status !== 'all'
                                ? 'Try adjusting your search or filter criteria.'
                                : 'Add your first employee profile, assign branches, and configure optional system access.'}
                        </p>
                        {hasBusiness && filters.status === 'all' && !filters.search && (
                            <button
                                type="button"
                                onClick={() => {
                                    setEditingEmployee(null);
                                    setWorkspaceOpen(true);
                                }}
                                className="mt-5 inline-flex items-center gap-2 rounded-full bg-[#1C452C] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-[#14301E]"
                            >
                                <Plus className="h-4 w-4" />
                                Create First Employee
                            </button>
                        )}
                    </div>
                ) : viewMode === 'cards' ? (
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {employees.data.map((emp, idx) => (
                            <EmployeeCard
                                key={emp.id}
                                employee={emp}
                                index={idx}
                                onView={(e) => setViewingEmployee(e)}
                                onEdit={(e) => {
                                    setEditingEmployee(e);
                                    setWorkspaceOpen(true);
                                }}
                                onToggleStatus={handleToggleStatus}
                                onArchive={handleArchive}
                                onRestore={handleRestore}
                            />
                        ))}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-border bg-card shadow-sm">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Employee</th>
                                    <th className="px-4 py-3">Code</th>
                                    <th className="px-4 py-3">Job Title</th>
                                    <th className="px-4 py-3">Primary Branch</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Login</th>
                                    <th className="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {employees.data.map((emp) => (
                                    <tr key={emp.id} className="hover:bg-muted/20">
                                        <td className="px-4 py-3 font-medium">
                                            {emp.display_name || `${emp.first_name} ${emp.last_name}`}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs">{emp.employee_code}</td>
                                        <td className="px-4 py-3">{emp.job_title}</td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {emp.primary_branch ? emp.primary_branch.name : '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge
                                                label={emp.employment_status.replace('_', ' ')}
                                                variant={emp.employment_status === 'active' ? 'success' : 'warning'}
                                            />
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {emp.user ? (emp.user.status === 'active' ? 'Enabled' : 'Disabled') : 'Profile Only'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={`/restaurant/employees/${emp.id}`}
                                                className="text-xs font-medium text-[#1C452C] hover:underline dark:text-[#86D7B5]"
                                            >
                                                View
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <EmployeeFormWorkspace
                open={workspaceOpen}
                onClose={() => setWorkspaceOpen(false)}
                employee={editingEmployee}
                branches={branches}
                nextEmployeeCode={nextEmployeeCode}
            />

            {viewingEmployee && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
                    <div className="w-full max-w-2xl overflow-hidden rounded-[22px] border border-border bg-background shadow-2xl">
                        <div className="bg-gradient-to-br from-[#DCECC1] to-[#B8D68D] px-6 py-5 dark:from-[#263D24] dark:to-[#405C32]">
                            <div className="flex items-start justify-between gap-4">
                                <div className="flex items-center gap-4">
                                    <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/80 text-lg font-bold text-[#1C452C] shadow-sm dark:bg-white/15 dark:text-white">
                                        {viewingEmployee.first_name[0]}{viewingEmployee.last_name[0]}
                                    </div>
                                    <div>
                                        <h3 className="text-xl font-bold text-[#14301E] dark:text-white">
                                            {viewingEmployee.display_name || `${viewingEmployee.first_name} ${viewingEmployee.last_name}`}
                                        </h3>
                                        <p className="text-xs font-medium text-[#14301E]/80 dark:text-white/80">
                                            {viewingEmployee.employee_code} · {viewingEmployee.job_title}
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setViewingEmployee(null)}
                                    className="rounded-full bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-[#14301E] hover:bg-white dark:bg-black/30 dark:text-white"
                                >
                                    Close
                                </button>
                            </div>
                        </div>
                        <div className="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
                            <div className="rounded-2xl border border-border bg-muted/20 p-4 space-y-2 text-sm">
                                <p className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Employment</p>
                                <p><span className="text-muted-foreground">Status:</span> <strong className="capitalize">{viewingEmployee.employment_status.replace('_', ' ')}</strong></p>
                                <p><span className="text-muted-foreground">Type:</span> <strong className="capitalize">{viewingEmployee.employment_type.replace('_', ' ')}</strong></p>
                                <p><span className="text-muted-foreground">Joined:</span> <strong>{viewingEmployee.joined_at || 'Not recorded'}</strong></p>
                                <p><span className="text-muted-foreground">Primary Branch:</span> <strong>{viewingEmployee.primary_branch ? `${viewingEmployee.primary_branch.name} (${viewingEmployee.primary_branch.code})` : 'None'}</strong></p>
                            </div>
                            <div className="rounded-2xl border border-border bg-muted/20 p-4 space-y-2 text-sm">
                                <p className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Contact & Access</p>
                                <p><span className="text-muted-foreground">Work Email:</span> <strong>{viewingEmployee.work_email || '—'}</strong></p>
                                <p><span className="text-muted-foreground">Telephone:</span> <strong>{viewingEmployee.telephone || '—'}</strong></p>
                                <p><span className="text-muted-foreground">Login:</span> <strong>{viewingEmployee.user ? `${viewingEmployee.user.email} (${viewingEmployee.user.status})` : 'Profile Only'}</strong></p>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </RestaurantLayout>
    );
}
