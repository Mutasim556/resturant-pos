import { Link } from '@inertiajs/react';
import { Copy, Lock, ShieldCheck, Users } from 'lucide-react';
import { AnimatedEntityCard, type EntityCardVariant } from '@/components/shared/animated-entity-card';
import { EntityCardActions } from '@/components/shared/entity-card-actions';
import { EntityCardHeader } from '@/components/shared/entity-card-header';
import { EntityStatusSwitch } from '@/components/shared/entity-status-switch';
import { StatusBadge } from '@/components/shared/status-badge';

export interface PermissionRecord {
    id: number;
    name: string;
    display_name: string;
    description: string | null;
    module: string;
    group: string;
    risk_level: 'low' | 'medium' | 'high' | 'critical';
    is_available: boolean;
}

export interface RoleRecord {
    id: string;
    business_id: string | null;
    name: string;
    slug: string;
    description: string | null;
    colour_variant: string;
    icon: string;
    is_system_role: boolean;
    status: 'active' | 'inactive' | 'archived';
    version: number;
    permissions_count?: number;
    users_count?: number;
    permissions?: PermissionRecord[];
}

const VARIANT_MAP: Record<string, EntityCardVariant> = {
    violet: 'violet',
    sage: 'sage',
    blue: 'blue',
    mint: 'emerald',
    emerald: 'emerald',
    amber: 'amber',
    peach: 'coral',
    coral: 'coral',
    cyan: 'teal',
    teal: 'teal',
    rose: 'rose',
    slate: 'blue',
};

function resolveVariant(variant: string): EntityCardVariant {
    return VARIANT_MAP[variant] ?? 'violet';
}

interface RoleCardProps {
    role: RoleRecord;
    index: number;
    onView: (role: RoleRecord) => void;
    onEdit: (role: RoleRecord) => void;
    onClone: (role: RoleRecord) => void;
    onToggleStatus: (role: RoleRecord, nextStatus: 'active' | 'inactive') => void;
    onArchive: (role: RoleRecord) => void;
    onRestore: (role: RoleRecord) => void;
}

export function RoleCard({
    role,
    index,
    onView,
    onEdit,
    onClone,
    onToggleStatus,
    onArchive,
    onRestore,
}: RoleCardProps) {
    const variant = resolveVariant(role.colour_variant);
    const isArchived = role.status === 'archived';
    const isActive = role.status === 'active';

    return (
        <AnimatedEntityCard index={index} variant={variant}>
            <EntityCardHeader
                variant={variant}
                icon={ShieldCheck}
                title={role.name}
                subtitle={role.is_system_role ? 'System Role' : 'Custom Role'}
                badge={<StatusBadge label={role.status} variant={isActive ? 'success' : isArchived ? 'neutral' : 'warning'} />}
            />

            <div className="flex flex-1 flex-col gap-3 p-4 text-sm">
                <p className="line-clamp-2 text-xs text-muted-foreground">
                    {role.description || 'No role description provided.'}
                </p>

                <div className="mt-auto flex items-center justify-between gap-2 text-xs text-muted-foreground">
                    <span className="inline-flex items-center gap-1.5 font-medium text-foreground">
                        <Lock className="h-3.5 w-3.5 text-[#2E5A3E] dark:text-[#86D7B5]" />
                        {role.permissions_count ?? role.permissions?.length ?? 0} permissions
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                        <Users className="h-3.5 w-3.5" />
                        {role.users_count ?? 0} assigned
                    </span>
                </div>
            </div>

            <EntityCardActions
                left={
                    !isArchived && !(role.is_system_role && role.slug === 'administrator') ? (
                        <EntityStatusSwitch
                            checked={isActive}
                            onCheckedChange={(checked) => onToggleStatus(role, checked ? 'active' : 'inactive')}
                            label={isActive ? 'Active' : 'Inactive'}
                        />
                    ) : (
                        <span className="text-xs font-medium text-muted-foreground">
                            {role.is_system_role ? 'Protected' : 'Archived'}
                        </span>
                    )
                }
                right={
                    <div className="flex items-center gap-1.5">
                        <button
                            type="button"
                            onClick={() => onView(role)}
                            className="inline-flex items-center rounded-full bg-[#1C452C] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-[#14301E] dark:bg-[#2E5A3E] dark:hover:bg-[#3A704E]"
                        >
                            View
                        </button>
                        <button
                            type="button"
                            onClick={() => onClone(role)}
                            className="inline-flex items-center gap-1 rounded-full border border-border bg-background px-2.5 py-1.5 text-xs font-medium transition hover:bg-muted"
                            title="Clone role"
                        >
                            <Copy className="h-3 w-3" />
                            Clone
                        </button>
                        {!isArchived && !role.is_system_role && (
                            <>
                                <button
                                    type="button"
                                    onClick={() => onEdit(role)}
                                    className="inline-flex items-center rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium transition hover:bg-muted"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    onClick={() => onArchive(role)}
                                    className="inline-flex items-center rounded-full border border-destructive/40 px-3 py-1.5 text-xs font-medium text-destructive transition hover:bg-destructive/10"
                                >
                                    Archive
                                </button>
                            </>
                        )}
                        {isArchived && (
                            <button
                                type="button"
                                onClick={() => onRestore(role)}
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
