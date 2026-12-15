import { Link } from '@inertiajs/react';
import { AnimatePresence, LayoutGroup, motion, useReducedMotion } from 'motion/react';
import { ChevronRight, type LucideIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import {
    SidebarGroup,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { motionSprings } from '@/lib/motion-config';
import type { NavItem } from '@/types';

export interface NavGroupConfig {
    id: string;
    label: string;
    icon?: LucideIcon;
    defaultOpen?: boolean;
    items: NavItem[];
}

export function NavMain({ items, groups }: { items?: NavItem[]; groups?: NavGroupConfig[] }) {
    const { isCurrentUrl } = useCurrentUrl();
    const reduced = useReducedMotion();

    const resolvedGroups: NavGroupConfig[] = groups ?? [
        { id: 'workspace', label: 'Workspace', defaultOpen: true, items: items ?? [] },
    ];

    const [openGroups, setOpenGroups] = useState<Record<string, boolean>>(() => {
        const initial: Record<string, boolean> = {};
        try {
            const saved = localStorage.getItem('restaurant_sidebar_groups');
            if (saved) {
                Object.assign(initial, JSON.parse(saved));
            }
        } catch {
            // ignore storage errors
        }
        for (const g of resolvedGroups) {
            if (initial[g.id] === undefined) {
                initial[g.id] = g.defaultOpen ?? false;
            }
        }
        return initial;
    });

    // Automatically expand the group containing the active route
    useEffect(() => {
        setOpenGroups((prev) => {
            let changed = false;
            const next = { ...prev };
            for (const g of resolvedGroups) {
                if (g.items.some((item) => isCurrentUrl(item.href)) && !next[g.id]) {
                    next[g.id] = true;
                    changed = true;
                }
            }
            return changed ? next : prev;
        });
    }, [resolvedGroups, isCurrentUrl]);

    const toggleGroup = (id: string) => {
        setOpenGroups((prev) => {
            const next = { ...prev, [id]: !prev[id] };
            try {
                localStorage.setItem('restaurant_sidebar_groups', JSON.stringify(next));
            } catch {
                // ignore
            }
            return next;
        });
    };

    return (
        <LayoutGroup id="sidebar-nav">
            <div className="space-y-1.5 px-2">
                {resolvedGroups.map((group) => {
                    const isOpen = !!openGroups[group.id];
                    const hasActiveChild = group.items.some((item) => isCurrentUrl(item.href));
                    const GroupIcon = group.icon;

                    return (
                        <SidebarGroup key={group.id} className="p-0">
                            <button
                                type="button"
                                onClick={() => toggleGroup(group.id)}
                                aria-expanded={isOpen}
                                className={`flex w-full items-center justify-between rounded-xl px-2.5 py-2 text-[11px] font-semibold uppercase tracking-wider transition-colors duration-150 ${
                                    hasActiveChild
                                        ? 'bg-[#2D4931] text-[#CADFA4] dark:bg-[#203524]'
                                        : 'text-[#91A58D] hover:bg-[#39563E]/60 hover:text-[#E1EBDD] dark:hover:bg-[#304632]/60'
                                }`}
                            >
                                <span className="flex items-center gap-2 truncate">
                                    {GroupIcon && <GroupIcon className="h-3.5 w-3.5 shrink-0" />}
                                    <span className="truncate">{group.label}</span>
                                </span>
                                <motion.span
                                    animate={{ rotate: isOpen ? 90 : 0 }}
                                    transition={reduced ? { duration: 0 } : { duration: 0.2 }}
                                >
                                    <ChevronRight className="h-3.5 w-3.5 shrink-0" />
                                </motion.span>
                            </button>

                            <AnimatePresence initial={false}>
                                {isOpen && (
                                    <motion.div
                                        initial={reduced ? false : { height: 0, opacity: 0 }}
                                        animate={{ height: 'auto', opacity: 1 }}
                                        exit={reduced ? undefined : { height: 0, opacity: 0 }}
                                        transition={reduced ? { duration: 0 } : { duration: 0.22 }}
                                        className="overflow-hidden"
                                    >
                                        <SidebarMenu className="mt-1 space-y-0.5 border-l border-[#4A664A]/60 pl-2">
                                            {group.items.map((item) => {
                                                const active = isCurrentUrl(item.href);
                                                return (
                                                    <SidebarMenuItem key={item.title} className="relative">
                                                        <SidebarMenuButton
                                                            asChild
                                                            isActive={active}
                                                            tooltip={{ children: item.title }}
                                                            className="relative z-10 h-9 text-[13px] data-[active=true]:bg-transparent data-[active=true]:text-[#24432B] dark:data-[active=true]:bg-transparent dark:data-[active=true]:text-[#203324]"
                                                        >
                                                            <Link href={item.href} prefetch>
                                                                {active && (
                                                                    <motion.div
                                                                        layoutId="sidebar-active-indicator"
                                                                        transition={reduced ? { duration: 0 } : motionSprings.sidebar}
                                                                        className="pointer-events-none absolute inset-0 -z-10 rounded-xl bg-[#FAF8F3] dark:bg-[#CADFA4]"
                                                                    />
                                                                )}
                                                                {item.icon && <item.icon className="h-4 w-4 shrink-0" />}
                                                                <span className="truncate">{item.title}</span>
                                                            </Link>
                                                        </SidebarMenuButton>
                                                    </SidebarMenuItem>
                                                );
                                            })}
                                        </SidebarMenu>
                                    </motion.div>
                                )}
                            </AnimatePresence>
                        </SidebarGroup>
                    );
                })}
            </div>
        </LayoutGroup>
    );
}
