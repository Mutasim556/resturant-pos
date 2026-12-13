import { Link } from '@inertiajs/react';
import { ClipboardList, GitBranch, LayoutGrid, MapPin, Monitor, MonitorSmartphone, ShieldCheck, SlidersHorizontal, Sparkles, Store, Users, UtensilsCrossed } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Restaurant',
        href: '/restaurant',
        icon: UtensilsCrossed,
    },
    {
        title: 'Business Profile',
        href: '/restaurant/settings/business',
        icon: Store,
    },
    {
        title: 'Branches',
        href: '/restaurant/branches',
        icon: MapPin,
    },
    {
        title: 'Employees',
        href: '/restaurant/employees',
        icon: Users,
    },
    {
        title: 'Roles & Permissions',
        href: '/restaurant/roles',
        icon: ShieldCheck,
    },
    {
        title: 'Branch Assignments',
        href: '/restaurant/branch-assignments',
        icon: GitBranch,
    },
    {
        title: 'Billing Counters',
        href: '/restaurant/counters',
        icon: Monitor,
    },
    {
        title: 'Devices',
        href: '/restaurant/devices',
        icon: MonitorSmartphone,
    },
    {
        title: 'Restaurant Settings',
        href: '/restaurant/settings',
        icon: SlidersHorizontal,
    },
    {
        title: 'Audit Logs',
        href: '/restaurant/audit-logs',
        icon: ClipboardList,
    },
    {
        title: 'Theme Preview',
        href: '/theme-preview',
        icon: Sparkles,
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
