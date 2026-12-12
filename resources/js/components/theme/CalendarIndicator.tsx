export interface CalendarDay {
    label: string;
    day: number;
    status: 'completed' | 'current' | 'pending' | 'exception';
}

const statusClasses: Record<CalendarDay['status'], string> = {
    completed: 'bg-[#24432B] text-[#F8F5EB] dark:bg-[#CADFA4] dark:text-[#20301D]',
    current: 'border-2 border-[#24432B] bg-[#F8F5EB] text-[#20251F] dark:border-[#CADFA4] dark:bg-[#20291D] dark:text-[#EFF3E9]',
    pending: 'border border-[#E8E4DA] bg-transparent text-[#73776C] dark:border-[#293326] dark:text-[#9FA99B]',
    exception: 'bg-[#EADAA6] text-[#20251F] dark:bg-[#A78335]/30 dark:text-[#EFF3E9]',
};

export function CalendarIndicator({ days }: { days: CalendarDay[] }) {
    return (
        <div className="grid grid-cols-7 gap-2">
            {days.map((d) => (
                <div key={`${d.label}-${d.day}`} className="flex flex-col items-center gap-1.5">
                    <span className="text-[10px] font-medium uppercase tracking-wider text-[#73776C] dark:text-[#9FA99B]">
                        {d.label}
                    </span>
                    <span
                        className={`flex h-9 w-9 items-center justify-center rounded-full text-xs font-semibold tabular-nums transition-all duration-300 ${statusClasses[d.status]}`}
                    >
                        {d.day}
                    </span>
                </div>
            ))}
        </div>
    );
}
