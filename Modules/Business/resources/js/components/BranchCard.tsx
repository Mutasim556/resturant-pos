import { router } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    Crown,
    Eye,
    MapPin,
    Pencil,
    Phone,
    Store,
    UtensilsCrossed,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    AnimatedEntityCard,
    ENTITY_CARD_PALETTES,
    type EntityCardVariant,
} from '@/components/shared/animated-entity-card';
import { AnimatedStatusIndicator } from '@/components/shared/animated-status-indicator';
import { EntityCardActions } from '@/components/shared/entity-card-actions';
import { EntityCardHeader } from '@/components/shared/entity-card-header';
import { EntityStatusSwitch } from '@/components/shared/entity-status-switch';
import { cn } from '@/lib/utils';

export interface BranchCardData {
    id: string;
    code: string;
    name: string;
    display_name: string;
    description: string | null;
    status: 'active' | 'inactive' | 'archived';
    trading_status: string;
    is_main_branch: boolean;
    address_line_1: string | null;
    address_line_2: string | null;
    city: string | null;
    county: string | null;
    postcode: string | null;
    telephone: string | null;
    secondary_telephone: string | null;
    email: string | null;
    timezone: string;
    operating_hours: Array<{
        day_of_week: number;
        is_closed: boolean;
        is_24_hours: boolean;
        open_time: string | null;
        close_time: string | null;
        closes_next_day: boolean;
    }>;
    settings: {
        dine_in_enabled?: boolean;
        takeaway_enabled?: boolean;
        collection_enabled?: boolean;
        delivery_enabled?: boolean;
        telephone_orders_enabled?: boolean;
    } | null;
}

const ORDINARY_VARIANTS: EntityCardVariant[] = [
    'emerald',
    'blue',
    'violet',
    'amber',
    'coral',
    'rose',
    'teal',
];

function getBranchVariant(branch: BranchCardData): EntityCardVariant {
    if (branch.is_main_branch) return 'sage';
    let hash = 0;
    for (let i = 0; i < branch.id.length; i++) {
        hash = (hash * 31 + branch.id.charCodeAt(i)) >>> 0;
    }
    return ORDINARY_VARIANTS[hash % ORDINARY_VARIANTS.length];
}

function getTodayHoursText(hours: BranchCardData['operating_hours']): string {
    if (!hours || hours.length === 0) return 'Schedule not configured';
    const today = new Date().getDay();
    const row = hours.find((h) => h.day_of_week === today);
    if (!row) return 'Schedule not configured';
    if (row.is_closed) return 'Closed today';
    if (row.is_24_hours) return 'Open 24 hours';
    if (row.open_time && row.close_time) {
        return `${row.open_time.slice(0, 5)} – ${row.close_time.slice(0, 5)}${row.closes_next_day ? ' (+1d)' : ''}`;
    }
    return 'Schedule not configured';
}

function getEnabledServices(settings: BranchCardData['settings']): string[] {
    if (!settings) return [];
    const list: string[] = [];
    if (settings.dine_in_enabled) list.push('Dine-in');
    if (settings.takeaway_enabled) list.push('Takeaway');
    if (settings.collection_enabled) list.push('Collection');
    if (settings.delivery_enabled) list.push('Delivery');
    if (settings.telephone_orders_enabled) list.push('Phone');
    return list;
}

interface BranchCardProps {
    branch: BranchCardData;
    isSelected: boolean;
    index: number;
    onDetails: (branch: BranchCardData) => void;
    onEdit: (branch: BranchCardData) => void;
}

