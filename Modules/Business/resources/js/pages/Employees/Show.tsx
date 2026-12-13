import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Briefcase, Building2, KeyRound, Mail, Phone, RotateCcw, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';
import type { EmployeeBranchSummary, EmployeeRecord } from '../../components/EmployeeCard';
import { EmployeeFormWorkspace } from '../../components/EmployeeFormWorkspace';

interface EmployeeShowProps {
    employee: EmployeeRecord;
    branches: EmployeeBranchSummary[];
}

export default function EmployeeShow({ employee, branches }: EmployeeShowProps) {
    const [editOpen, setEditOpen] = useState(false);
    const fullName = employee.display_name || `${employee.first_name} ${employee.last_name}`.trim();
    const isArchived = employee.employment_status === 'archived';

    return (
        <RestaurantLayout
            breadcrumbs={[
                { title: 'Employees', href: '/restaurant/employees' },
                { title: fullName, href: `/restaurant/employees/${employee.id}` },
            ]}
        >
            <Head title={fullName} />

            <div className="space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        href="/restaurant/employees"
                        className="inline-flex items-center gap-2 rounded-full border border-border bg-background px-4 py-2 text-xs font-medium hover:bg-muted"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        Back to Employees
                    </Link>

                    <div className="flex items-center gap-2">
                        {!isArchived && (
                            <button
                                type="button"
                                onClick={() => setEditOpen(true)}
                                className="rounded-full bg-[#1C452C] px-4 py-2 text-xs font-medium text-white hover:bg-[#14301E]"
                            >
                                Edit Profile
                            </button>
                        )}
                        {!isArchived ? (
                            <button
                                type="button"
                                onClick={() => router.post(`/restaurant/employees/${employee.id}/archive`)}
                                className="inline-flex items-center gap-1.5 rounded-full border border-destructive/40 px-4 py-2 text-xs font-medium text-destructive hover:bg-destructive/10"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Archive
                            </button>
                        ) : (
                            <button
                                type="button"
                                onClick={() => router.post(`/restaurant/employees/${employee.id}/restore`)}
                                className="inline-flex items-center gap-1.5 rounded-full border border-border px-4 py-2 text-xs font-medium hover:bg-muted"
                            >
                                <RotateCcw className="h-3.5 w-3.5" />
                                Restore
                            </button>
                        )}
                    </div>
                </div>

                <div className="rounded-3xl border border-border bg-gradient-to-br from-[#DCECC1]/60 to-[#B8D68D]/40 p-6 dark:from-[#263D24] dark:to-[#405C32]">
                    <div className="flex flex-wrap items-center gap-4">
                        {employee.profile_photo_path ? (
                            <img
                                src={`/restaurant/employees/${employee.id}/photo`}
                                alt={fullName}
                                className="h-16 w-16 rounded-2xl object-cover ring-2 ring-white/60"
                            />
                        ) : (
                            <div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/80 text-xl font-bold text-[#1C452C] dark:bg-white/15 dark:text-white">
                                {employee.first_name[0]}
                                {employee.last_name[0]}
                            </div>
                        )}
                        <div>
                            <div className="flex items-center gap-2.5">
                                <h1 className="text-2xl font-bold">{fullName}</h1>
                                <StatusBadge
                                    label={employee.employment_status.replace('_', ' ')}
                                    variant={employee.employment_status === 'active' ? 'success' : 'warning'}
                                />
                            </div>
                            <p className="text-sm text-muted-foreground">
                                {employee.employee_code} · {employee.job_title}
                            </p>
                        </div>
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div className="space-y-3 rounded-2xl border border-border bg-card p-5">
                        <h2 className="flex items-center gap-2 text-sm font-semibold">
                            <Briefcase className="h-4 w-4 text-[#2E5A3E]" />
                            Employment & Contact
                        </h2>
                        <div className="space-y-2 text-sm">
                            <p className="flex items-center gap-2 text-muted-foreground">
                                <Mail className="h-4 w-4" /> {employee.work_email || 'No work email'}
                            </p>
                            <p className="flex items-center gap-2 text-muted-foreground">
                                <Phone className="h-4 w-4" /> {employee.telephone || 'No telephone'}
                            </p>
                            <p className="text-muted-foreground">
                                Type: <span className="font-medium capitalize text-foreground">{employee.employment_type.replace('_', ' ')}</span>
                            </p>
                            <p className="text-muted-foreground">
                                Joined: <span className="font-medium text-foreground">{employee.joined_at || 'Not recorded'}</span>
                            </p>
                        </div>
                    </div>

                    <div className="space-y-3 rounded-2xl border border-border bg-card p-5">
                        <h2 className="flex items-center gap-2 text-sm font-semibold">
                            <Building2 className="h-4 w-4 text-[#2E5A3E]" />
                            Branches & System Access
                        </h2>
                        <div className="space-y-2 text-sm">
                            <p className="text-muted-foreground">
                                Primary Branch:{' '}
                                <span className="font-medium text-foreground">
                                    {employee.primary_branch ? `${employee.primary_branch.name} (${employee.primary_branch.code})` : 'None assigned'}
                                </span>
                            </p>
                            <div className="flex items-center justify-between pt-2">
                                <span className="flex items-center gap-2 text-muted-foreground">
                                    <KeyRound className="h-4 w-4" />
                                    {employee.user ? `${employee.user.email} (${employee.user.status})` : 'Profile Only (No Login)'}
                                </span>
                                {employee.user && (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.patch(`/restaurant/employees/${employee.id}/account/status`, {
                                                status: employee.user?.status === 'active' ? 'disabled' : 'active',
                                            })
                                        }
                                        className="rounded-full border border-border px-3 py-1 text-xs font-medium hover:bg-muted"
                                    >
                                        {employee.user.status === 'active' ? 'Disable Login' : 'Enable Login'}
                                    </button>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <EmployeeFormWorkspace
                open={editOpen}
                onClose={() => setEditOpen(false)}
                employee={employee}
                branches={branches}
                nextEmployeeCode={employee.employee_code}
            />
        </RestaurantLayout>
    );
}
