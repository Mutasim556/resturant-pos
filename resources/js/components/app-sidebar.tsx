import { Link } from '@inertiajs/react';
import { BookOpen, Calculator, CalendarClock, ClipboardCheck, ClipboardList, FileUp, Folders, GitBranch, LayoutDashboard, LayoutGrid, ListChecks, MapPin, Monitor, MonitorSmartphone, Package, Percent, RefreshCw, Server, ShieldCheck, SlidersHorizontal, Sparkles, Store, Tags, Ticket, Users, UtensilsCrossed, Wheat } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain, type NavGroupConfig } from '@/components/nav-main';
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

const navGroups: NavGroupConfig[] = [
    {
        id: 'workspace',
        label: 'Workspace',
        icon: LayoutGrid,
        defaultOpen: true,
        items: [
            { title: 'Dashboard', href: dashboard(), icon: LayoutDashboard },
            { title: 'Restaurant', href: '/restaurant', icon: UtensilsCrossed },
        ],
    },
    {
        id: 'administration',
        label: 'Administration',
        icon: Store,
        defaultOpen: false,
        items: [
            { title: 'Business Profile', href: '/restaurant/settings/business', icon: Store },
            { title: 'Branches', href: '/restaurant/branches', icon: MapPin },
            { title: 'Employees', href: '/restaurant/employees', icon: Users },
            { title: 'Roles & Permissions', href: '/restaurant/roles', icon: ShieldCheck },
            { title: 'Branch Assignments', href: '/restaurant/branch-assignments', icon: GitBranch },
            { title: 'Billing Counters', href: '/restaurant/counters', icon: Monitor },
            { title: 'Devices', href: '/restaurant/devices', icon: MonitorSmartphone },
            { title: 'Restaurant Settings', href: '/restaurant/settings', icon: SlidersHorizontal },
            { title: 'Audit Logs', href: '/restaurant/audit-logs', icon: ClipboardList },
        ],
    },
    {
        id: 'menu_management',
        label: 'Menu Management',
        icon: UtensilsCrossed,
        defaultOpen: true,
        items: [
            { title: 'Categories', href: '/restaurant/categories', icon: Folders },
            { title: 'Products', href: '/restaurant/products', icon: Package },
            { title: 'Modifier Groups', href: '/restaurant/modifier-groups', icon: ListChecks },
            { title: 'Modifier Options', href: '/restaurant/modifier-options', icon: SlidersHorizontal },
            { title: 'Combo Meals', href: '/restaurant/combo-meals', icon: Package },
            { title: 'Branch Pricing', href: '/restaurant/branch-pricing', icon: Tags },
            { title: 'Availability', href: '/restaurant/availability', icon: CalendarClock },
            { title: 'Ingredients', href: '/restaurant/ingredients', icon: Wheat },
            { title: 'Import & Publishing', href: '/restaurant/menu-import', icon: FileUp },
        ],
    },
    {
        id: 'food_safety',
        label: 'Food Safety',
        icon: ShieldCheck,
        defaultOpen: false,
        items: [
            { title: 'Allergen Catalogue', href: '/restaurant/food-safety/allergens', icon: ShieldCheck },
            { title: 'Recipes', href: '/restaurant/food-safety/recipes', icon: BookOpen },
            { title: 'Allergen Approvals', href: '/restaurant/food-safety/approvals', icon: ClipboardCheck },
            { title: 'Nutrition & Labelling', href: '/restaurant/food-safety/nutrition', icon: Tags },
        ],
    },
    {
        id: 'pricing_promotions',
        label: 'Pricing & Promotions',
        icon: Tags,
        defaultOpen: false,
        items: [
            { title: 'Pricing Simulator', href: '/restaurant/pricing/simulator', icon: Calculator },
            { title: 'VAT Management', href: '/restaurant/pricing/vat', icon: Percent },
            { title: 'Promotions', href: '/restaurant/pricing/promotions', icon: Tags },
            { title: 'Coupons', href: '/restaurant/pricing/coupons', icon: Ticket },
        ],
    },
    {
        id: 'infrastructure',
        label: 'Infrastructure',
        icon: Server,
        defaultOpen: false,
        items: [
            { title: 'Server Infrastructure', href: '/restaurant/infrastructure', icon: Server },
            { title: 'Sync & Conflicts', href: '/restaurant/sync-center', icon: RefreshCw },
        ],
    },
    {
        id: 'development',
        label: 'Development',
        icon: Sparkles,
        defaultOpen: false,
        items: [
            { title: 'Theme Preview', href: '/theme-preview', icon: Sparkles },
        ],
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

            <SidebarContent className="[&::-webkit-scrollbar]:w-1 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-[#4A664A]/60 [&::-webkit-scrollbar-track]:bg-transparent">
                <NavMain groups={navGroups} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
