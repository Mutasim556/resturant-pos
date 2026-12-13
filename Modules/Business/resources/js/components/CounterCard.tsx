import { Link } from '@inertiajs/react';
import { Building2, MapPin, Monitor, Star, Users } from 'lucide-react';
import { AnimatedEntityCard, type EntityCardVariant } from '@/components/shared/animated-entity-card';
import { EntityCardActions } from '@/components/shared/entity-card-actions';
import { EntityCardHeader } from '@/components/shared/entity-card-header';
import { EntityStatusSwitch } from '@/components/shared/entity-status-switch';
import { StatusBadge } from '@/components/shared/status-badge';

export interface CounterRecord {
    id: string;
    business_id: string;
    branch_id: string;
    code: string;
    name: string;
    display_name: string | null;
    description: string | null;
    counter_type: string;
    location_description: string | null;
    status: 'active' | 'inactive' | 'archived';
    is_default: boolean;
    colour_variant: string;
    settings?: Record<string, unknown>;
    version: number;
    employee_assignments_count?: number;
    branch?: { id: string; name: string; code: string; status: string } | null;
}

const TYPE_VARIANT_MAP: Record<string, EntityCardVariant> = {
    main_billing: 'sage',
    takeaway: 'blue',
    telephone: 'violet',
    dine_in: 'amber',
    collection: 'emerald',
    mobile_pos: 'teal',
    backup: 'coral',
    general: 'sage',
};

interface CounterCardProps {
    counter: CounterRecord;
    index: number;
    onView: (counter: CounterRecord) => void;
    onEdit: (counter: CounterRecord) => void;
    onSetDefault: (counter: CounterRecord) => void;
    onToggleStatus: (counter: CounterRecord, nextStatus: 'active' | 'inactive') => void;
    onArchive: (counter: CounterRecord) => void;
    onRestore: (counter: CounterRecord) => void;
}

export function CounterCard({
    counter,
    index,
    onView,
    onEdit,
    onSetDefault,
    onToggleStatus,
    onArchive,
    onRestore,
}: CounterCardProps) {
    const variant = TYPE_VARIANT_MAP[counter.counter_type] ?? 'sage';
    const isArchived = counter.status === 'archived';
    const isActive = counter.status === 'active';

    return (
        <AnimatedEntityCard index={index} variant={variant}>
            <EntityCardHeader
                variant={variant}
                icon={Monitor}
                title={counter.display_name || counter.name}
                subtitle={`${counter.code} · ${counter.counter_type.replace('_', ' ')}`}
                badge={
                    <div className="flex items-center gap-1.5">
                        {counter.is_default && <StatusBadge label="Default" variant="info" />}
                        <StatusBadge label={counter.status} variant={isActive ? 'success' : isArchived ? 'neutral' : 'warning'} />
                    </div>
                }
            />

            <div className="flex flex-1 flex-col gap-2.5 p-4 text-xs text-muted-foreground">
                <div className="flex items-center gap-2">
                    <Building2 className="h-3.5 w-3.5 shrink-0 text-[#2E5A3E] dark:text-[#86D7B5]" />
                    <span className="truncate font-medium text-foreground">
                        {counter.branch ? `${counter.branch.name} (${counter.branch.code})` : 'Unassigned branch'}
                    </span>
                </div>
                <div className="flex items-center gap-2">
                    <MapPin className="h-3.5 w-3.5 shrink-0" />
                    <span className="truncate">{counter.location_description || 'No location description'}</span>
                </div>
                <div className="flex items-center gap-2">
                    <Users className="h-3.5 w-3.5 shrink-0" />
                    <span>{counter.employee_assignments_count ?? 0} assigned employees</span>
                </div>
            </div>

            <EntityCardActions
                left={
                    !isArchived ? (
                        <EntityStatusSwitch
                            checked={isActive}
                            onCheckedChange={(checked) => onToggleStatus(counter, checked ? 'active' : 'inactive')}
                            label={isActive ? 'Active' : 'Inactive'}
                        />
                    ) : (
                        <span className="text-xs font-medium text-muted-foreground">Archived</span>
                    )
                }
                right={
                    <div className="flex items-center gap-1.5">
                        {isActive && !counter.is_default && (
                            <button
                                type="button"
                                onClick={() => onSetDefault(counter)}
                                className="inline-flex items-center gap-1 rounded-full border border-border bg-background px-2.5 py-1.5 text-xs font-medium hover:bg-muted"
                                title="Set as default counter"
                            >
                                <Star className="h-3 w-3 text-amber-500" />
                            </button>
                        )}
                        <button
                            type="button"
                            onClick={() => onView(counter)}
                            className="inline-flex items-center rounded-full bg-[#1C452C] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-[#14301E] dark:bg-[#2E5A3E]"
                        >
                            View
                        </button>
                        {!isArchived && (
                            <>
                                <button
                                    type="button"
                                    onClick={() => onEdit(counter)}
                                    className="inline-flex items-center rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium transition hover:bg-muted"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    onClick={() => onArchive(counter)}
                                    className="inline-flex items-center rounded-full border border-destructive/40 px-3 py-1.5 text-xs font-medium text-destructive transition hover:bg-destructive/10"
                                >
                                    Archive
                                </button>
                            </>
                        )}
                        {isArchived && (
                            <button
                                type="button"
                                onClick={() => onRestore(counter)}
                                className="inline-flex items-center rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium transition hover:bg-muted"
                            >
                                Restore
                            </button>
                        )}
                    </div>
                }
            />
        </AnimatedEntityCard>
    );
}
