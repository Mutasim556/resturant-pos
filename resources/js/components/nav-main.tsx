import { Link } from '@inertiajs/react';
import { LayoutGroup, motion, useReducedMotion } from 'motion/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { motionSprings } from '@/lib/motion-config';
import type { NavItem } from '@/types';

export function NavMain({ items }: { items: NavItem[] }) {
    const { isCurrentUrl } = useCurrentUrl();
    const reduced = useReducedMotion();

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel className="text-[10px] font-semibold uppercase tracking-widest text-[#9FB19B]">
                Workspace
            </SidebarGroupLabel>
            <LayoutGroup id="sidebar-nav">
                <SidebarMenu>
                    {items.map((item) => {
                        const active = isCurrentUrl(item.href);
                        return (
                            <SidebarMenuItem key={item.title} className="relative">
                                <SidebarMenuButton
                                    asChild
                                    isActive={active}
                                    tooltip={{ children: item.title }}
                                    className="relative z-10 data-[active=true]:bg-transparent data-[active=true]:text-[#203324] dark:data-[active=true]:bg-transparent dark:data-[active=true]:text-[#20301D]"
                                >
                                    <Link href={item.href} prefetch>
                                        {active && (
                                            <motion.div
                                                layoutId="sidebar-active-indicator"
                                                transition={reduced ? { duration: 0 } : motionSprings.sidebar}
                                                className="pointer-events-none absolute inset-0 -z-10 rounded-xl bg-[#F8F5EB] dark:bg-[#CADFA4]"
                                            />
                                        )}
                                        {item.icon && <item.icon />}
                                        <span>{item.title}</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        );
                    })}
                </SidebarMenu>
            </LayoutGroup>
        </SidebarGroup>
    );
}
