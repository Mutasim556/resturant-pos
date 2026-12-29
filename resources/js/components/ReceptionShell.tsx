import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { motion, useReducedMotion } from 'motion/react';
import { ArrowLeft, LayoutGrid, CalendarClock, Users } from 'lucide-react';

interface ReceptionShellProps {
  title: string;
  activeTab: 'floor' | 'reservations' | 'waitlist';
  breadcrumb: string;
  actions?: React.ReactNode;
  children: React.ReactNode;
}

const TABS = [
  { id: 'floor', label: 'Floor Plan', href: '/restaurant/dine-in/floor', icon: LayoutGrid },
  { id: 'reservations', label: 'Reservations', href: '/restaurant/dine-in/reservations', icon: CalendarClock },
  { id: 'waitlist', label: 'Walk-in Waitlist', href: '/restaurant/dine-in/waitlist', icon: Users },
] as const;

export function ReceptionShell({ title, activeTab, breadcrumb, actions, children }: ReceptionShellProps) {
  const reduced = useReducedMotion();

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3] flex flex-col">
      <Head title={`${title} — Spice N Grill`} />

      <header className="sticky top-0 z-20 bg-[#1E3823] text-[#FAF8F3] px-4 py-3 shadow-md">
        <div className="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
          <div className="flex flex-wrap items-center gap-3">
            <Link
              href="/restaurant/pos"
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] hover:bg-[#2d5436] text-sm font-medium transition"
            >
              <ArrowLeft className="w-4 h-4" />
              POS
            </Link>

            <nav aria-label="Reception workspaces" className="inline-flex rounded-xl bg-[#24432B] p-1 gap-1">
              {TABS.map((tab) => {
                const Icon = tab.icon;
                const isActive = tab.id === activeTab;
                return (
                  <Link
                    key={tab.id}
                    href={tab.href}
                    className={`inline-flex items-center gap-1.5 min-h-[38px] px-3 rounded-lg text-xs font-semibold transition ${
                      isActive
                        ? 'bg-[#FAF8F3] text-[#1E3823] shadow-sm'
                        : 'text-[#FAF8F3]/90 hover:bg-[#1E3823]/50'
                    }`}
                  >
                    <Icon className="w-3.5 h-3.5" />
                    {tab.label}
                  </Link>
                );
              })}
            </nav>

            <div className="hidden sm:block">
              <div className="flex items-center gap-2">
                <span className="text-sm font-bold tracking-tight">{title}</span>
                <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#CADFA4] text-[#1E3823]">
                  DEV MODE
                </span>
              </div>
              <p className="text-[11px] text-[#CADFA4]">{breadcrumb}</p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2">{actions}</div>
        </div>
      </header>

      <motion.main
        initial={reduced ? false : { opacity: 0, y: 10 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: reduced ? 0 : 0.3, ease: 'easeOut' }}
        className="flex-1 max-w-7xl w-full mx-auto px-4 py-5 space-y-5"
      >
        {children}
      </motion.main>
    </div>
  );
}
