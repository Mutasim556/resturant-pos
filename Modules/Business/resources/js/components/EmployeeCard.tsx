import { Link } from '@inertiajs/react';
import { Building2, KeyRound, Mail, Phone, ShieldCheck, User, UserCheck } from 'lucide-react';
import { AnimatedEntityCard, type EntityCardVariant } from '@/components/shared/animated-entity-card';
import { EntityCardActions } from '@/components/shared/entity-card-actions';
import { EntityCardHeader } from '@/components/shared/entity-card-header';
import { EntityStatusSwitch } from '@/components/shared/entity-status-switch';
import { StatusBadge } from '@/components/shared/status-badge';

export interface EmployeeBranchSummary {
    id: string;
    name: string;
    code: string;
    status: string;
    is_main_branch?: boolean;
}

export interface EmployeeUserSummary {
    id: number;
    email: string;
    status: string;
    is_admin: boolean;
    email_verified_at?: string | null;
}

export interface EmployeeRecord {
    id: string;
    business_id: string;
    user_id: number | null;
    primary_branch_id: string | null;
    employee_code: string;
    first_name: string;
    last_name: string;
    display_name: string | null;
    work_email: string | null;
    telephone: string | null;
    secondary_telephone: string | null;
    profile_photo_path: string | null;
    job_title: string;
    employment_type: string;
    employment_status: 'active' | 'inactive' | 'left_employment' | 'archived';
    joined_at: string | null;
    left_at: string | null;
    internal_notes: string | null;
    archived_at: string | null;
    version: number;
    primary_branch?: EmployeeBranchSummary | null;
    branches?: EmployeeBranchSummary[];
    user?: EmployeeUserSummary | null;
}

function getVariantForJobTitle(jobTitle: string): EntityCardVariant {
    const title = jobTitle.toLowerCase();
    if (title.includes('manager')) return 'violet';
    if (title.includes('cashier')) return 'emerald';
    if (title.includes('chef') || title.includes('kitchen')) return 'amber';
    if (title.includes('supervisor')) return 'blue';
    if (title.includes('driver') || title.includes('delivery')) return 'teal';
    if (title.includes('inventory')) return 'sage';
    return 'coral';
}

interface EmployeeCardProps {
    employee: EmployeeRecord;
    index: number;
    onView: (employee: EmployeeRecord) => void;
    onEdit: (employee: EmployeeRecord) => void;
    onToggleStatus: (employee: EmployeeRecord, nextStatus: 'active' | 'inactive') => void;
    onArchive: (employee: EmployeeRecord) => void;
    onRestore: (employee: EmployeeRecord) => void;
}

export function EmployeeCard({
    employee,
    index,
    onView,
    onEdit,
    onToggleStatus,
    onArchive,
    onRestore,
}: EmployeeCardProps) {
    const fullName = employee.display_name || `${employee.first_name} ${employee.last_name}`.trim();
    const initials = `${employee.first_name?.[0] ?? ''}${employee.last_name?.[0] ?? ''}`.toUpperCase() || 'EM';
    const variant = getVariantForJobTitle(employee.job_title);
    const isArchived = employee.employment_status === 'archived';
    const isActive = employee.employment_status === 'active';
    const hasLogin = Boolean(employee.user);
    const loginActive = employee.user?.status === 'active';

    const statusVariant =
        employee.employment_status === 'active'
            ? 'success'
            : employee.employment_status === 'archived'
              ? 'neutral'
              : 'warning';

    return (
        <AnimatedEntityCard index={index} variant={variant}>
            <EntityCardHeader
                variant={variant}
                icon={User}
                title={fullName}
                subtitle={`${employee.employee_code} · ${employee.job_title}`}
                badge={<StatusBadge label={employee.employment_status.replace('_', ' ')} variant={statusVariant} />}
            />

            <div className="flex flex-1 flex-col gap-3 p-4 text-sm">
                <div className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                    <span className="inline-flex items-center gap-1.5 truncate">
                        <Building2 className="h-3.5 w-3.5 shrink-0 text-[#2E5A3E] dark:text-[#86D7B5]" />
                        {employee.primary_branch ? `${employee.primary_branch.name} (${employee.primary_branch.code})` : 'No primary branch'}
                    </span>
                    <span className="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium capitalize">
                        {employee.employment_type.replace('_', ' ')}
                    </span>
                </div>

                <div className="space-y-1.5 text-xs text-muted-foreground">
                    {employee.work_email && (
                        <div className="flex items-center gap-2 truncate">
                            <Mail className="h-3.5 w-3.5 shrink-0" />
                            <span className="truncate">{employee.work_email}</span>
                        </div>
                    )}
                    {employee.telephone && (
                        <div className="flex items-center gap-2 truncate">
                            <Phone className="h-3.5 w-3.5 shrink-0" />
                            <span>{employee.telephone}</span>
                        </div>
                    )}
                    <div className="flex items-center gap-2">
                        {hasLogin ? (
                            <span
                                className={`inline-flex items-center gap-1.5 text-xs font-medium ${
                                    loginActive ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300'
                                }`}
                            >
                                <KeyRound className="h-3.5 w-3.5" />
                                {loginActive ? 'Login Enabled' : 'Login Disabled'}
                                {employee.user?.is_admin && <ShieldCheck className="h-3.5 w-3.5 text-violet-600 dark:text-violet-300" />}
                            </span>
                        ) : (
                            <span className="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                                <UserCheck className="h-3.5 w-3.5" />
                                Profile Only (No Login)
                            </span>
                        )}
                    </div>
                </div>
            </div>

            <EntityCardActions
                left={
                    !isArchived ? (
                        <EntityStatusSwitch
                            checked={isActive}
                            onCheckedChange={(checked) => onToggleStatus(employee, checked ? 'active' : 'inactive')}
                            label={isActive ? 'Active' : 'Inactive'}
                        />
                    ) : (
                        <span className="text-xs font-medium text-muted-foreground">Archived</span>
                    )
                }
                right={
                    <div className="flex items-center gap-1.5">
                        <button
                            type="button"
                            onClick={() => onView(employee)}
                            className="inline-flex items-center rounded-full bg-[#1C452C] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-[#14301E] dark:bg-[#2E5A3E] dark:hover:bg-[#3A704E]"
                        >
                            View
                        </button>
                        {!isArchived && (
                            <>
                                <button
                                    type="button"
                                    onClick={() => onEdit(employee)}
                                    className="inline-flex items-center rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium transition hover:bg-muted"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    onClick={() => onArchive(employee)}
                                    className="inline-flex items-center rounded-full border border-destructive/40 px-3 py-1.5 text-xs font-medium text-destructive transition hover:bg-destructive/10"
                                >
                                    Archive
                                </button>
                            </>
                        )}
                        {isArchived && (
                            <button
                                type="button"
                                onClick={() => onRestore(employee)}
                                className="inline-flex items-center rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium transition hover:bg-muted"
                            >
                                Restore
                            </button>
                        )}
                    </div>
                }
            />
        </AnimatedEntityCard>
    );
}
