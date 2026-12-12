import { UtensilsCrossed } from 'lucide-react';

export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-9 items-center justify-center rounded-xl bg-[#F8F5EB]/15 text-[#F8F5EB] ring-1 ring-white/15">
                <UtensilsCrossed className="size-4" />
            </div>
            <div className="ml-1.5 grid flex-1 text-left text-sm leading-tight">
                <span className="truncate font-semibold text-[#F8F5EB]">Restaurant</span>
                <span className="truncate text-[11px] text-[#9FB19B]">POS &amp; Management</span>
            </div>
        </>
    );
}
