import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, MonitorSmartphone, RotateCcw, ShieldAlert, ShieldOff, Trash2 } from 'lucide-react';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';
import type { DeviceRecord } from '../../components/DeviceCard';

interface DeviceShowProps {
    device: DeviceRecord;
}

export default function DeviceShow({ device }: DeviceShowProps) {
    return (
        <RestaurantLayout
            breadcrumbs={[
                { title: 'Devices', href: '/restaurant/devices' },
                { title: device.name, href: `/restaurant/devices/${device.id}` },
            ]}
        >
            <Head title={device.name} />

            <div className="space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        href="/restaurant/devices"
                        className="inline-flex items-center gap-2 rounded-full border border-border bg-background px-4 py-2 text-xs font-medium hover:bg-muted"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        Back to Devices
                    </Link>

                    <div className="flex flex-wrap items-center gap-2">
                        {device.status === 'registered' && (
                            <button
                                type="button"
                                onClick={() => router.post(`/restaurant/devices/${device.id}/suspend`)}
                                className="inline-flex items-center gap-1.5 rounded-full border border-amber-500/40 px-4 py-2 text-xs font-medium text-amber-700 hover:bg-amber-500/10"
                            >
                                <ShieldAlert className="h-3.5 w-3.5" />
                                Suspend
                            </button>
                        )}
                        {device.status === 'suspended' && (
                            <button
                                type="button"
                                onClick={() => router.post(`/restaurant/devices/${device.id}/restore-access`)}
                                className="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/40 px-4 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-500/10"
                            >
                                <RotateCcw className="h-3.5 w-3.5" />
                                Restore Access
                            </button>
                        )}
                        {device.status !== 'revoked' && device.status !== 'archived' && (
                            <button
                                type="button"
                                onClick={() => router.post(`/restaurant/devices/${device.id}/revoke`)}
                                className="inline-flex items-center gap-1.5 rounded-full border border-destructive/40 px-4 py-2 text-xs font-medium text-destructive hover:bg-destructive/10"
                            >
                                <ShieldOff className="h-3.5 w-3.5" />
                                Revoke Credential
                            </button>
                        )}
                        {device.status !== 'archived' && (
                            <button
                                type="button"
                                onClick={() => router.post(`/restaurant/devices/${device.id}/archive`)}
                                className="inline-flex items-center gap-1.5 rounded-full border border-border px-4 py-2 text-xs font-medium hover:bg-muted"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Archive
                            </button>
                        )}
                    </div>
                </div>

                <div className="rounded-3xl border border-border bg-gradient-to-br from-[#DCECC1]/70 to-[#B8D68D]/40 p-6 dark:from-[#263D24] dark:to-[#405C32]">
                    <div className="flex flex-wrap items-center gap-4">
                        <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/80 text-[#1C452C] dark:bg-white/15 dark:text-white">
                            <MonitorSmartphone className="h-7 w-7" />
                        </div>
                        <div>
                            <div className="flex items-center gap-2.5">
                                <h1 className="text-2xl font-bold">{device.name}</h1>
                                <StatusBadge label={device.status.replace('_', ' ')} variant={device.status === 'registered' ? 'success' : 'warning'} />
                            </div>
                            <p className="text-sm text-muted-foreground">
                                {device.code} · {device.device_type.replace('_', ' ')}
                            </p>
                        </div>
                    </div>
                </div>

                <div className="rounded-2xl border border-border bg-card p-5 text-sm">
                    <p className="text-muted-foreground">
                        Branch: <strong className="text-foreground">{device.branch?.name ?? '—'}</strong>
                    </p>
                    <p className="text-muted-foreground">
                        Counter: <strong className="text-foreground">{device.counter?.name ?? 'None'}</strong>
                    </p>
                    <p className="text-muted-foreground">
                        Platform: <strong className="text-foreground">{device.platform || 'Not reported'}</strong>
                    </p>
                </div>
            </div>
        </RestaurantLayout>
    );
}
