import { Link, usePage } from '@inertiajs/react';
import { Bell, CheckCircle2, Moon, Plus, Search, Sun } from 'lucide-react';
import { AnimatePresence, motion } from 'motion/react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useAppearance } from '@/hooks/use-appearance';
import { triggerThemeCircularReveal } from '@/lib/theme-transition';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { appearance, updateAppearance } = useAppearance();
    const { url } = usePage();
    const isDark = appearance === 'dark';

    const dynamicBreadcrumb = (() => {
        const path = url.split('?')[0];
        if (path === '/restaurant/infrastructure') return 'Restaurant > Infrastructure > Server Infrastructure';
        if (path === '/restaurant/audit-logs') return 'Restaurant > Administration > Audit Logs';
        if (path === '/restaurant/settings') return 'Restaurant > Administration > Restaurant Settings';
        if (path.startsWith('/restaurant/devices/')) return 'Restaurant > Devices > Details';
        if (path === '/restaurant/devices') return 'Restaurant > Administration > Devices';
        if (path.startsWith('/restaurant/counters/')) return 'Restaurant > Billing Counters > Details';
        if (path === '/restaurant/counters') return 'Restaurant > Administration > Billing Counters';
        if (path === '/restaurant/branch-assignments') return 'Restaurant > Administration > Branch Assignments';
        if (path.startsWith('/restaurant/roles/')) return 'Restaurant > Administration > Roles & Permissions > Details';
        if (path === '/restaurant/roles') return 'Restaurant > Administration > Roles & Permissions';
        if (path.startsWith('/restaurant/employees/')) return 'Restaurant > Administration > Employees > Profile';
        if (path === '/restaurant/employees') return 'Restaurant > Administration > Employees';
        if (path.startsWith('/restaurant/branches/')) return 'Restaurant > Branches > Details';
        if (path === '/restaurant/branches') return 'Restaurant > Administration > Branches';
        if (path === '/restaurant/settings/business') return 'Restaurant > Administration > Business Profile';
        if (path === '/theme-preview') return 'Restaurant > Theme Preview';
        return 'Restaurant > Dashboard';
    })();

    return (
        <header className="flex h-16 shrink-0 items-center justify-between gap-3 bg-[#FAF8F3] px-6 transition-[width,height] ease-linear dark:bg-[#0D120E]">
            <div className="flex items-center gap-2.5">
                <SidebarTrigger className="-ml-1 text-[#73776C] hover:text-[#20251F] dark:text-[#9FA99B] dark:hover:text-[#EFF3E9]" />
                {breadcrumbs.length > 0 ? (
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                ) : (
                    <span className="text-xs font-medium text-[#73776C] dark:text-[#9FA99B]">
                        {dynamicBreadcrumb}
                    </span>
                )}
            </div>

            <div className="flex items-center gap-2.5">
                <div className="hidden items-center gap-2 rounded-full border border-[#E8E4DA] bg-[#F1EEE5] px-3.5 py-1.5 text-xs font-medium text-[#20251F] sm:flex dark:border-[#293326] dark:bg-[#20291D] dark:text-[#EFF3E9]">
                    <CheckCircle2 className="h-3.5 w-3.5 text-[#536B43] dark:text-[#BDD594]" />
                    <span>Restaurant workspace</span>
                </div>

                <Link
                    href="/theme-preview"
                    aria-label="Search & Theme Preview"
                    className="flex h-9 w-9 items-center justify-center rounded-full border border-[#E8E4DA] bg-[#F8F5F0] text-[#20251F] transition hover:bg-[#F1EEE5] dark:border-[#293326] dark:bg-[#171F16] dark:text-[#EFF3E9]"
                >
                    <Search className="h-4 w-4" />
                </Link>

                <Link
                    href="/restaurant/settings/business"
                    className="inline-flex h-9 items-center gap-1.5 rounded-full bg-[#24432B] px-4 text-xs font-semibold text-[#F8F5EB] shadow-sm transition hover:bg-[#305638] dark:bg-[#CADFA4] dark:text-[#20301D]"
                >
                    <Plus className="h-3.5 w-3.5" />
                    <span className="hidden sm:inline">Business Profile</span>
                </Link>

                <button
                    type="button"
                    aria-label={isDark ? 'Switch to light mode' : 'Switch to dark mode'}
                    onClick={(e) =>
                        triggerThemeCircularReveal(
                            () => updateAppearance(isDark ? 'light' : 'dark'),
                            e.currentTarget,
                        )
                    }
                    className="relative flex h-9 w-9 items-center justify-center overflow-hidden rounded-full border border-[#E8E4DA] bg-[#F8F5F0] text-[#20251F] transition hover:bg-[#F1EEE5] dark:border-[#293326] dark:bg-[#171F16] dark:text-[#EFF3E9]"
                >
                    <AnimatePresence mode="wait" initial={false}>
                        <motion.span
                            key={isDark ? 'sun' : 'moon'}
                            initial={{ rotate: -45, opacity: 0, scale: 0.7 }}
                            animate={{ rotate: 0, opacity: 1, scale: 1 }}
                            exit={{ rotate: 45, opacity: 0, scale: 0.7 }}
                            transition={{ duration: 0.25 }}
                            className="flex items-center justify-center"
                        >
                            {isDark ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
                        </motion.span>
                    </AnimatePresence>
                </button>

                <button
                    type="button"
                    aria-label="Notifications"
                    className="flex h-9 w-9 items-center justify-center rounded-full border border-[#E8E4DA] bg-[#F8F5F0] text-[#20251F] transition hover:bg-[#F1EEE5] dark:border-[#293326] dark:bg-[#171F16] dark:text-[#EFF3E9]"
                >
                    <Bell className="h-4 w-4" />
                </button>
            </div>
        </header>
    );
}
