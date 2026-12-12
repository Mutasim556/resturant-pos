import { Head, usePage } from '@inertiajs/react';
import { Check, Clock, Flame, Leaf } from 'lucide-react';
import { useState } from 'react';
import { AnimatedNumber } from '@/components/theme/AnimatedNumber';
import { AnimatedProgress } from '@/components/theme/AnimatedProgress';
import { FloatingToast } from '@/components/theme/FloatingToast';

const calendarDays = Array.from({ length: 30 }, (_, i) => {
    const day = i + 1;
    if (day === 5 || day === 12) return { day, status: 'exception' as const };
    if (day <= 17) return { day, status: 'completed' as const };
    if (day === 18) return { day, status: 'today' as const };
    return { day, status: 'upcoming' as const };
});

const categorySales = [
    { name: 'Kebabs', amount: '£485.50', pct: 82, bg: 'bg-[#C5D9A5]' },
    { name: 'Burgers', amount: '£378.25', pct: 64, bg: 'bg-[#F2D0BA]' },
    { name: 'Chicken', amount: '£295.00', pct: 50, bg: 'bg-[#EADAA6]' },
    { name: 'Drinks', amount: '£126.00', pct: 24, bg: 'bg-[#D1E2E9]' },
];

const comingUp = [
    { time: '18:30', ref: 'Order #104', type: 'Collection', amount: '£27.99' },
    { time: '18:45', ref: 'Order #108', type: 'Collection', amount: '£19.98' },
    { time: '19:00', ref: 'Order #112', type: 'Collection', amount: '£34.50' },
];

const workloadWaitMap = {
    Quiet: '8–10 min',
    Normal: '15–20 min',
    Busy: '25–35 min',
} as const;

function getGreeting(): string {
    const hour = new Date().getHours();
    if (hour < 12) return 'Good morning';
    if (hour < 18) return 'Good afternoon';
    return 'Good evening';
}

