interface TabItem {
    id: string;
    label: string;
    count?: number;
}

export function ThemeTabs({
    items,
    activeId,
    onChange,
}: {
    items: TabItem[];
    activeId: string;
    onChange: (id: string) => void;
}) {
    return (
        <div
            role="tablist"
            className="inline-flex rounded-full border border-[#E8E4DA] bg-[#F1EEE5] p-1 dark:border-[#293326] dark:bg-[#20291D]"
        >
            {items.map((item) => {
                const active = item.id === activeId;
                return (
                    <button
                        key={item.id}
                        role="tab"
                        aria-selected={active}
                        type="button"
                        onClick={() => onChange(item.id)}
                        className={`flex items-center gap-1.5 rounded-full px-4 py-1.5 text-xs font-medium transition-all duration-200 ${
                            active
                                ? 'bg-[#24432B] text-[#F8F5EB] shadow-sm dark:bg-[#CADFA4] dark:text-[#20301D]'
                                : 'text-[#73776C] hover:text-[#20251F] dark:text-[#9FA99B] dark:hover:text-[#EFF3E9]'
                        }`}
                    >
                        <span>{item.label}</span>
                        {item.count !== undefined && (
                            <span className="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px] tabular-nums dark:bg-white/10">
                                {item.count}
                            </span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}
