import React, { useMemo, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import {
  ArrowLeft,
  AlertTriangle,
  Users,
  RefreshCw,
  ArrowRightLeft,
  Merge,
  UserCheck,
  Sparkles,
  LayoutGrid,
  List,
  History,
  X,
  Monitor,
} from 'lucide-react';

interface FloorZone {
  id: number;
  zone_code: string;
  name: string;
}

interface DiningTable {
  id: number;
  ulid: string;
  floor_zone_id: number;
  table_code: string;
  label: string | null;
  capacity: number;
  status: 'AVAILABLE' | 'OCCUPIED' | 'RESERVED_DEV' | 'DIRTY' | 'OUT_OF_SERVICE';
  active_order_id: number | null;
  active_order_number?: string | null;
  active_order_ulid?: string | null;
  active_order_total_pence?: number | null;
  assigned_server_id: number | null;
  assigned_server_name?: string | null;
  merged_into_table_id: number | null;
  table_version: number;
}

interface FloorAudit {
  id: number;
  ulid: string;
  dining_table_id: number;
  operation_ulid: string;
  event_type: string;
  from_status: string | null;
  to_status: string | null;
  from_version: number | null;
  to_version: number | null;
  created_at: string;
}

interface FloorState {
  zones: FloorZone[];
  tables: DiningTable[];
  audits: FloorAudit[];
  isolated_dev_only: boolean;
}

const STATUS_STYLE: Record<DiningTable['status'], { label: string; badge: string; ring: string; chair: string }> = {
  AVAILABLE: {
    label: 'Available',
    badge: 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
    ring: 'border-emerald-300 hover:border-emerald-500 dark:border-emerald-800',
    chair: 'bg-emerald-500/70',
  },
  OCCUPIED: {
    label: 'Occupied',
    badge: 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800',
    ring: 'border-amber-400 hover:border-amber-500 dark:border-amber-700',
    chair: 'bg-amber-500/80',
  },
  RESERVED_DEV: {
    label: 'Reserved',
    badge: 'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800',
    ring: 'border-sky-300 dark:border-sky-800',
    chair: 'bg-sky-500/70',
  },
  DIRTY: {
    label: 'Dirty',
    badge: 'bg-rose-100 text-rose-900 border-rose-300 dark:bg-rose-950/60 dark:text-rose-200 dark:border-rose-800',
    ring: 'border-rose-300 hover:border-rose-500 dark:border-rose-800',
    chair: 'bg-rose-500/70',
  },
  OUT_OF_SERVICE: {
    label: 'Out of Service',
    badge: 'bg-stone-200 text-stone-800 border-stone-400 dark:bg-stone-800 dark:text-stone-300 dark:border-stone-700',
    ring: 'border-stone-300 dark:border-stone-700',
    chair: 'bg-stone-400',
  },
};

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

function makeOpUlid(): string {
  return `op_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
}

export default function FloorManagement({ initialFloor }: { initialFloor: FloorState }) {
  const [floor, setFloor] = useState<FloorState>(initialFloor);
  const [selectedZoneId, setSelectedZoneId] = useState<number | 'ALL'>('ALL');
  const [statusFilter, setStatusFilter] = useState<DiningTable['status'] | 'ALL'>('ALL');
  const [viewMode, setViewMode] = useState<'VISUAL' | 'LIST'>('VISUAL');
  const [selectedTableId, setSelectedTableId] = useState<number | null>(initialFloor.tables[0]?.id ?? null);
  const [guestCount, setGuestCount] = useState<number>(2);
  const [showHistory, setShowHistory] = useState(false);
  const [busy, setBusy] = useState(false);
  const [conflictBanner, setConflictBanner] = useState<string | null>(null);
  const [transferTargetId, setTransferTargetId] = useState<string>('');
  const [mergeTargetId, setMergeTargetId] = useState<string>('');

  const filteredTables = useMemo(() => {
    return floor.tables.filter((t) => {
      if (selectedZoneId !== 'ALL' && t.floor_zone_id !== selectedZoneId) return false;
      if (statusFilter !== 'ALL' && t.status !== statusFilter) return false;
      return true;
    });
  }, [floor.tables, selectedZoneId, statusFilter]);

  const selectedTable = useMemo(
    () => floor.tables.find((t) => t.id === selectedTableId) ?? null,
    [floor.tables, selectedTableId]
  );

  const availableTargets = useMemo(
    () => floor.tables.filter((t) => t.status === 'AVAILABLE' && t.id !== selectedTable?.id),
    [floor.tables, selectedTable]
  );

  const mergeTargets = useMemo(
    () => floor.tables.filter((t) => t.id !== selectedTable?.id),
    [floor.tables, selectedTable]
  );

  const counts = useMemo(() => {
    const total = floor.tables.length;
    const available = floor.tables.filter((t) => t.status === 'AVAILABLE').length;
    const occupied = floor.tables.filter((t) => t.status === 'OCCUPIED').length;
    const dirty = floor.tables.filter((t) => t.status === 'DIRTY').length;
    return { total, available, occupied, dirty };
  }, [floor.tables]);

  const reloadState = async () => {
    setBusy(true);
    try {
      const res = await fetch('/restaurant/dine-in/floor/state', {
        headers: { Accept: 'application/json' },
      });
      if (res.ok) {
        setFloor(await res.json());
      }
    } finally {
      setBusy(false);
    }
  };

  const postAction = async (url: string, body: Record<string, unknown>) => {
    setBusy(true);
    setConflictBanner(null);
    try {
      const res = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({ ...body, operation_ulid: makeOpUlid() }),
      });
      const data = await res.json().catch(() => ({}));
      if (res.status === 409) {
        setConflictBanner(data.message || 'Table state changed on another terminal. Reloaded latest floor state.');
        await reloadState();
        return;
      }
      if (!res.ok) {
        setConflictBanner(data.message || data.error || `Request failed (${res.status})`);
      }
      await reloadState();
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3] flex flex-col">
      <Head title="Floor Plan — Spice N Grill" />

      {/* Top Toolbar */}
      <header className="sticky top-0 z-20 bg-[#1E3823] text-[#FAF8F3] px-4 py-3 shadow-md">
        <div className="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <Link
              href="/restaurant/pos"
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] hover:bg-[#2d5436] text-sm font-medium"
            >
              <ArrowLeft className="w-4 h-4" />
              Back to POS
            </Link>
            <div>
              <div className="flex items-center gap-2">
                <h1 className="text-lg font-bold tracking-tight">Floor Plan</h1>
                <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#CADFA4] text-[#1E3823]">
                  DEV MODE
                </span>
              </div>
              <p className="text-xs text-[#CADFA4]">Restaurant / Tables &amp; Dine-in / Floor Plan</p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <div className="inline-flex rounded-lg bg-[#24432B] p-1">
              <button
                type="button"
                onClick={() => setViewMode('VISUAL')}
                className={`inline-flex items-center gap-1.5 min-h-[36px] px-3 rounded-md text-xs font-semibold ${
                  viewMode === 'VISUAL' ? 'bg-[#FAF8F3] text-[#1E3823]' : 'text-[#FAF8F3]'
                }`}
              >
                <LayoutGrid className="w-3.5 h-3.5" />
                Floor View
              </button>
              <button
                type="button"
                onClick={() => setViewMode('LIST')}
                className={`inline-flex items-center gap-1.5 min-h-[36px] px-3 rounded-md text-xs font-semibold ${
                  viewMode === 'LIST' ? 'bg-[#FAF8F3] text-[#1E3823]' : 'text-[#FAF8F3]'
                }`}
              >
                <List className="w-3.5 h-3.5" />
                List View
              </button>
            </div>

            <button
              type="button"
              onClick={() => setShowHistory(true)}
              className="inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-lg bg-[#24432B] text-xs font-semibold"
            >
              <History className="w-4 h-4" />
              History
            </button>

            <button
              type="button"
              onClick={reloadState}
              disabled={busy}
              className="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-lg bg-[#CADFA4] text-[#1E3823] font-semibold text-sm hover:opacity-90 disabled:opacity-50"
            >
              <RefreshCw className={`w-4 h-4 ${busy ? 'animate-spin' : ''}`} />
              Refresh
            </button>
          </div>
        </div>
      </header>

      <main className="flex-1 max-w-7xl w-full mx-auto px-4 py-5 space-y-5">
        {conflictBanner && (
          <div
            role="alert"
            className="flex items-center justify-between gap-3 p-4 rounded-xl border border-amber-400 bg-amber-50 text-amber-950 dark:bg-amber-950/40 dark:text-amber-100"
          >
            <div className="flex items-center gap-2 text-sm font-medium">
              <AlertTriangle className="w-5 h-5 shrink-0" />
              <span>{conflictBanner}</span>
            </div>
            <button
              type="button"
              onClick={() => setConflictBanner(null)}
              className="min-h-[44px] px-3 text-xs font-semibold underline"
            >
              Dismiss
            </button>
          </div>
        )}

        {/* Interactive Summary Cards */}
        <section className="grid grid-cols-2 md:grid-cols-4 gap-3">
          <button
            type="button"
            onClick={() => setStatusFilter('ALL')}
            className={`text-left p-4 rounded-2xl transition border ${
              statusFilter === 'ALL'
                ? 'bg-gradient-to-br from-[#1E3823] to-[#24432B] text-[#FAF8F3] border-[#1E3823]'
                : 'bg-[#F9F6F1] dark:bg-[#171F16] border-stone-200 dark:border-stone-800'
            }`}
          >
            <div className="text-xs uppercase tracking-wider opacity-80">Total Tables</div>
            <div className="text-2xl font-bold mt-1">{counts.total}</div>
          </button>
          <button
            type="button"
            onClick={() => setStatusFilter('AVAILABLE')}
            className={`text-left p-4 rounded-2xl transition border ${
              statusFilter === 'AVAILABLE'
                ? 'bg-emerald-700 text-white border-emerald-700'
                : 'bg-[#F9F6F1] dark:bg-[#171F16] border-emerald-200 dark:border-emerald-900'
            }`}
          >
            <div className="text-xs uppercase tracking-wider opacity-80">Available</div>
            <div className="text-2xl font-bold mt-1">{counts.available}</div>
          </button>
          <button
            type="button"
            onClick={() => setStatusFilter('OCCUPIED')}
            className={`text-left p-4 rounded-2xl transition border ${
              statusFilter === 'OCCUPIED'
                ? 'bg-amber-600 text-white border-amber-600'
                : 'bg-[#F9F6F1] dark:bg-[#171F16] border-amber-200 dark:border-amber-900'
            }`}
          >
            <div className="text-xs uppercase tracking-wider opacity-80">Occupied</div>
            <div className="text-2xl font-bold mt-1">{counts.occupied}</div>
          </button>
          <button
            type="button"
            onClick={() => setStatusFilter('DIRTY')}
            className={`text-left p-4 rounded-2xl transition border ${
              statusFilter === 'DIRTY'
                ? 'bg-rose-700 text-white border-rose-700'
                : 'bg-[#F9F6F1] dark:bg-[#171F16] border-rose-200 dark:border-rose-900'
            }`}
          >
            <div className="text-xs uppercase tracking-wider opacity-80">Dirty / Cleaning</div>
            <div className="text-2xl font-bold mt-1">{counts.dirty}</div>
          </button>
        </section>

        {/* Zone Filter */}
        <section className="flex flex-wrap items-center gap-2">
          <button
            type="button"
            onClick={() => setSelectedZoneId('ALL')}
            className={`min-h-[44px] px-4 rounded-full text-sm font-semibold border transition ${
              selectedZoneId === 'ALL'
                ? 'bg-[#1E3823] text-[#FAF8F3] border-[#1E3823]'
                : 'bg-[#F9F6F1] dark:bg-[#171F16] border-stone-300 dark:border-stone-700'
            }`}
          >
            All Zones
          </button>
          {floor.zones.map((z) => (
            <button
              key={z.id}
              type="button"
              onClick={() => setSelectedZoneId(z.id)}
              className={`min-h-[44px] px-4 rounded-full text-sm font-semibold border transition ${
                selectedZoneId === z.id
                  ? 'bg-[#1E3823] text-[#FAF8F3] border-[#1E3823]'
                  : 'bg-[#F9F6F1] dark:bg-[#171F16] border-stone-300 dark:border-stone-700'
              }`}
            >
              {z.name}
            </button>
          ))}
        </section>

        {/* Main Split Workspace: Floor Grid + Contextual Details Panel */}
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
          <div className="lg:col-span-2">
            {viewMode === 'VISUAL' ? (
              <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                {filteredTables.map((table) => {
                  const st = STATUS_STYLE[table.status];
                  const isSelected = selectedTable?.id === table.id;
                  const chairs = Array.from({ length: Math.min(8, Math.max(2, table.capacity)) });

                  return (
                    <button
                      key={table.id}
                      type="button"
                      onClick={() => {
                        setSelectedTableId(table.id);
                        setGuestCount(table.capacity);
                      }}
                      data-testid={`table-card-${table.table_code}`}
                      className={`text-left p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border-2 transition flex flex-col justify-between gap-3 ${
                        st.ring
                      } ${isSelected ? 'ring-2 ring-[#1E3823] dark:ring-[#CADFA4] shadow-md' : 'shadow-sm'}`}
                    >
                      <div className="flex items-start justify-between gap-2 w-full">
                        <div>
                          <div className="text-lg font-bold">{table.table_code}</div>
                          <div className="text-xs text-stone-600 dark:text-stone-400">
                            {table.label || 'Dining Table'} · {table.capacity} seats
                          </div>
                        </div>
                        <span className={`px-2.5 py-1 rounded-full text-xs font-bold border ${st.badge}`}>
                          {st.label}
                        </span>
                      </div>

                      {/* Graphical Chair Indicators */}
                      <div className="flex items-center justify-center py-2">
                        <div className="flex flex-wrap items-center justify-center gap-1.5 max-w-[140px]">
                          {chairs.map((_, idx) => (
                            <span
                              key={idx}
                              className={`w-3.5 h-3.5 rounded-full ${st.chair}`}
                              aria-hidden="true"
                            />
                          ))}
                        </div>
                      </div>

                      <div className="text-xs text-stone-600 dark:text-stone-400 space-y-0.5 w-full">
                        {table.assigned_server_name && <div>Server: {table.assigned_server_name}</div>}
                        {table.active_order_number && (
                          <div className="font-semibold text-[#1E3823] dark:text-[#CADFA4]">
                            {table.active_order_number}
                            {typeof table.active_order_total_pence === 'number' &&
                              ` · £${(table.active_order_total_pence / 100).toFixed(2)}`}
                          </div>
                        )}
                      </div>
                    </button>
                  );
                })}
              </div>
            ) : (
              <div className="rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 overflow-hidden">
                <table className="w-full text-sm text-left">
                  <thead className="bg-stone-100 dark:bg-stone-900 text-xs uppercase text-stone-500">
                    <tr>
                      <th className="py-3 px-4">Table</th>
                      <th className="py-3 px-4">Seats</th>
                      <th className="py-3 px-4">Status</th>
                      <th className="py-3 px-4">Server</th>
                    </tr>
                  </thead>
                  <tbody>
                    {filteredTables.map((t) => {
                      const st = STATUS_STYLE[t.status];
                      return (
                        <tr
                          key={t.id}
                          onClick={() => setSelectedTableId(t.id)}
                          className="border-t border-stone-200 dark:border-stone-800 cursor-pointer hover:bg-stone-100/60 dark:hover:bg-stone-800/40"
                        >
                          <td className="py-3 px-4 font-bold">{t.table_code}</td>
                          <td className="py-3 px-4">{t.capacity}</td>
                          <td className="py-3 px-4">
                            <span className={`px-2 py-0.5 rounded-full text-xs font-bold border ${st.badge}`}>
                              {st.label}
                            </span>
                          </td>
                          <td className="py-3 px-4 text-xs">{t.assigned_server_name || '—'}</td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            )}
          </div>

          {/* Contextual Right-Side Details Panel */}
          <aside className="p-5 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 shadow-sm space-y-4 sticky top-20">
            {!selectedTable ? (
              <p className="text-sm text-stone-500">Select a table on the floor plan to manage guests and bills.</p>
            ) : (
              <>
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <h2 className="text-xl font-bold">{selectedTable.table_code}</h2>
                    <p className="text-xs text-stone-500">
                      {selectedTable.label || 'Dining Table'} · Capacity {selectedTable.capacity}
                    </p>
                  </div>
                  <span className={`px-2.5 py-1 rounded-full text-xs font-bold border ${STATUS_STYLE[selectedTable.status].badge}`}>
                    {STATUS_STYLE[selectedTable.status].label}
                  </span>
                </div>

                {selectedTable.status === 'AVAILABLE' && (
                  <div className="space-y-3 pt-2 border-t border-stone-200 dark:border-stone-800">
                    <div>
                      <label className="block text-xs font-semibold mb-1">Guest Count</label>
                      <input
                        type="number"
                        min={1}
                        max={selectedTable.capacity}
                        value={guestCount}
                        onChange={(e) => setGuestCount(Number(e.target.value))}
                        className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
                      />
                    </div>
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        postAction(`/restaurant/dine-in/tables/${selectedTable.id}/seat`, {
                          guest_count: guestCount,
                        })
                      }
                      className="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-[#24432B] text-[#FAF8F3] text-sm font-semibold"
                    >
                      <Users className="w-4 h-4" />
                      Seat Guests
                    </button>
                  </div>
                )}

                {selectedTable.status === 'OCCUPIED' && (
                  <div className="space-y-3 pt-2 border-t border-stone-200 dark:border-stone-800">
                    <Link
                      href={`/restaurant/pos?table=${encodeURIComponent(selectedTable.table_code)}`}
                      className="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-[#24432B] text-[#FAF8F3] text-sm font-semibold"
                    >
                      <Monitor className="w-4 h-4" />
                      Open Table in POS
                    </Link>

                    <div className="flex gap-2">
                      <select
                        value={transferTargetId}
                        onChange={(e) => setTransferTargetId(e.target.value)}
                        className="flex-1 min-h-[44px] px-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-xs"
                      >
                        <option value="">Transfer to...</option>
                        {availableTargets.map((t) => (
                          <option key={t.id} value={t.id}>
                            {t.table_code} ({t.capacity} seats)
                          </option>
                        ))}
                      </select>
                      <button
                        type="button"
                        disabled={busy || !transferTargetId}
                        onClick={() =>
                          postAction(`/restaurant/dine-in/tables/${selectedTable.id}/transfer`, {
                            to_table_id: Number(transferTargetId),
                          })
                        }
                        className="inline-flex items-center gap-1 min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 text-xs font-semibold disabled:opacity-50"
                      >
                        <ArrowRightLeft className="w-4 h-4" />
                        Transfer
                      </button>
                    </div>

                    <div className="flex gap-2">
                      <select
                        value={mergeTargetId}
                        onChange={(e) => setMergeTargetId(e.target.value)}
                        className="flex-1 min-h-[44px] px-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-xs"
                      >
                        <option value="">Merge with...</option>
                        {mergeTargets.map((t) => (
                          <option key={t.id} value={t.id}>
                            {t.table_code}
                          </option>
                        ))}
                      </select>
                      <button
                        type="button"
                        disabled={busy || !mergeTargetId}
                        onClick={() =>
                          postAction('/restaurant/dine-in/tables/merge', {
                            primary_table_id: selectedTable.id,
                            secondary_table_id: Number(mergeTargetId),
                          })
                        }
                        className="inline-flex items-center gap-1 min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 text-xs font-semibold disabled:opacity-50"
                      >
                        <Merge className="w-4 h-4" />
                        Merge
                      </button>
                    </div>

                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        postAction(`/restaurant/dine-in/tables/${selectedTable.id}/status`, { status: 'DIRTY' })
                      }
                      className="w-full min-h-[44px] px-4 rounded-xl bg-rose-700 text-white text-xs font-semibold"
                    >
                      Mark Dirty / Clear Table
                    </button>
                  </div>
                )}

                {selectedTable.status === 'DIRTY' && (
                  <div className="pt-2 border-t border-stone-200 dark:border-stone-800">
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        postAction(`/restaurant/dine-in/tables/${selectedTable.id}/status`, { status: 'AVAILABLE' })
                      }
                      className="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-emerald-700 text-white text-sm font-semibold"
                    >
                      <Sparkles className="w-4 h-4" />
                      Mark Clean / Make Available
                    </button>
                  </div>
                )}

                <button
                  type="button"
                  disabled={busy}
                  onClick={() => postAction(`/restaurant/dine-in/tables/${selectedTable.id}/assign-server`, {})}
                  className="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 text-xs font-semibold"
                >
                  <UserCheck className="w-4 h-4" />
                  Assign Me as Server
                </button>
              </>
            )}
          </aside>
        </div>
      </main>

      {/* On-Demand Audit History Drawer */}
      {showHistory && (
        <div
          role="dialog"
          aria-modal="true"
          className="fixed inset-0 z-50 bg-black/50 flex justify-end"
        >
          <div className="w-full max-w-lg bg-[#FAF8F3] dark:bg-[#171F16] h-full p-5 overflow-y-auto shadow-xl space-y-4">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-bold">Floor Audit History (Append-Only)</h2>
              <button
                type="button"
                onClick={() => setShowHistory(false)}
                className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-stone-300 dark:border-stone-700"
              >
                <X className="w-5 h-5" />
              </button>
            </div>
            <div className="space-y-2 text-xs">
              {floor.audits.map((a) => (
                <div key={a.id} className="p-3 rounded-xl bg-[#F9F6F1] dark:bg-[#0D120E] border border-stone-200 dark:border-stone-800">
                  <div className="font-bold">{a.event_type}</div>
                  <div className="text-stone-500">
                    Table #{a.dining_table_id} · {a.from_status || '-'} → {a.to_status || '-'}
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
