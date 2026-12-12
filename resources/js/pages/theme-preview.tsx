import { Head, usePage } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useState } from 'react';
import { AnimatedNumber } from '@/components/theme/AnimatedNumber';
import { AnimatedProgress } from '@/components/theme/AnimatedProgress';
import { FloatingToast } from '@/components/theme/FloatingToast';

const calendarDays = Array.from({ length: 30 }, (_, i) => ({
    day: i + 1,
    completed: i < 17,
}));

const categories = [
    { name: 'Kebabs', amount: '£485', pct: 82, bg: 'bg-[#C5D9A5]' },
    { name: 'Burgers', amount: '£378', pct: 64, bg: 'bg-[#F2D0BA]' },
    { name: 'Chicken', amount: '£295', pct: 50, bg: 'bg-[#EADAA6]' },
    { name: 'Drinks', amount: '£126', pct: 24, bg: 'bg-[#D1E2E9]' },
];

const upcoming = [
    { time: '18:30', ref: 'Order #104', type: 'Collection', amount: '£27.99' },
    { time: '18:45', ref: 'Order #108', type: 'Collection', amount: '£19.98' },
    { time: '19:00', ref: 'Order #112', type: 'Collection', amount: '£34.50' },
];

export default function ThemePreview() {
    const { auth } = usePage<{ auth: { user: { name: string } } }>().props;
    const firstName = auth?.user?.name?.split(' ')[0] ?? 'Admin';
    const [kitchenLoad, setKitchenLoad] = useState<'Quiet' | 'Normal' | 'Busy'>('Normal');
    const [toastOpen, setToastOpen] = useState(false);

    return (
        <>
            <Head title="Theme Preview (Sample Data)" />
            <div className="flex flex-1 flex-col gap-5 bg-[#FAF8F3] p-6 text-[#20251F] dark:bg-[#0D120E] dark:text-[#EFF3E9]">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight">
                            Good evening, {firstName}.
                        </h1>
                        <p className="mt-1 text-sm text-[#73776C] dark:text-[#9FA99B]">
                            Here&apos;s what is happening in your restaurant today.
                        </p>
                    </div>
                    <span className="rounded-full bg-[#EADAA6] px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-[#20251F]">
                        Sample Data Preview
                    </span>
                </div>

                {/* Top Row: 2/3 Restaurant Operations + 1/3 Today's Sales */}
                <div className="grid gap-5 lg:grid-cols-3">
                    <div className="grid gap-6 rounded-[20px] border border-[#E8E4DA] bg-[#F8F5F0] p-6 shadow-sm lg:col-span-2 md:grid-cols-2 dark:border-[#293326] dark:bg-[#171F16]">
                        <div className="flex flex-col justify-between">
                            <div>
                                <div className="text-[11px] font-semibold uppercase tracking-widest text-[#73776C] dark:text-[#9FA99B]">
                                    Restaurant Operations
                                </div>
                                <div className="mt-3 flex items-baseline gap-2">
                                    <span className="text-4xl font-bold tabular-nums">
                                        <AnimatedNumber value={86} />
                                    </span>
                                    <span className="text-sm text-[#73776C] dark:text-[#9FA99B]">/ 120 orders</span>
                                </div>
                                <AnimatedProgress value={72} label="72% completed" className="mt-4" />
                            </div>
                            <div className="mt-6 flex gap-10">
                                <div>
                                    <div className="text-xl font-bold tabular-nums">12</div>
                                    <div className="text-xs text-[#73776C] dark:text-[#9FA99B]">Preparing</div>
                                </div>
                                <div>
                                    <div className="text-xl font-bold tabular-nums">8</div>
                                    <div className="text-xs text-[#73776C] dark:text-[#9FA99B]">Ready</div>
                                </div>
                            </div>
                        </div>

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
                                        className={`mx-auto flex h-8 w-8 items-center justify-center rounded-full text-xs font-medium tabular-nums ${
                                            d.completed
                                                ? 'bg-[#24432B] text-[#F8F5EB] dark:bg-[#CADFA4] dark:text-[#20301D]'
                                                : 'border border-[#E8E4DA] text-[#73776C] dark:border-[#293326] dark:text-[#9FA99B]'
                                        }`}
                                    >
                                        {d.completed ? <Check className="h-3.5 w-3.5" /> : d.day}
                                    </span>
                                ))}
                            </div>
                        </div>
                    </div>

                    <div className="flex flex-col justify-between rounded-[20px] border border-[#E8E4DA] bg-[#F8F5F0] p-6 shadow-sm dark:border-[#293326] dark:bg-[#171F16]">
                        <div>
                            <div className="text-[11px] font-semibold uppercase tracking-widest text-[#73776C] dark:text-[#9FA99B]">
                                Today&apos;s Sales
                            </div>
                            <div className="mt-2 text-3xl font-bold tabular-nums">
                                <AnimatedNumber value={148550} format="gbp" />
                            </div>
                            <p className="text-xs text-[#73776C] dark:text-[#9FA99B]">Restaurant sales overview</p>
                        </div>

                        <svg viewBox="0 0 240 80" className="my-3 h-20 w-full">
                            <defs>
                                <linearGradient id="salesFill" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stopColor="#536B43" stopOpacity="0.25" />
                                    <stop offset="100%" stopColor="#536B43" stopOpacity="0" />
                                </linearGradient>
                            </defs>
                            <path
                                d="M0 68 L40 58 L80 48 L120 34 L160 28 L200 14 L240 6 L240 80 L0 80 Z"
                                fill="url(#salesFill)"
                            />
                            <path
                                d="M0 68 L40 58 L80 48 L120 34 L160 28 L200 14 L240 6"
                                fill="none"
                                stroke="#536B43"
                                strokeWidth="2.5"
                            />
                        </svg>

                        <div className="grid grid-cols-2 gap-3">
                            <div className="rounded-xl bg-[#F1EEE5] p-3 dark:bg-[#20291D]">
                                <div className="text-[10px] font-semibold uppercase text-[#73776C]">Average Order</div>
                                <div className="mt-0.5 text-sm font-bold tabular-nums">£17.27</div>
                            </div>
                            <div className="rounded-xl bg-[#F1EEE5] p-3 dark:bg-[#20291D]">
                                <div className="text-[10px] font-semibold uppercase text-[#73776C]">Orders</div>
                                <div className="mt-0.5 text-sm font-bold tabular-nums">86</div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Bottom Row: 3 Columns */}
                <div className="grid gap-5 md:grid-cols-3">
                    <div className="rounded-[20px] border border-[#E8E4DA] bg-[#F8F5F0] p-5 shadow-sm dark:border-[#293326] dark:bg-[#171F16]">
                        <div className="mb-4 text-[11px] font-semibold uppercase tracking-widest text-[#73776C] dark:text-[#9FA99B]">
                            Sales by Category
                        </div>
                        <div className="space-y-3.5">
                            {categories.map((c) => (
                                <div key={c.name} className="flex items-center gap-3">
                                    <span className={`h-7 w-7 shrink-0 rounded-full ${c.bg}`} />
                                    <span className="w-20 text-xs font-medium">{c.name}</span>
                                    <div className="flex-1">
                                        <AnimatedProgress value={c.pct} />
                                    </div>
                                    <span className="w-12 text-right text-xs font-semibold tabular-nums">{c.amount}</span>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="flex flex-col justify-between rounded-[20px] border border-[#E8E4DA] bg-[#F8F5F0] p-5 shadow-sm dark:border-[#293326] dark:bg-[#171F16]">
                        <div>
                            <div className="text-[11px] font-semibold uppercase tracking-widest text-[#73776C] dark:text-[#9FA99B]">
                                Kitchen Status
                            </div>
                            <div className="mt-2 text-xs text-[#73776C]">Current expected wait</div>
                            <div className="mt-1 text-3xl font-bold tabular-nums">15 min</div>
                        </div>
                        <div className="mt-4 grid grid-cols-3 gap-2">
                            {(['Quiet', 'Normal', 'Busy'] as const).map((level) => (
                                <button
                                    key={level}
                                    type="button"
                                    onClick={() => {
                                        setKitchenLoad(level);
                                        setToastOpen(true);
                                    }}
                                    className={`rounded-xl border px-3 py-2.5 text-xs font-medium transition ${
                                        kitchenLoad === level
                                            ? 'border-[#536B43] bg-[#C5D9A5]/40 text-[#203324] dark:border-[#CADFA4] dark:bg-[#294732] dark:text-[#EFF3E9]'
                                            : 'border-[#E8E4DA] bg-[#F1EEE5] text-[#73776C] dark:border-[#293326] dark:bg-[#20291D]'
                                    }`}
                                >
                                    {level}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="rounded-[20px] border border-[#E8E4DA] bg-[#F8F5F0] p-5 shadow-sm dark:border-[#293326] dark:bg-[#171F16]">
                        <div className="mb-4 text-[11px] font-semibold uppercase tracking-widest text-[#73776C] dark:text-[#9FA99B]">
                            Upcoming Orders
                        </div>
                        <div className="space-y-3">
                            {upcoming.map((o) => (
                                <div key={o.ref} className="flex items-center justify-between gap-3">
                                    <div className="flex items-center gap-3">
                                        <span className="rounded-lg bg-[#F1EEE5] px-2.5 py-1.5 text-xs font-semibold tabular-nums dark:bg-[#20291D]">
                                            {o.time}
                                        </span>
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
                message={`Kitchen status set to ${kitchenLoad}`}
                onClose={() => setToastOpen(false)}
            />
        </>
    );
}