export function BranchCard({
    branch,
    isSelected,
    index,
    onDetails,
    onEdit,
}: BranchCardProps) {
    const [toggling, setToggling] = useState(false);
    const variant = getBranchVariant(branch);
    const palette = ENTITY_CARD_PALETTES[variant];

    const addressText =
        [branch.address_line_1, branch.city, branch.postcode]
            .filter(Boolean)
            .join(', ') || 'No address configured';
    const phoneText = branch.telephone || 'No telephone configured';
    const hoursText = getTodayHoursText(branch.operating_hours);
    const services = getEnabledServices(branch.settings);

    const handleToggleStatus = () => {
        if (branch.status === 'archived' || toggling) return;
        const nextStatus = branch.status === 'active' ? 'inactive' : 'active';
        setToggling(true);
        router.patch(
            `/restaurant/branches/${branch.id}/status`,
            { status: nextStatus },
            {
                preserveScroll: true,
                onSuccess: () => toast.success(`${branch.display_name} marked ${nextStatus}.`),
                onError: () => toast.error('Could not update branch status.'),
                onFinish: () => setToggling(false),
            },
        );
    };

    const handleSelectBranch = () => {
        if (branch.status === 'archived' || isSelected) return;
        router.post(
            '/restaurant/context/branch',
            { branch_id: branch.id },
            {
                preserveScroll: true,
                onSuccess: () => toast.success(`Switched active branch to ${branch.display_name}`),
                onError: () => toast.error('Could not switch branch context.'),
            },
        );
    };

    return (
        <AnimatedEntityCard variant={variant} selected={isSelected} index={index}>
            {/* SECTION A — Colourful identity header */}
            <EntityCardHeader
                variant={variant}
                icon={Store}
                title={branch.display_name}
                subtitle={branch.code}
                badge={
                    branch.is_main_branch ? (
                        <span
                            className={cn(
                                'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                                palette.badgeBg,
                                palette.badgeText,
                            )}
                        >
                            <Crown className="h-3 w-3" />
                            Main Branch
                        </span>
                    ) : undefined
                }
                status={<AnimatedStatusIndicator status={branch.trading_status} />}
            />

            {/* SECTION B — Branch information and operational status */}
            <div className="flex flex-1 flex-col justify-between gap-3.5 p-5">
                <div className="space-y-2.5 text-xs">
                    <div className="flex items-start gap-2.5">
                        <span className={cn('flex h-7 w-7 shrink-0 items-center justify-center rounded-lg', palette.badgeBg, palette.badgeText)}>
                            <MapPin className="h-3.5 w-3.5" />
                        </span>
                        <div className="min-w-0">
                            <div className={cn('text-[11px] font-medium', palette.secondaryText)}>Address</div>
                            <div className={cn('truncate font-medium', palette.primaryText)} title={addressText}>
                                {addressText}
                            </div>
                        </div>
                    </div>

                    <div className="flex items-start gap-2.5">
                        <span className={cn('flex h-7 w-7 shrink-0 items-center justify-center rounded-lg', palette.badgeBg, palette.badgeText)}>
                            <Phone className="h-3.5 w-3.5" />
                        </span>
                        <div className="min-w-0">
                            <div className={cn('text-[11px] font-medium', palette.secondaryText)}>Telephone</div>
                            <div className={cn('truncate font-medium', palette.primaryText)}>{phoneText}</div>
                        </div>
                    </div>

                    <div className="flex items-start gap-2.5">
                        <span className={cn('flex h-7 w-7 shrink-0 items-center justify-center rounded-lg', palette.badgeBg, palette.badgeText)}>
                            <Clock className="h-3.5 w-3.5" />
                        </span>
                        <div className="min-w-0">
                            <div className={cn('text-[11px] font-medium', palette.secondaryText)}>Today&apos;s Hours</div>
                            <div className={cn('truncate font-medium', palette.primaryText)}>{hoursText}</div>
                        </div>
                    </div>

                    {services.length > 0 && (
                        <div className="flex items-start gap-2.5">
                            <span className={cn('flex h-7 w-7 shrink-0 items-center justify-center rounded-lg', palette.badgeBg, palette.badgeText)}>
                                <UtensilsCrossed className="h-3.5 w-3.5" />
                            </span>
                            <div className="flex flex-wrap gap-1 pt-0.5">
                                {services.slice(0, 3).map((srv) => (
                                    <span
                                        key={srv}
                                        className={cn(
                                            'rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                            palette.badgeBg,
                                            palette.badgeText,
                                        )}
                                    >
                                        {srv}
                                    </span>
                                ))}
                                {services.length > 3 && (
                                    <span
                                        className={cn(
                                            'rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                            palette.badgeBg,
                                            palette.badgeText,
                                        )}
                                    >
                                        +{services.length - 3} more
                                    </span>
                                )}
                            </div>
                        </div>
                    )}
                </div>

                {branch.status !== 'archived' && (
                    <div className="flex items-center justify-between pt-1">
                        <span className={cn('text-xs font-medium', palette.secondaryText)}>
                            Lifecycle Status
                        </span>
                        <EntityStatusSwitch
                            checked={branch.status === 'active'}
                            onToggle={handleToggleStatus}
                            processing={toggling}
                            label={branch.status}
                            ariaLabel={`Toggle ${branch.display_name} active status`}
                        />
                    </div>
                )}
            </div>

            {/* SECTION C — Action footer */}
            <EntityCardActions
                left={
                    <>
                        <button
                            type="button"
                            onClick={() => onDetails(branch)}
                            className={cn(
                                'group/btn inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition-all duration-200 active:scale-95',
                                palette.secondaryAction,
                            )}
                        >
                            <Eye className="h-3.5 w-3.5 transition-transform duration-200 group-hover/btn:scale-110" />
                            Details
                        </button>
                        <button
                            type="button"
                            onClick={() => onEdit(branch)}
                            className={cn(
                                'group/btn inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition-all duration-200 active:scale-95',
                                palette.secondaryAction,
                            )}
                        >
                            <Pencil className="h-3.5 w-3.5 transition-transform duration-200 group-hover/btn:-rotate-12" />
                            Edit
                        </button>
                    </>
                }
                right={
                    branch.status !== 'archived' ? (
                        <button
                            type="button"
                            onClick={handleSelectBranch}
                            disabled={isSelected}
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition-all duration-200 active:scale-95',
                                palette.primaryAction,
                                isSelected && 'cursor-default opacity-95',
                            )}
                        >
                            {isSelected && <CheckCircle2 className="h-3.5 w-3.5" />}
                            {isSelected ? 'Selected' : 'Select Branch'}
                        </button>
                    ) : undefined
                }
            />
        </AnimatedEntityCard>
    );
}
