import { Link } from '@inertiajs/react';
import {
    ArrowRightLeft,
    BookOpen,
    Calculator,
    CalendarClock,
    ChefHat,
    ClipboardCheck,
    ClipboardList,
    FileUp,
    Folders,
    GitBranch,
    LayoutDashboard,
    LayoutGrid,
    ListChecks,
    MapPin,
    Monitor,
    MonitorSmartphone,
    Package,
    PackageCheck,
    Percent,
    RefreshCw,
    Server,
    ShieldCheck,
    ShoppingBag,
    SlidersHorizontal,
    Sparkles,
    Store,
    Tags,
    Ticket,
    Truck,
    User,
    Users,
    UtensilsCrossed,
    Wheat,
} from 'lucide-react';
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
            { title: 'Restaurant POS', href: '/restaurant/pos', icon: Monitor },
        ],
    },
    {
        id: 'tables_dine_in',
        label: 'Tables & Dine-In',
        icon: LayoutGrid,
        defaultOpen: false,
        items: [
            { title: 'Floor Plan', href: '/restaurant/dine-in/floor', icon: LayoutGrid },
            { title: 'Reservations', href: '/restaurant/dine-in/reservations', icon: CalendarClock },
            { title: 'Waitlist', href: '/restaurant/dine-in/waitlist', icon: Users },
        ],
    },
    {
        id: 'kitchen_management',
        label: 'Kitchen Management',
        icon: ChefHat,
        defaultOpen: false,
        items: [
            { title: 'Kitchen Display (KDS)', href: '/restaurant/kitchen/kds', icon: ChefHat },
            { title: 'Collection Board', href: '/restaurant/takeaway/pickups', icon: PackageCheck },
        ],
    },
    {
        id: 'online_ordering_delivery',
        label: 'Online Ordering & Delivery',
        icon: Store,
        defaultOpen: false,
        items: [
            { title: 'View Online Store', href: '/menu/southampton', icon: Store },
            { title: 'Online Cart Sandbox', href: '/menu/southampton/cart', icon: ShoppingBag },
            { title: 'Customer Account', href: '/menu/southampton/account', icon: User },
            { title: 'Delivery Zones', href: '/restaurant/delivery/zones', icon: MapPin },
            { title: 'Courier Dispatch', href: '/restaurant/delivery/dispatches', icon: Truck },
        ],
    },
    {
        id: 'inventory_supply',
        label: 'Inventory & Supply',
        icon: Package,
        defaultOpen: false,
        items: [
            { title: 'Stock Ledger', href: '/restaurant/inventory/ledger', icon: Package },
            { title: 'Recipes & BOM', href: '/restaurant/inventory/recipes', icon: BookOpen },
            { title: 'Suppliers & POs', href: '/restaurant/inventory/purchase-orders', icon: Truck },
            { title: 'Goods Receiving (GRN)', href: '/restaurant/inventory/grns', icon: PackageCheck },
            { title: 'Transfers & Stocktakes', href: '/restaurant/inventory/stocktakes', icon: ArrowRightLeft },
        ],
    },
    {
        id: 'menu_management',
        label: 'Menu Management',
        icon: UtensilsCrossed,
        defaultOpen: false,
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
            { title: 'Loyalty & Vouchers', href: '/restaurant/promotions/vouchers', icon: Ticket },
            { title: 'Manual Discounts', href: '/restaurant/pricing/manual-discounts', icon: Percent },
        ],
    },
    {
        id: 'administration',
        label: 'Administration',
        icon: SlidersHorizontal,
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
            { title: 'Channel Isolation Suite', href: '/restaurant/channels/isolation', icon: ShieldCheck },
            { title: 'Storefront Verification', href: '/restaurant/storefront/verification', icon: ShieldCheck },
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
