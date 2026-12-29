import { Head, Link } from '@inertiajs/react';
import React, { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { AlertTriangle, RefreshCw, Volume2, VolumeX, Wifi, WifiOff } from 'lucide-react';

export default function KdsDisplay() {
    const [stations, setStations] = useState<any[]>([]);
    const [tasks, setTasks] = useState<any[]>([]);
    const [selectedStation, setSelectedStation] = useState<string>('');
    const [stageFilter, setStageFilter] = useState<string>('ALL');
    const [serverNow, setServerNow] = useState<string>(new Date().toISOString());
    const [connStatus, setConnStatus] = useState<'CONNECTED' | 'STALE_SYNC' | 'DISCONNECTED_RETRYING'>('CONNECTED');
    const [muted, setMuted] = useState<boolean>(true);
    const [syncing, setSyncing] = useState<boolean>(false);
    const [actionError, setActionError] = useState<string | null>(null);

    const fetchKds = async () => {
        setSyncing(true);
        try {
            const url = selectedStation
                ? `/restaurant/kitchen/kds/data?station_id=${encodeURIComponent(selectedStation)}`
                : '/restaurant/kitchen/kds/data';
            const res = await fetch(url);
            if (!res.ok) {
                setConnStatus('STALE_SYNC');
                return;
            }
            const data = await res.json();
            setStations(data.stations ?? []);
            setTasks(data.tasks ?? []);
            setServerNow(data.server_now ?? new Date().toISOString());
            setConnStatus('CONNECTED');
        } catch {
            setConnStatus('DISCONNECTED_RETRYING');
        } finally {
            setSyncing(false);
        }
    };

    useEffect(() => {
        void fetchKds();
        const timer = setInterval(() => void fetchKds(), 5000);
        return () => clearInterval(timer);
    }, [selectedStation]);

    const transitionTask = async (taskUlid: string, toStatus: string, expectedVersion: number) => {
        setActionError(null);
        const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
        const res = await fetch(`/restaurant/kitchen/tasks/${taskUlid}/transition`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({
                to_status: toStatus,
                expected_version: expectedVersion,
                operation_ulid: `kds_${Date.now()}`,
            }),
        });
        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            setActionError(err.message || 'Transition failed.');
        } else {
            await fetchKds();
        }
    };

    const filteredTasks = tasks.filter((t) => stageFilter === 'ALL' || t.workflow_status === stageFilter);

    return (
        <div className="min-h-screen bg-[#FAF8F3] text-neutral-900 dark:bg-[#0D120E] dark:text-neutral-100">
            <Head title="Kitchen Display System (KDS)" />
            <header className="bg-[#1E3823] text-white px-5 py-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-lg font-bold">Spice N Grill · Kitchen Display (KDS)</h1>
                    <p className="text-[11px] text-[#CADFA4]">
                        Isolated Dev Mode · ILLUSTRATIVE_UNVERIFIED Timings · Skew-safe Server Clock
                    </p>
                </div>
                <div className="flex items-center gap-2">
                    <span
                        className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ${
                            connStatus === 'CONNECTED'
                                ? 'bg-emerald-500/20 text-emerald-200'
                                : 'bg-red-500/20 text-red-200'
                        }`}
                    >
                        {connStatus === 'CONNECTED' ? <Wifi className="h-3.5 w-3.5" /> : <WifiOff className="h-3.5 w-3.5" />}
                        {connStatus}
                    </span>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        className="text-white hover:text-white hover:bg-white/15 active:scale-95 transition-all"
                        onClick={() => void fetchKds()}
                    >
                        <RefreshCw className={`h-3.5 w-3.5 mr-1 ${syncing ? 'animate-spin' : ''}`} />
                        {syncing ? 'Syncing...' : 'Sync Now'}
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        className="text-white hover:text-white hover:bg-white/15 active:scale-95 transition-all"
                        onClick={() => setMuted((m) => !m)}
                    >
                        {muted ? <VolumeX className="h-4 w-4" /> : <Volume2 className="h-4 w-4" />}
                    </Button>
                    <Link href="/restaurant/pos" className="rounded-lg bg-white/10 px-3 py-1.5 text-xs font-medium hover:bg-white/20">
                        ← POS
                    </Link>
                </div>
            </header>

            <main className="p-5 space-y-4 max-w-7xl mx-auto">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap gap-1.5">
                        {['ALL', 'NEW', 'ACCEPTED', 'PREPARING', 'DONE', 'RECALLED'].map((st) => (
                            <Button
                                key={st}
                                type="button"
                                size="sm"
                                variant={stageFilter === st ? 'default' : 'outline'}
                                className={stageFilter === st ? 'bg-[#1E3823] text-white' : ''}
                                onClick={() => setStageFilter(st)}
                            >
                                {st}
                            </Button>
                        ))}
                    </div>
                    <select
                        value={selectedStation}
                        onChange={(e) => setSelectedStation(e.target.value)}
                        className="rounded-lg border bg-white dark:bg-[#171F16] px-3 py-1.5 text-xs"
                    >
                        <option value="">All Stations</option>
                        {stations.map((s) => (
                            <option key={s.id} value={String(s.id)}>
                                {s.station_code} · {s.name}
                            </option>
                        ))}
                    </select>
                </div>

                {actionError && (
                    <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                        {actionError}
                    </div>
                )}

                {filteredTasks.length === 0 ? (
                    <div className="rounded-2xl border bg-[#F9F6F1] dark:bg-[#171F16] p-10 text-center text-sm text-muted-foreground">
                        No active kitchen tasks for the selected filter.
                    </div>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        {filteredTasks.map((t) => {
                            const elapsedSec = Math.max(0, Math.floor((new Date(serverNow).getTime() - new Date(t.created_at).getTime()) / 1000));
                            const mins = String(Math.floor(elapsedSec / 60)).padStart(2, '0');
                            const secs = String(elapsedSec % 60).padStart(2, '0');

                            return (
                                <div key={t.task_ulid} className="rounded-2xl border bg-white dark:bg-[#171F16] p-4 space-y-3 shadow-sm">
                                    <div className="flex items-center justify-between">
                                        <span className="text-xs font-bold">Order #{t.order_id}</span>
                                        <span className="rounded-full bg-neutral-100 dark:bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold">
                                            {t.workflow_status} · {mins}:{secs}
                                        </span>
                                    </div>
                                    <div>
                                        <div className="font-bold text-sm">{t.product_name} × {t.quantity}</div>
                                        <div className="text-xs text-muted-foreground">Completed: {t.completed_quantity}/{t.quantity}</div>
                                    </div>
                                    <div className="inline-flex items-center gap-1 rounded-md bg-amber-100 text-amber-900 px-2 py-0.5 text-[11px] font-semibold">
                                        <AlertTriangle className="h-3 w-3" /> {t.allergen_summary}
                                    </div>
                                    <div className="flex flex-wrap gap-2 pt-2 border-t">
                                        {t.workflow_status === 'NEW' && (
                                            <Button type="button" size="sm" onClick={() => void transitionTask(t.task_ulid, 'ACCEPTED', t.task_version)}>
                                                Accept
                                            </Button>
                                        )}
                                        {t.workflow_status === 'ACCEPTED' && (
                                            <Button type="button" size="sm" onClick={() => void transitionTask(t.task_ulid, 'PREPARING', t.task_version)}>
                                                Start Prep
                                            </Button>
                                        )}
                                        {t.workflow_status === 'PREPARING' && (
                                            <Button type="button" size="sm" className="bg-[#1E3823] text-white" onClick={() => void transitionTask(t.task_ulid, 'DONE', t.task_version)}>
                                                Mark Done
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
            </main>
        </div>
    );
}
