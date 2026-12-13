import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, History, Lock, ShieldCheck, Users } from 'lucide-react';
import { useState } from 'react';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';
import type { RoleRecord } from '../../components/RoleCard';

interface AuditLogEntry {
    id: string;
    action: string;
    created_at: string;
    actor?: { id: number; name: string; email: string } | null;
}

interface RoleShowProps {
    role: RoleRecord & {
        users?: { id: number; name: string; email: string; status: string }[];
    };
    auditLogs: AuditLogEntry[];
}

export default function RoleShow({ role, auditLogs }: RoleShowProps) {
    const [tab, setTab] = useState<'overview' | 'permissions' | 'users' | 'history'>('overview');

    return (
        <RestaurantLayout
            breadcrumbs={[
                { title: 'Roles & Permissions', href: '/restaurant/roles' },
                { title: role.name, href: `/restaurant/roles/${role.id}` },
            ]}
        >
            <Head title={role.name} />

            <div className="space-y-6 p-4 md:p-6">
                <Link
                    href="/restaurant/roles"
                    className="inline-flex items-center gap-2 rounded-full border border-border bg-background px-4 py-2 text-xs font-medium hover:bg-muted"
                >
                    <ArrowLeft className="h-3.5 w-3.5" />
                    Back to Roles & Permissions
                </Link>

                <div className="rounded-3xl border border-border bg-gradient-to-br from-[#DDD6FE]/70 to-[#B9A8EE]/40 p-6 dark:from-[#33264C] dark:to-[#4D386D]">
                    <div className="flex flex-wrap items-center gap-4">
                        <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/80 text-[#1C452C] dark:bg-white/15 dark:text-white">
                            <ShieldCheck className="h-7 w-7" />
                        </div>
                        <div>
                            <div className="flex items-center gap-2.5">
                                <h1 className="text-2xl font-bold">{role.name}</h1>
                                <StatusBadge label={role.status} variant={role.status === 'active' ? 'success' : 'warning'} />
                            </div>
                            <p className="text-sm text-muted-foreground">
                                {role.is_system_role ? 'System Role Template' : 'Custom Role'} · {role.permissions?.length ?? 0} permissions
                            </p>
                        </div>
                    </div>
                </div>

                <div className="flex flex-wrap gap-2 rounded-full bg-muted p-1">
                    {[
                        { key: 'overview', label: 'Overview' },
                        { key: 'permissions', label: `Permissions (${role.permissions?.length ?? 0})` },
                        { key: 'users', label: `Assigned (${role.users?.length ?? 0})` },
                        { key: 'history', label: 'Activity History' },
                    ].map((t) => (
                        <button
                            key={t.key}
                            type="button"
                            onClick={() => setTab(t.key as typeof tab)}
                            className={`rounded-full px-4 py-1.5 text-xs font-medium transition ${
                                tab === t.key ? 'bg-[#1C452C] text-white' : 'text-muted-foreground hover:text-foreground'
                            }`}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>

                {tab === 'overview' && (
                    <div className="rounded-2xl border border-border bg-card p-5 text-sm">
                        <p className="text-muted-foreground">{role.description || 'No description provided.'}</p>
                    </div>
                )}

                {tab === 'permissions' && (
                    <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                        {role.permissions?.map((p) => (
                            <div key={p.id} className="flex items-start gap-3 rounded-2xl border border-border bg-card p-4 text-sm">
                                <Lock className="mt-0.5 h-4 w-4 text-[#2E5A3E]" />
                                <div>
                                    <p className="font-medium">{p.display_name}</p>
                                    <p className="font-mono text-xs text-muted-foreground">{p.name}</p>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {tab === 'users' && (
                    <div className="space-y-2 rounded-2xl border border-border bg-card p-5 text-sm">
                        {role.users && role.users.length > 0 ? (
                            role.users.map((u) => (
                                <div key={u.id} className="flex items-center justify-between border-b border-border/60 py-2 last:border-b-0">
                                    <span className="flex items-center gap-2 font-medium">
                                        <Users className="h-4 w-4 text-muted-foreground" />
                                        {u.name} ({u.email})
                                    </span>
                                    <StatusBadge label={u.status} variant={u.status === 'active' ? 'success' : 'warning'} />
                                </div>
                            ))
                        ) : (
                            <p className="text-muted-foreground">No users assigned to this role yet.</p>
                        )}
                    </div>
                )}

                {tab === 'history' && (
                    <div className="space-y-2 rounded-2xl border border-border bg-card p-5 text-sm">
                        {auditLogs.length > 0 ? (
                            auditLogs.map((log) => (
                                <div key={log.id} className="flex items-center justify-between border-b border-border/60 py-2 last:border-b-0">
                                    <span className="flex items-center gap-2">
                                        <History className="h-4 w-4 text-muted-foreground" />
                                        <span className="font-mono text-xs">{log.action}</span>
                                        {log.actor && <span className="text-xs text-muted-foreground">by {log.actor.email}</span>}
                                    </span>
                                    <span className="text-xs text-muted-foreground">{log.created_at}</span>
                                </div>
                            ))
                        ) : (
                            <p className="text-muted-foreground">No audit events recorded yet.</p>
                        )}
                    </div>
                )}
            </div>
        </RestaurantLayout>
    );
}