export default function Dashboard() {
    const { auth } = usePage<{ auth: { user: { name: string } } }>().props;
    const displayName = auth?.user?.name?.split(' ').pop() ?? 'Admin';
    const [workload, setWorkload] = useState<'Quiet' | 'Normal' | 'Busy'>('Normal');
    const [prevWorkload, setPrevWorkload] = useState<'Quiet' | 'Normal' | 'Busy'>('Normal');
    const [toastOpen, setToastOpen] = useState(false);

    const handleWorkloadChange = (next: 'Quiet' | 'Normal' | 'Busy') => {
        if (next === workload) return;
        setPrevWorkload(workload);
        setWorkload(next);
        setToastOpen(true);
    };

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-5 bg-[#FAF8F3] px-8 pb-8 pt-2 text-[#20251F] dark:bg-[#0D120E] dark:text-[#EFF3E9]">
                {/* Greeting & Demo Badge */}
                <div>
                    <h1 className="text-4xl font-semibold tracking-tight">
                        {getGreeting()}, {displayName}.
                    </h1>
                    <p className="mt-1 text-sm text-[#73776C] dark:text-[#9FA99B]">
                        Here&apos;s what&apos;s happening in your restaurant today.
                    </p>
                    <span className="mt-2.5 inline-block rounded-full bg-[#EADAA6] px-3 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-[#20251F]">
                        DEMO DATA — Design preview
                    </span>
                </div>

                {/* Top Row: 2.05fr Operations + 1fr Today's Sales */}
                <div className="grid gap-5 lg:grid-cols-[minmax(0,2.05fr)_minmax(0,1fr)]">
                    {/* Restaurant Operations Overview */}
                    <div className="flex flex-col justify-between rounded-[20px] border border-[#E8E4DA] bg-[#F9F6F1] p-6 shadow-[0_2px_5px_rgba(35,42,30,0.04)] dark:border-[#293326] dark:bg-[#171F16]">
                        <div className="grid gap-6 md:grid-cols-2">
                            <div className="flex flex-col justify-between">
                                <div>
                                    <div className="text-[11px] font-semibold uppercase tracking-widest text-[#73776C] dark:text-[#9FA99B]">
                                        Restaurant Operations
                                    </div>
                                    <div className="mt-3 flex items-baseline gap-2">
                                        <span className="text-4xl font-semibold tracking-tight tabular-nums">
                                            <AnimatedNumber value={86} />
                                        </span>
                                        <span className="text-base text-[#73776C] dark:text-[#9FA99B]">
                                            / 120 orders
                                        </span>
                                    </div>
                                    <div className="mt-4 flex items-center gap-3">
                                        <div className="flex-1">
                                            <AnimatedProgress value={72} />
                                        </div>
                                        <span className="text-xs font-medium tabular-nums text-[#73776C]">72%</span>
                                    </div>
                                </div>

                                <div className="mt-6 flex items-center gap-8 border-t border-[#E8E4DA] pt-4 dark:border-[#293326]">
                                    <div className="flex items-center gap-3">
                                        <span className="flex h-9 w-9 items-center justify-center rounded-full bg-[#C5D9A5]/50 text-[#24432B] dark:bg-[#294732] dark:text-[#CADFA4]">
                                            <Clock className="h-4 w-4" />
                                        </span>
                                        <div>
                                            <div className="text-lg font-semibold tabular-nums">15 min</div>
                                            <div className="text-[11px] text-[#73776C]">Average wait</div>
                                        </div>
                                    </div>
                                    <div>
                                        <div className="text-lg font-semibold tabular-nums">12</div>
                                        <div className="text-[11px] text-[#73776C]">Preparing</div>
                                    </div>
                                </div>
                            </div>

                            {/* 30-day Calendar Grid */}
                            <div>
                                <div className="mb-2 grid grid-cols-7 text-center text-[10px] font-semibold uppercase text-[#73776C]">
                                    {['M', 'T', 'W', 'T', 'F', 'S', 'S'].map((d, idx) => (
                                        <span key={idx}>{d}</span>
                                    ))}
                                </div>
                                <div className="grid grid-cols-7 gap-2">
                                    {calendarDays.map((d) => (
                                        <span
                                            key={d.day}
                                            className={`mx-auto flex h-8 w-8 items-center justify-center rounded-full text-xs font-medium tabular-nums transition-transform duration-200 ${
                                                d.status === 'completed'
                                                    ? 'bg-[#24432B] text-[#F8F5EB] dark:bg-[#CADFA4] dark:text-[#20301D]'
                                                    : d.status === 'exception'
                                                      ? 'bg-[#EADAA6] text-[#20251F]'
                                                      : d.status === 'today'
                                                        ? 'border-2 border-[#24432B] font-semibold text-[#20251F] dark:border-[#CADFA4] dark:text-[#EFF3E9]'
                                                        : 'border border-[#E8E4DA] text-[#73776C] dark:border-[#293326] dark:text-[#9FA99B]'
                                            }`}
                                        >
                                            {d.status === 'completed' ? <Check className="h-3.5 w-3.5" /> : d.day}
                                        </span>
                                    ))}
                                </div>
                            </div>
                        </div>

                        {/* Legend */}
                        <div className="mt-5 flex flex-wrap items-center gap-5 border-t border-[#E8E4DA] pt-3 text-[11px] text-[#73776C] dark:border-[#293326] dark:text-[#9FA99B]">
                            <span className="flex items-center gap-1.5">
                                <span className="h-2.5 w-2.5 rounded-full bg-[#24432B] dark:bg-[#CADFA4]" /> Completed
                            </span>
                            <span className="flex items-center gap-1.5">
                                <span className="h-2.5 w-2.5 rounded-full bg-[#EADAA6]" /> Exception
                            </span>
                            <span className="flex items-center gap-1.5">
                                <span className="h-2.5 w-2.5 rounded-full border-2 border-[#24432B] dark:border-[#CADFA4]" /> Today
                            </span>
                            <span className="flex items-center gap-1.5">
                                <span className="h-2.5 w-2.5 rounded-full border border-[#E8E4DA] dark:border-[#293326]" /> Upcoming
                            </span>
                        </div>
                    </div>

                    {/* Today's Sales */}
                    <div className="flex flex-col justify-between rounded-[20px] border border-[#E8E4DA] bg-[#F9F6F1] p-6 shadow-[0_2px_5px_rgba(35,42,30,0.04)] dark:border-[#293326] dark:bg-[#171F16]">
                        <div>
                            <div className="text-[11px] font-semibold uppercase tracking-widest text-[#73776C] dark:text-[#9FA99B]">
                                Today&apos;s Sales
                            </div>
                            <div className="mt-2 text-4xl font-semibold tracking-tight tabular-nums">
                                <AnimatedNumber value={148550} format="gbp" />
                            </div>
                            <p className="mt-0.5 text-xs text-[#73776C] dark:text-[#9FA99B]">
                                Revenue from completed orders
                            </p>
                        </div>

                        <svg viewBox="0 0 260 95" className="my-3 h-24 w-full">
                            <defs>
                                <linearGradient id="dashSalesFill" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stopColor="#536B43" stopOpacity="0.24" />
                                    <stop offset="100%" stopColor="#536B43" stopOpacity="0" />
                                </linearGradient>
                            </defs>
                            <path
                                d="M0 82 L45 70 L90 56 L135 42 L180 30 L225 18 L260 8 L260 95 L0 95 Z"
                                fill="url(#dashSalesFill)"
                            />
                            <path
                                d="M0 82 L45 70 L90 56 L135 42 L180 30 L225 18 L260 8"
                                fill="none"
                                stroke="#536B43"
                                strokeWidth="2.5"
                            />
                        </svg>

                        <div className="grid grid-cols-2 gap-3">
                            <div className="rounded-xl bg-[#F1EEE5] p-3 dark:bg-[#20291D]">
                                <div className="text-[10px] font-semibold uppercase text-[#73776C]">Average order</div>
                                <div className="mt-0.5 text-sm font-bold tabular-nums">£17.27</div>
                            </div>
                            <div className="rounded-xl bg-[#F1EEE5] p-3 dark:bg-[#20291D]">
                                <div className="text-[10px] font-semibold uppercase text-[#73776C]">Orders</div>
                                <div className="mt-0.5 text-sm font-bold tabular-nums">86</div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Second Row: 1.25fr Sales by Category + 1fr Kitchen Workload + 0.74fr Coming Up */}
                <div className="grid gap-5 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)_minmax(0,0.74fr)]">
                    {/* Sales by Category */}
                    <div className="rounded-[20px] border border-[#E8E4DA] bg-[#F9F6F1] p-5 shadow-[0_2px_5px_rgba(35,42,30,0.04)] dark:border-[#293326] dark:bg-[#171F16]">
                        <div className="mb-4 text-[11px] font-semibold uppercase tracking-widest text-[#73776C] dark:text-[#9FA99B]">
                            Sales by Category
                        </div>
                        <div className="space-y-3.5">
                            {categorySales.map((c) => (
                                <div key={c.name} className="flex items-center gap-3">
                                    <span className={`h-8 w-8 shrink-0 rounded-xl ${c.bg}`} />
                                    <div className="w-20">
                                        <div className="text-xs font-semibold">{c.name}</div>
                                        <div className="text-[10px] text-[#73776C]">Sales today</div>
                                    </div>
                                    <div className="flex-1">
                                        <AnimatedProgress value={c.pct} />
                                    </div>
                                    <span className="w-14 text-right text-xs font-semibold tabular-nums">
                                        {c.amount}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </div>

                    {/* Kitchen Workload */}
                    <div className="flex flex-col justify-between rounded-[20px] border border-[#E8E4DA] bg-[#F9F6F1] p-5 shadow-[0_2px_5px_rgba(35,42,30,0.04)] dark:border-[#293326] dark:bg-[#171F16]">
                        <div>
                            <div className="text-[11px] font-semibold uppercase tracking-widest text-[#73776C] dark:text-[#9FA99B]">
                                Kitchen Workload
                            </div>
                            <p className="mt-1 text-xs text-[#73776C]">How busy is the kitchen?</p>
                            <div className="mt-4 grid grid-cols-3 gap-2.5">
                                {(
                                    [
                                        { id: 'Quiet', icon: Leaf },
                                        { id: 'Normal', icon: Clock },
                                        { id: 'Busy', icon: Flame },
                                    ] as const
                                ).map(({ id, icon: Icon }) => {
                                    const active = workload === id;
                                    return (
                                        <button
                                            key={id}
                                            type="button"
                                            onClick={() => handleWorkloadChange(id)}
                                            className={`flex flex-col items-center gap-1.5 rounded-xl border py-3 text-xs font-medium transition ${
                                                active
                                                    ? 'border-[#536B43] bg-[#C5D9A5]/45 text-[#203324] dark:border-[#CADFA4] dark:bg-[#294732] dark:text-[#EFF3E9]'
                                                    : 'border-[#E8E4DA] bg-[#F1EEE5] text-[#73776C] hover:bg-[#E8E4DA]/60 dark:border-[#293326] dark:bg-[#20291D]'
                                            }`}
                                        >
                                            <Icon className="h-4 w-4" />
                                            <span>{id}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="mt-4 border-t border-[#E8E4DA] pt-3 dark:border-[#293326]">
                            <div className="text-[11px] text-[#73776C]">Expected waiting time</div>
                            <div className="mt-0.5 text-2xl font-bold tabular-nums">
                                {workloadWaitMap[workload]}
                            </div>
                        </div>
                    </div>

                    {/* Coming Up */}
                    <div className="rounded-[20px] border border-[#E8E4DA] bg-[#F9F6F1] p-5 shadow-[0_2px_5px_rgba(35,42,30,0.04)] dark:border-[#293326] dark:bg-[#171F16]">
                        <div className="mb-4 text-[11px] font-semibold uppercase tracking-widest text-[#73776C] dark:text-[#9FA99B]">
                            Coming Up
                        </div>
                        <div className="space-y-3">
                            {comingUp.map((o) => (
                                <div key={o.ref} className="flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2.5">
                                        <div className="rounded-lg bg-[#F1EEE5] px-2 py-1 text-center dark:bg-[#20291D]">
                                            <div className="text-xs font-semibold tabular-nums">{o.time}</div>
                                            <div className="text-[9px] uppercase text-[#73776C]">Today</div>
                                        </div>
                                        <div>
                                            <div className="text-xs font-semibold">{o.ref}</div>
                                            <div className="text-[11px] text-[#73776C]">{o.type}</div>
                                        </div>
                                    </div>
                                    <span className="text-xs font-semibold tabular-nums">{o.amount}</span>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>

            <FloatingToast
                open={toastOpen}
                message={`Kitchen workload updated to ${workload}`}
                onUndo={() => {
                    setWorkload(prevWorkload);
                    setToastOpen(false);
                }}
                onClose={() => setToastOpen(false)}
            />
        </>
    );
}
