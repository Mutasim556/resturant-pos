import React, { useMemo, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import {
  ArrowLeft,
  CalendarClock,
  AlertTriangle,
  Plus,
  RefreshCw,
  ShieldCheck,
  Users,
  XCircle,
  History,
  X,
  ChevronLeft,
  ChevronRight,
  Search,
  List,
  Clock,
} from 'lucide-react';

interface DiningTable {
  id: number;
  table_code: string;
  capacity: number;
  status: string;
}

interface Reservation {
  id: number;
  ulid: string;
  reservation_code: string;
  dining_table_id: number | null;
  table_code?: string | null;
  party_size: number;
  slot_start_at: string;
  slot_end_at: string;
  guest_display_name: string;
  contact_masked: string | null;
  deposit_status: string;
  status: 'CONFIRMED' | 'SEATED' | 'NO_SHOW' | 'CANCELLED';
  reason_code: string | null;
  reservation_version: number;
}

interface ReservationAudit {
  id: number;
  event_type: string;
  reservation_id: number;
  from_status: string | null;
  to_status: string | null;
  from_version: number | null;
  to_version: number | null;
  operation_ulid: string;
}

interface ReservationsData {
  date: string;
  reservations: Reservation[];
  tables: DiningTable[];
  audits: ReservationAudit[];
  total_capacity: number;
  booked_covers: number;
  deposit_gate: string;
  isolated_dev_only: boolean;
}

const STATUS_BADGE: Record<Reservation['status'], { label: string; cls: string }> = {
  CONFIRMED: {
    label: 'Confirmed',
    cls: 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
  },
  SEATED: {
    label: 'Seated',
    cls: 'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800',
  },
  NO_SHOW: {
    label: 'No-Show',
    cls: 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800',
  },
  CANCELLED: {
    label: 'Cancelled',
    cls: 'bg-rose-100 text-rose-900 border-rose-300 dark:bg-rose-950/60 dark:text-rose-200 dark:border-rose-800',
  },
};

const TIME_SLOTS = [
  { label: '12:00 – 13:30', start: '12:00:00', end: '13:30:00' },
  { label: '14:00 – 15:30', start: '14:00:00', end: '15:30:00' },
  { label: '18:00 – 19:30', start: '18:00:00', end: '19:30:00' },
  { label: '20:00 – 21:30', start: '20:00:00', end: '21:30:00' },
];

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

function makeOpUlid(): string {
  return `op_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
}

function shiftDate(dateStr: string, days: number): string {
  const d = new Date(`${dateStr}T12:00:00Z`);
  d.setUTCDate(d.getUTCDate() + days);
  return d.toISOString().slice(0, 10);
}

export default function Reservations({ initialData }: { initialData: ReservationsData }) {
  const [data, setData] = useState<ReservationsData>(initialData);
  const [selectedDate, setSelectedDate] = useState(initialData.date);
  const [viewMode, setViewMode] = useState<'LIST' | 'TIMELINE'>('LIST');
  const [searchQuery, setSearchQuery] = useState('');
  const [statusFilter, setStatusFilter] = useState<Reservation['status'] | 'ALL'>('ALL');
  const [selectedId, setSelectedId] = useState<number | null>(initialData.reservations[0]?.id ?? null);
  const [showNewModal, setShowNewModal] = useState(false);
  const [showHistory, setShowHistory] = useState(false);
  const [busy, setBusy] = useState(false);
  const [banner, setBanner] = useState<string | null>(null);

  const [guestName, setGuestName] = useState('A. Khan');
  const [contactMasked, setContactMasked] = useState('****4812');
  const [partySize, setPartySize] = useState(4);
  const [tableId, setTableId] = useState<string>(initialData.tables[0]?.id ? String(initialData.tables[0].id) : '');
  const [slotIdx, setSlotIdx] = useState(2);

  const filteredReservations = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return data.reservations.filter((r) => {
      if (statusFilter !== 'ALL' && r.status !== statusFilter) return false;
      if (q && !r.guest_display_name.toLowerCase().includes(q) && !r.reservation_code.toLowerCase().includes(q)) {
        return false;
      }
      return true;
    });
  }, [data.reservations, statusFilter, searchQuery]);

  const selectedReservation = useMemo(
    () => data.reservations.find((r) => r.id === selectedId) ?? null,
    [data.reservations, selectedId]
  );

  const counts = useMemo(() => {
    const total = data.reservations.length;
    const seated = data.reservations.filter((r) => r.status === 'SEATED').reduce((s, r) => s + r.party_size, 0);
    const cancelled = data.reservations.filter((r) => r.status === 'CANCELLED' || r.status === 'NO_SHOW').length;
    return { total, seated, cancelled };
  }, [data.reservations]);

  const loadForDate = async (dateStr: string) => {
    setBusy(true);
    setSelectedDate(dateStr);
    try {
      const res = await fetch(`/restaurant/dine-in/reservations/state?date=${encodeURIComponent(dateStr)}`, {
        headers: { Accept: 'application/json' },
      });
      if (res.ok) {
        setData(await res.json());
      }
    } finally {
      setBusy(false);
    }
  };

  const postAction = async (url: string, body: Record<string, unknown>) => {
    setBusy(true);
    setBanner(null);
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
      const json = await res.json().catch(() => ({}));
      if (!res.ok) {
        setBanner(json.message || json.error || `Request failed (${res.status})`);
        return false;
      }
      await loadForDate(selectedDate);
      return true;
    } finally {
      setBusy(false);
    }
  };

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    const slot = TIME_SLOTS[slotIdx] ?? TIME_SLOTS[2];
    const ok = await postAction('/restaurant/dine-in/reservations', {
      guest_display_name: guestName,
      contact_masked: contactMasked,
      party_size: partySize,
      dining_table_id: tableId ? Number(tableId) : null,
      slot_start_at: `${selectedDate} ${slot.start}`,
      slot_end_at: `${selectedDate} ${slot.end}`,
    });
    if (ok) {
      setShowNewModal(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3] flex flex-col">
      <Head title="Reservations — Spice N Grill" />

      {/* Top Toolbar */}
      <header className="sticky top-0 z-20 bg-[#1E3823] text-[#FAF8F3] px-4 py-3 shadow-md">
        <div className="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <Link
              href="/restaurant/pos"
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] hover:bg-[#2d5436] text-sm font-medium"
            >
              <ArrowLeft className="w-4 h-4" />
              POS
            </Link>
            <Link
              href="/restaurant/dine-in/floor"
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] hover:bg-[#2d5436] text-sm font-medium"
            >
              Floor Plan
            </Link>
            <div>
              <div className="flex items-center gap-2">
                <h1 className="text-lg font-bold tracking-tight">Reservations</h1>
                <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#CADFA4] text-[#1E3823]">
                  DEV MODE
                </span>
              </div>
              <p className="text-xs text-[#CADFA4]">Restaurant / Tables &amp; Dine-in / Reservations</p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <button
              type="button"
              onClick={() => setShowNewModal(true)}
              className="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-lg bg-[#CADFA4] text-[#1E3823] font-semibold text-sm"
            >
              <Plus className="w-4 h-4" />
              New Reservation
            </button>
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
              onClick={() => loadForDate(selectedDate)}
              disabled={busy}
              className="inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-lg bg-[#24432B] text-xs font-semibold"
            >
              <RefreshCw className={`w-4 h-4 ${busy ? 'animate-spin' : ''}`} />
              Refresh
            </button>
          </div>
        </div>
      </header>

      <main className="flex-1 max-w-7xl w-full mx-auto px-4 py-5 space-y-5">
        {banner && (
          <div
            role="alert"
            className="flex items-center justify-between gap-3 p-4 rounded-xl border border-amber-400 bg-amber-50 text-amber-950 dark:bg-amber-950/40 dark:text-amber-100"
          >
            <div className="flex items-center gap-2 text-sm font-medium">
              <AlertTriangle className="w-5 h-5 shrink-0" />
              <span>{banner}</span>
            </div>
            <button
              type="button"
              onClick={() => setBanner(null)}
              className="min-h-[44px] px-3 text-xs font-semibold underline"
            >
              Dismiss
            </button>
          </div>
        )}

        {/* Summary Cards */}
        <section className="grid grid-cols-2 md:grid-cols-4 gap-3">
          <div className="p-4 rounded-2xl bg-gradient-to-br from-[#1E3823] to-[#24432B] text-[#FAF8F3]">
            <div className="text-xs uppercase tracking-wider text-[#CADFA4]">Bookings ({selectedDate})</div>
            <div className="text-2xl font-bold mt-1">{counts.total}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
            <div className="text-xs uppercase tracking-wider text-stone-500">Reserved Covers</div>
            <div className="text-2xl font-bold mt-1">{data.booked_covers}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-sky-200 dark:border-sky-900">
            <div className="text-xs uppercase tracking-wider text-sky-700 dark:text-sky-300">Seated Guests</div>
            <div className="text-2xl font-bold mt-1">{counts.seated}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-amber-200 dark:border-amber-900">
            <div className="text-xs uppercase tracking-wider text-amber-700 dark:text-amber-300">Deposit Policy</div>
            <div className="text-xs font-semibold mt-2 flex items-center gap-1.5">
              <ShieldCheck className="w-4 h-4 shrink-0" />
              Reservation deposits are not enabled.
            </div>
          </div>
        </section>

        {/* Date Navigation & Filters */}
        <section className="p-3 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 flex flex-wrap items-center justify-between gap-3">
          <div className="flex flex-wrap items-center gap-2">
            <button
              type="button"
              onClick={() => loadForDate(shiftDate(selectedDate, -1))}
              className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-stone-300 dark:border-stone-700"
              aria-label="Previous day"
            >
              <ChevronLeft className="w-4 h-4" />
            </button>
            <input
              type="date"
              value={selectedDate}
              onChange={(e) => e.target.value && loadForDate(e.target.value)}
              className="min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
            />
            <button
              type="button"
              onClick={() => loadForDate(shiftDate(selectedDate, 1))}
              className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-stone-300 dark:border-stone-700"
              aria-label="Next day"
            >
              <ChevronRight className="w-4 h-4" />
            </button>
            <button
              type="button"
              onClick={() => loadForDate(initialData.date)}
              className="min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 text-xs font-semibold"
            >
              Today
            </button>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <div className="relative">
              <Search className="w-4 h-4 absolute left-3 top-3.5 text-stone-400" />
              <input
                type="text"
                placeholder="Search guest or ref..."
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                className="min-h-[44px] pl-9 pr-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              />
            </div>

            <select
              value={statusFilter}
              onChange={(e) => setStatusFilter(e.target.value as Reservation['status'] | 'ALL')}
              className="min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
            >
              <option value="ALL">All Statuses</option>
              <option value="CONFIRMED">Confirmed</option>
              <option value="SEATED">Seated</option>
              <option value="NO_SHOW">No-Show</option>
              <option value="CANCELLED">Cancelled</option>
            </select>

            <div className="inline-flex rounded-xl border border-stone-300 dark:border-stone-700 p-1 bg-white dark:bg-[#0D120E]">
              <button
                type="button"
                onClick={() => setViewMode('LIST')}
                className={`inline-flex items-center gap-1 min-h-[36px] px-3 rounded-lg text-xs font-semibold ${
                  viewMode === 'LIST' ? 'bg-[#1E3823] text-[#FAF8F3]' : ''
                }`}
              >
                <List className="w-3.5 h-3.5" />
                List
              </button>
              <button
                type="button"
                onClick={() => setViewMode('TIMELINE')}
                className={`inline-flex items-center gap-1 min-h-[36px] px-3 rounded-lg text-xs font-semibold ${
                  viewMode === 'TIMELINE' ? 'bg-[#1E3823] text-[#FAF8F3]' : ''
                }`}
              >
                <Clock className="w-3.5 h-3.5" />
                Timeline
              </button>
            </div>
          </div>
        </section>

        {/* Main Split Workspace: Bookings + Details Panel */}
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
          <div className="lg:col-span-2 space-y-3">
            {filteredReservations.length === 0 ? (
              <div className="p-8 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 text-center text-sm text-stone-500">
                No reservations found for {selectedDate}.
              </div>
            ) : (
              filteredReservations.map((r) => {
                const badge = STATUS_BADGE[r.status];
                const isSelected = selectedReservation?.id === r.id;
                return (
                  <button
                    key={r.id}
                    type="button"
                    onClick={() => setSelectedId(r.id)}
                    className={`w-full text-left p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border-2 transition flex items-center justify-between gap-3 ${
                      isSelected
                        ? 'border-[#1E3823] dark:border-[#CADFA4] shadow-sm'
                        : 'border-stone-200 dark:border-stone-800'
                    }`}
                  >
                    <div>
                      <div className="font-bold text-base">
                        {r.guest_display_name}{' '}
                        <span className="text-xs font-normal text-stone-500">({r.reservation_code})</span>
                      </div>
                      <div className="text-xs text-stone-600 dark:text-stone-400 mt-0.5">
                        {r.slot_start_at.slice(11, 16)} – {r.slot_end_at.slice(11, 16)} · Party {r.party_size} ·{' '}
                        {r.table_code || 'Unassigned'}
                      </div>
                    </div>
                    <span className={`px-2.5 py-1 rounded-full text-xs font-bold border ${badge.cls}`}>
                      {badge.label}
                    </span>
                  </button>
                );
              })
            )}
          </div>

          {/* Right-Side Details Panel */}
          <aside className="p-5 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 shadow-sm space-y-4 sticky top-20">
            {!selectedReservation ? (
              <p className="text-sm text-stone-500">Select a reservation to view details and actions.</p>
            ) : (
              <>
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <h2 className="text-lg font-bold">{selectedReservation.guest_display_name}</h2>
                    <p className="text-xs text-stone-500">{selectedReservation.reservation_code}</p>
                  </div>
                  <span
                    className={`px-2.5 py-1 rounded-full text-xs font-bold border ${
                      STATUS_BADGE[selectedReservation.status].cls
                    }`}
                  >
                    {STATUS_BADGE[selectedReservation.status].label}
                  </span>
                </div>

                <div className="text-xs space-y-1.5 pt-2 border-t border-stone-200 dark:border-stone-800">
                  <div>
                    <strong>Time:</strong> {selectedReservation.slot_start_at.slice(11, 16)} –{' '}
                    {selectedReservation.slot_end_at.slice(11, 16)}
                  </div>
                  <div>
                    <strong>Party Size:</strong> {selectedReservation.party_size} guests
                  </div>
                  <div>
                    <strong>Table:</strong> {selectedReservation.table_code || 'Unassigned'}
                  </div>
                  <div>
                    <strong>Contact Ref:</strong> {selectedReservation.contact_masked || 'masked'}
                  </div>
                  <div>
                    <strong>Deposit:</strong> Reservation deposits are not enabled.
                  </div>
                </div>

                {selectedReservation.status === 'CONFIRMED' && (
                  <div className="space-y-2 pt-2 border-t border-stone-200 dark:border-stone-800">
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        postAction(`/restaurant/dine-in/reservations/${selectedReservation.id}/seat`, {
                          expected_version: selectedReservation.reservation_version,
                        })
                      }
                      className="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-[#24432B] text-[#FAF8F3] text-sm font-semibold"
                    >
                      <Users className="w-4 h-4" />
                      Seat Guests
                    </button>
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        postAction(`/restaurant/dine-in/reservations/${selectedReservation.id}/no-show`, {
                          expected_version: selectedReservation.reservation_version,
                          reason_code: 'GUEST_NO_SHOW',
                        })
                      }
                      className="w-full min-h-[44px] px-4 rounded-xl border border-amber-400 text-amber-800 dark:text-amber-300 text-xs font-semibold"
                    >
                      Mark No-Show
                    </button>
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        postAction(`/restaurant/dine-in/reservations/${selectedReservation.id}/cancel`, {
                          expected_version: selectedReservation.reservation_version,
                          reason_code: 'GUEST_CANCELLED',
                        })
                      }
                      className="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-xl border border-rose-400 text-rose-700 dark:text-rose-300 text-xs font-semibold"
                    >
                      <XCircle className="w-4 h-4" />
                      Cancel Reservation
                    </button>
                  </div>
                )}
              </>
            )}
          </aside>
        </div>
      </main>

      {/* New Reservation Modal */}
      {showNewModal && (
        <div role="dialog" aria-modal="true" className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
          <form
            onSubmit={handleCreate}
            className="w-full max-w-lg rounded-2xl bg-[#FAF8F3] dark:bg-[#171F16] p-5 shadow-xl space-y-4"
          >
            <div className="flex items-center justify-between">
              <h2 className="text-base font-bold flex items-center gap-2">
                <CalendarClock className="w-4 h-4" />
                New Reservation ({selectedDate})
              </h2>
              <button
                type="button"
                onClick={() => setShowNewModal(false)}
                className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-stone-300 dark:border-stone-700"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label className="block text-xs font-semibold mb-1">Guest Display Name</label>
                <input
                  type="text"
                  value={guestName}
                  onChange={(e) => setGuestName(e.target.value)}
                  required
                  className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Masked Contact</label>
                <input
                  type="text"
                  value={contactMasked}
                  onChange={(e) => setContactMasked(e.target.value)}
                  className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Party Size</label>
                <input
                  type="number"
                  min={1}
                  max={20}
                  value={partySize}
                  onChange={(e) => setPartySize(Number(e.target.value))}
                  className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Time Slot</label>
                <select
                  value={slotIdx}
                  onChange={(e) => setSlotIdx(Number(e.target.value))}
                  className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
                >
                  {TIME_SLOTS.map((s, i) => (
                    <option key={s.label} value={i}>
                      {s.label}
                    </option>
                  ))}
                </select>
              </div>
              <div className="sm:col-span-2">
                <label className="block text-xs font-semibold mb-1">Table Assignment</label>
                <select
                  value={tableId}
                  onChange={(e) => setTableId(e.target.value)}
                  className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
                >
                  <option value="">Auto / Unassigned</option>
                  {data.tables.map((t) => (
                    <option key={t.id} value={t.id}>
                      {t.table_code} (Cap {t.capacity})
                    </option>
                  ))}
                </select>
              </div>
            </div>

            <div className="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 text-xs">
              Reservation deposits are not enabled.
            </div>

            <div className="flex justify-end gap-2">
              <button
                type="button"
                onClick={() => setShowNewModal(false)}
                className="min-h-[44px] px-4 rounded-xl border border-stone-300 dark:border-stone-700 text-sm font-semibold"
              >
                Cancel
              </button>
              <button
                type="submit"
                disabled={busy}
                className="min-h-[44px] px-4 rounded-xl bg-[#24432B] text-[#FAF8F3] text-sm font-semibold"
              >
                Confirm Reservation
              </button>
            </div>
          </form>
        </div>
      )}

      {/* On-Demand History Drawer */}
      {showHistory && (
        <div role="dialog" aria-modal="true" className="fixed inset-0 z-50 bg-black/50 flex justify-end">
          <div className="w-full max-w-lg bg-[#FAF8F3] dark:bg-[#171F16] h-full p-5 overflow-y-auto shadow-xl space-y-4">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-bold">Reservation Audit History (Append-Only)</h2>
              <button
                type="button"
                onClick={() => setShowHistory(false)}
                className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-stone-300 dark:border-stone-700"
              >
                <X className="w-5 h-5" />
              </button>
            </div>
            <div className="space-y-2 text-xs">
              {data.audits.map((a) => (
                <div key={a.id} className="p-3 rounded-xl bg-[#F9F6F1] dark:bg-[#0D120E] border border-stone-200 dark:border-stone-800">
                  <div className="font-bold">{a.event_type}</div>
                  <div className="text-stone-500">
                    Reservation #{a.reservation_id} · {a.from_status || '-'} → {a.to_status || '-'}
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
