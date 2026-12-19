import { Head, router } from '@inertiajs/react';
import { Activity, AlertTriangle, CheckCircle2, Database, RefreshCw, ShieldAlert } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';

interface ConflictRow {
    id: number;
    incoming_event_id: string;
    conflict_type: string;
    aggregate_type: string;
    aggregate_id: string;
    status: string;
    detected_at: string | null;
}

interface SyncCenterProps {
    connectivityState: 'healthy' | 'wan_down' | 'edge_down' | 'degraded';
    nodeMode: string;
    metrics: {
        pending_outbox: number;
        open_conflicts: number;
        applied_inbox: number;
        active_cursors: number;
        active_snapshots: number;
        quarantined_outbox: number;
    };
    conflicts: ConflictRow[];
}

const STATE_LABELS: Record<SyncCenterProps['connectivityState'], { title: string; desc: string; tone: string }> = {
    healthy: {
        title: 'Healthy — All Systems Operational',
        desc: 'Local server, database, and synchronisation queues are operating normally.',
        tone: 'bg-emerald-50 border-emerald-200 text-emerald-900 dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-200',
    },
    wan_down: {
        title: 'WAN Down — Branch-Local Mode Active',
        desc: 'Cloud connectivity is interrupted. Local operations continue and outbox events are queued safely.',
        tone: 'bg-amber-50 border-amber-200 text-amber-900 dark:bg-amber-950/40 dark:border-amber-800 dark:text-amber-200',
    },
    edge_down: {
        title: 'Edge Server Unreachable',
        desc: 'The branch-local server is unreachable. Terminal emergency fallback applies.',
        tone: 'bg-rose-50 border-rose-200 text-rose-900 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-200',
    },
    degraded: {
        title: 'Degraded — Conflicts or Quarantined Events Detected',
        desc: 'Operator review is required for open synchronisation conflicts or quarantined outbox events.',
        tone: 'bg-orange-50 border-orange-200 text-orange-900 dark:bg-orange-950/40 dark:border-orange-800 dark:text-orange-200',
    },
};

export default function SyncCenter({ connectivityState, nodeMode, metrics, conflicts }: SyncCenterProps) {
    const stateInfo = STATE_LABELS[connectivityState] ?? STATE_LABELS.healthy;

    return (
        <>
            <Head title="Sync & Conflicts - Laravel" />

            <div className="space-y-6 p-6">
                <PageHeader
                    title="Synchronisation & Conflict Centre"
                    description={`Monitor ${nodeMode} connectivity state, pending outbox events, and unresolved conflicts.`}
                    actions={
                        <Button
                            onClick={() => router.post('/restaurant/infrastructure/sync-center/recover-outbox')}
                            className="rounded-full"
                        >
                            <RefreshCw className="mr-2 h-4 w-4" />
                            Recover Expired Claims
                        </Button>
                    }
                />

                <div className={`flex items-start gap-3 rounded-2xl border p-4 ${stateInfo.tone}`}>
                    {connectivityState === 'healthy' ? (
                        <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0" />
                    ) : (
                        <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0" />
                    )}
                    <div>
                        <div className="font-semibold">{stateInfo.title}</div>
                        <div className="text-sm opacity-90">{stateInfo.desc}</div>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <ColorfulMetricCard
                        title="Pending Outbox"
                        value={metrics.pending_outbox}
                        icon={RefreshCw}
                        variant="amber"
                    />
                    <ColorfulMetricCard
                        title="Open Conflicts"
                        value={metrics.open_conflicts}
                        icon={ShieldAlert}
                        variant="coral"
                    />
                    <ColorfulMetricCard
                        title="Applied Inbox"
                        value={metrics.applied_inbox}
                        icon={Database}
                        variant="sage"
                    />
                    <ColorfulMetricCard
                        title="Transport Cursors"
                        value={metrics.active_cursors}
                        icon={Activity}
                        variant="blue"
                    />
                </div>

                <div className="rounded-2xl border bg-card p-6 shadow-sm">
                    <h2 className="mb-4 text-lg font-semibold">Conflict Queue</h2>
                    {conflicts.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No synchronisation conflicts recorded.</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-b text-muted-foreground">
                                        <th className="py-2 pr-4">Event ID</th>
                                        <th className="py-2 pr-4">Type</th>
                                        <th className="py-2 pr-4">Aggregate</th>
                                        <th className="py-2 pr-4">Status</th>
                                        <th className="py-2 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {conflicts.map((conflict) => (
                                        <tr key={conflict.id} className="border-b last:border-0">
                                            <td className="py-3 pr-4 font-mono text-xs">{conflict.incoming_event_id}</td>
                                            <td className="py-3 pr-4">{conflict.conflict_type}</td>
                                            <td className="py-3 pr-4">{conflict.aggregate_type} ({conflict.aggregate_id})</td>
                                            <td className="py-3 pr-4">{conflict.status}</td>
                                            <td className="py-3 text-right">
                                                {conflict.status === 'OPEN' && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        className="rounded-full"
                                                        onClick={() =>
                                                            router.post(`/restaurant/infrastructure/sync-center/conflicts/${conflict.id}/resolve`)
                                                        }
                                                    >
                                                        Resolve
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}
