import { Link } from '@inertiajs/react';
import { Building2, Check, Monitor, MonitorSmartphone, ShieldAlert, X } from 'lucide-react';
import { AnimatedEntityCard, type EntityCardVariant } from '@/components/shared/animated-entity-card';
import { EntityCardActions } from '@/components/shared/entity-card-actions';
import { EntityCardHeader } from '@/components/shared/entity-card-header';
import { StatusBadge } from '@/components/shared/status-badge';

export interface DeviceRecord {
    id: string;
    business_id: string;
    branch_id: string;
    counter_id: string | null;
    code: string;
    name: string;
    device_type: string;
    location_description: string | null;
    status: 'pending_registration' | 'pending_approval' | 'registered' | 'suspended' | 'revoked' | 'archived';
    platform: string | null;
    browser_name: string | null;
    last_seen_at: string | null;
    branch?: { id: string; name: string; code: string } | null;
    counter?: { id: string; name: string; code: string } | null;
}

const TYPE_VARIANT_MAP: Record<string, EntityCardVariant> = {
    pos_terminal: 'sage',
    mobile_pos: 'blue',
    kitchen_display: 'amber',
    customer_display: 'violet',
    admin_device: 'teal',
    collection_display: 'coral',
    kiosk: 'rose',
    branch_server: 'emerald',
};

interface DeviceCardProps {
    device: DeviceRecord;
    index: number;
    onView: (device: DeviceRecord) => void;
    onApprove: (device: DeviceRecord) => void;
    onReject: (device: DeviceRecord) => void;
}

export function DeviceCard({ device, index, onView, onApprove, onReject }: DeviceCardProps) {
    const variant = TYPE_VARIANT_MAP[device.device_type] ?? 'sage';
    const isPendingApproval = device.status === 'pending_approval';
    const statusVariant =
        device.status === 'registered'
            ? 'success'
            : device.status === 'revoked' || device.status === 'suspended'
              ? 'warning'
              : 'neutral';

    return (
        <AnimatedEntityCard index={index} variant={variant}>
            <EntityCardHeader
                variant={variant}
                icon={MonitorSmartphone}
                title={device.name}
                subtitle={`${device.code} · ${device.device_type.replace('_', ' ')}`}
                badge={<StatusBadge label={device.status.replace('_', ' ')} variant={statusVariant} />}
            />

            <div className="flex flex-1 flex-col gap-2 p-4 text-xs text-muted-foreground">
                <div className="flex items-center gap-2">
                    <Building2 className="h-3.5 w-3.5 text-[#2E5A3E] dark:text-[#86D7B5]" />
                    <span className="font-medium text-foreground">{device.branch ? `${device.branch.name} (${device.branch.code})` : '—'}</span>
                </div>
                <div className="flex items-center gap-2">
                    <Monitor className="h-3.5 w-3.5" />
                    <span>{device.counter ? `${device.counter.name} (${device.counter.code})` : 'No counter assigned'}</span>
                </div>
                <div className="flex items-center gap-2">
                    <ShieldAlert className="h-3.5 w-3.5" />
                    <span>{device.last_seen_at ? `Last seen ${device.last_seen_at}` : 'Connectivity Not Measured'}</span>
                </div>
            </div>

            <EntityCardActions
                left={
                    isPendingApproval ? (
                        <div className="flex items-center gap-1.5">
                            <button
                                type="button"
                                onClick={() => onApprove(device)}
                                className="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-3 py-1 text-xs font-medium text-white hover:bg-emerald-700"
                            >
                                <Check className="h-3 w-3" />
                                Approve
                            </button>
                            <button
                                type="button"
                                onClick={() => onReject(device)}
                                className="inline-flex items-center gap-1 rounded-full border border-destructive/40 px-3 py-1 text-xs font-medium text-destructive hover:bg-destructive/10"
                            >
                                <X className="h-3 w-3" />
                                Reject
                            </button>
                        </div>
                    ) : (
                        <span className="text-xs text-muted-foreground capitalize">{device.platform || 'Client'}</span>
                    )
                }
                right={
                    <button
                        type="button"
                        onClick={() => onView(device)}
                        className="inline-flex items-center rounded-full bg-[#1C452C] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#14301E] dark:bg-[#2E5A3E]"
                    >
                        View
                    </button>
                }
            />
        </AnimatedEntityCard>
    );
}
