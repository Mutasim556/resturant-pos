import { Head, Link, router } from '@inertiajs/react';
import { KeyRound, LayoutGrid, Plus, Search, Shield, ShieldCheck, Table as TableIcon, Users } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';
import { RoleCard, type PermissionRecord, type RoleRecord } from '../../components/RoleCard';
import { RoleFormWorkspace } from '../../components/RoleFormWorkspace';

interface RolesIndexProps {
    roles: {
        data: RoleRecord[];
        current_page: number;
        last_page: number;
        total: number;
    };
    metrics: {
        total_roles: number;
        active_roles: number;
        available_permissions: number;
        assigned_employees: number;
    };
    permissions: PermissionRecord[];
    filters: {
        search: string;
        filter: string;
        per_page: number;
    };
    hasBusiness: boolean;
}

const FILTER_TABS = [
    { key: 'all', label: 'All Roles' },
    { key: 'system', label: 'System Roles' },
    { key: 'custom', label: 'Custom Roles' },
    { key: 'active', label: 'Active' },
    { key: 'archived', label: 'Archived' },
];

export default function RolesIndex({ roles, metrics, permissions, filters, hasBusiness }: RolesIndexProps) {
    const [search, setSearch] = useState(filters.search);
    const [viewMode, setViewMode] = useState<'cards' | 'table'>(() => {
        if (typeof window !== 'undefined') {
            return (localStorage.getItem('roles_view_mode') as 'cards' | 'table') || 'cards';
        }
        return 'cards';
    });
    const [workspaceOpen, setWorkspaceOpen] = useState(false);
    const [editingRole, setEditingRole] = useState<RoleRecord | null>(null);
    const [viewingRole, setViewingRole] = useState<RoleRecord | null>(null);

    useEffect(() => {
        if (typeof window !== 'undefined') {
            localStorage.setItem('roles_view_mode', viewMode);
        }
    }, [viewMode]);

    useEffect(() => {
        const timeout = setTimeout(() => {
            if (search !== filters.search) {
                router.get('/restaurant/roles', { ...filters, search, page: 1 }, { preserveState: true, replace: true });
            }
        }, 300);
        return () => clearTimeout(timeout);
    }, [search]);

    const applyFilter = (patch: Partial<typeof filters>) => {
        router.get('/restaurant/roles', { ...filters, ...patch, page: 1 }, { preserveState: true, replace: true });
    };

    const handleClone = (role: RoleRecord) => {
        const newName = window.prompt(`Clone "${role.name}" as:`, `${role.name} Copy`);
        if (newName && newName.trim() !== '') {
            router.post(`/restaurant/roles/${role.id}/clone`, { name: newName.trim() }, { preserveScroll: true });
        }
    };

    return (
        <RestaurantLayout breadcrumbs={[{ title: 'Roles & Permissions', href: '/restaurant/roles' }]}>
            <Head title="Roles & Permissions" />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title="Roles & Permissions"
                    description="Manage employee access, responsibilities and administrative permissions."
                    primaryAction={
                        <button
                            type="button"
                            disabled={!hasBusiness}
                            onClick={() => {
                                setEditingRole(null);
                                setWorkspaceOpen(true);
                            }}
                            className="inline-flex items-center gap-2 rounded-full bg-[#1C452C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#14301E] disabled:opacity-50 dark:bg-[#2E5A3E] dark:hover:bg-[#3A704E]"
                        >
                            <Plus className="h-4 w-4" />
                            Create Role
                        </button>
                    }
                />

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Total Roles" value={metrics.total_roles} icon={Shield} variant="violet" index={0} />
                    <ColorfulMetricCard title="Active Roles" value={metrics.active_roles} icon={ShieldCheck} variant="emerald" index={1} />
                    <ColorfulMetricCard title="Available Permissions" value={metrics.available_permissions} icon={KeyRound} variant="blue" index={2} />
                    <ColorfulMetricCard title="Assigned Employees" value={metrics.assigned_employees} icon={Users} variant="amber" index={3} />
                </div>

                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-sm lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-wrap items-center gap-1.5 rounded-full bg-muted p-1">
                        {FILTER_TABS.map((tab) => {
                            const active = filters.filter === tab.key;
                            return (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => applyFilter({ filter: tab.key })}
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
                                placeholder="Search roles..."
                                className="w-full rounded-full border border-border bg-background py-1.5 pr-3 pl-9 text-sm"
                            />
                        </div>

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

                {viewMode === 'cards' ? (
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {roles.data.map((role, idx) => (
                            <RoleCard
                                key={role.id}
                                role={role}
                                index={idx}
                                onView={(r) => setViewingRole(r)}
                                onEdit={(r) => {
                                    setEditingRole(r);
                                    setWorkspaceOpen(true);
                                }}
                                onClone={handleClone}
                                onToggleStatus={(r, status) =>
                                    router.patch(`/restaurant/roles/${r.id}/status`, { status }, { preserveScroll: true })
                                }
                                onArchive={(r) => router.post(`/restaurant/roles/${r.id}/archive`, {}, { preserveScroll: true })}
                                onRestore={(r) => router.post(`/restaurant/roles/${r.id}/restore`, {}, { preserveScroll: true })}
                            />
                        ))}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-border bg-card shadow-sm">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Role Name</th>
                                    <th className="px-4 py-3">Type</th>
                                    <th className="px-4 py-3">Permissions</th>
                                    <th className="px-4 py-3">Assigned</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {roles.data.map((role) => (
                                    <tr key={role.id} className="hover:bg-muted/20">
                                        <td className="px-4 py-3 font-medium">{role.name}</td>
                                        <td className="px-4 py-3 text-xs">{role.is_system_role ? 'System' : 'Custom'}</td>
                                        <td className="px-4 py-3">{role.permissions_count ?? 0}</td>
                                        <td className="px-4 py-3">{role.users_count ?? 0}</td>
                                        <td className="px-4 py-3">
                                            <StatusBadge label={role.status} variant={role.status === 'active' ? 'success' : 'warning'} />
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={`/restaurant/roles/${role.id}`}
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

            <RoleFormWorkspace open={workspaceOpen} onClose={() => setWorkspaceOpen(false)} role={editingRole} permissions={permissions} />

            {viewingRole && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
                    <div className="w-full max-w-2xl overflow-hidden rounded-[22px] border border-border bg-background shadow-2xl">
                        <div className="bg-gradient-to-br from-[#DDD6FE] to-[#B9A8EE] px-6 py-5 dark:from-[#33264C] dark:to-[#4D386D]">
                            <div className="flex items-start justify-between gap-4">
                                <div className="flex items-center gap-4">
                                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/80 text-[#1C452C] shadow-sm dark:bg-white/15 dark:text-white">
                                        <ShieldCheck className="h-6 w-6" />
                                    </div>
                                    <div>
                                        <h3 className="text-xl font-bold text-[#1E1436] dark:text-white">{viewingRole.name}</h3>
                                        <p className="text-xs font-medium text-[#1E1436]/80 dark:text-white/80">
                                            {viewingRole.is_system_role ? 'System Role Template' : 'Custom Role'} · {viewingRole.status}
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setViewingRole(null)}
                                    className="rounded-full bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-[#1E1436] hover:bg-white dark:bg-black/30 dark:text-white"
                                >
                                    Close
                                </button>
                            </div>
                        </div>
                        <div className="space-y-4 p-6 text-sm">
                            <p className="text-muted-foreground">{viewingRole.description || 'No description provided.'}</p>
                            <div className="grid grid-cols-2 gap-4">
                                <div className="rounded-2xl border border-border bg-muted/20 p-4">
                                    <p className="text-xs text-muted-foreground">Permissions</p>
                                    <p className="text-2xl font-bold">{viewingRole.permissions_count ?? viewingRole.permissions?.length ?? 0}</p>
                                </div>
                                <div className="rounded-2xl border border-border bg-muted/20 p-4">
                                    <p className="text-xs text-muted-foreground">Assigned Users</p>
                                    <p className="text-2xl font-bold">{viewingRole.users_count ?? 0}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </RestaurantLayout>
    );
}
