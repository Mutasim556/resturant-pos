import React, { useMemo, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import {
  ArrowLeft,
  Bell,
  Users,
  Clock,
  AlertTriangle,
  Plus,
  RefreshCw,
  XCircle,
  History,
  X,
} from 'lucide-react';

interface DiningTable {
  id: number;
  table_code: string;
  capacity: number;
  status: string;
}

interface WaitlistEntry {
  id: number;
  ulid: string;
  waitlist_code: string;
  party_size: number;
  guest_display_name: string;
  contact_masked: string | null;
  est_min_minutes: number;
  est_max_minutes: number;
  calibration_status: string;
  status: 'WAITING' | 'NOTIFIED' | 'SEATED' | 'EXPIRED' | 'CANCELLED';
  dining_table_id: number | null;
  waitlist_version: number;
  queue_rank: number | null;
}

interface WaitlistAudit {
  id: number;
  event_type: string;
  waitlist_entry_id: number;
  from_status: string | null;
  to_status: string | null;
  operation_ulid: string;
}

interface WaitlistData {
  entries: WaitlistEntry[];
  tables: DiningTable[];
  audits: WaitlistAudit[];
  available_tables_count: number;
  waiting_count: number;
  isolated_dev_only: boolean;
}

const STATUS_BADGE: Record<WaitlistEntry['status'], { label: string; cls: string }> = {
  WAITING: {
    label: 'Waiting',
    cls: 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800',
  },
  NOTIFIED: {
    label: 'Test Notified',
    cls: 'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800',
  },
  SEATED: {
    label: 'Seated',
    cls: 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
  },
  EXPIRED: {
    label: 'Expired',
    cls: 'bg-stone-200 text-stone-800 border-stone-400 dark:bg-stone-800 dark:text-stone-300 dark:border-stone-700',
  },
  CANCELLED: {
    label: 'Cancelled',
    cls: 'bg-rose-100 text-rose-900 border-rose-300 dark:bg-rose-950/60 dark:text-rose-200 dark:border-rose-800',
  },
};

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

function makeOpUlid(): string {
  return `op_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
}

export default function Waitlist({ initialData }: { initialData: WaitlistData }) {
  const [data, setData] = useState<WaitlistData>(initialData);
  const [tab, setTab] = useState<'ACTIVE' | 'WAITING' | 'NOTIFIED' | 'HISTORY'>('ACTIVE');
  const [selectedId, setSelectedId] = useState<number | null>(initialData.entries[0]?.id ?? null);
  const [showAddModal, setShowAddModal] = useState(false);
  const [showHistory, setShowHistory] = useState(false);
  const [busy, setBusy] = useState(false);
  const [banner, setBanner] = useState<string | null>(null);
  const [guestName, setGuestName] = useState('M. Ali');
  const [contactMasked, setContactMasked] = useState('****9102');
  const [partySize, setPartySize] = useState(2);
  const [chosenTableId, setChosenTableId] = useState<string>('');

  const availableTables = useMemo(
    () => data.tables.filter((t) => t.status === 'AVAILABLE'),
    [data.tables]
  );

  const filteredEntries = useMemo(() => {
    return data.entries.filter((e) => {
      if (tab === 'ACTIVE') return e.status === 'WAITING' || e.status === 'NOTIFIED';
      if (tab === 'WAITING') return e.status === 'WAITING';
      if (tab === 'NOTIFIED') return e.status === 'NOTIFIED';
      return e.status === 'SEATED' || e.status === 'EXPIRED' || e.status === 'CANCELLED';
    });
  }, [data.entries, tab]);

  const selectedEntry = useMemo(
    () => data.entries.find((e) => e.id === selectedId) ?? null,
    [data.entries, selectedId]
  );

  const suitableTables = useMemo(() => {
    if (!selectedEntry) return availableTables;
    return availableTables.filter((t) => t.capacity >= selectedEntry.party_size);
  }, [availableTables, selectedEntry]);

  const totalGuestsWaiting = useMemo(() => {
    return data.entries
      .filter((e) => e.status === 'WAITING' || e.status === 'NOTIFIED')
      .reduce((sum, e) => sum + e.party_size, 0);
  }, [data.entries]);

  const reloadState = async () => {
    setBusy(true);
    try {
      const res = await fetch('/restaurant/dine-in/waitlist/state', {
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
      await reloadState();
      return true;
    } finally {
      setBusy(false);
    }
  };

  const handleJoin = async (e: React.FormEvent) => {
    e.preventDefault();
    const ok = await postAction('/restaurant/dine-in/waitlist', {
      guest_display_name: guestName,
      contact_masked: contactMasked,
      party_size: partySize,
    });
    if (ok) {
      setShowAddModal(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3] flex flex-col">
      <Head title="Walk-in Waitlist — Spice N Grill" />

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
            <Link
              href="/restaurant/dine-in/reservations"
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] hover:bg-[#2d5436] text-sm font-medium"
            >
              Reservations
            </Link>
            <div>
              <div className="flex items-center gap-2">
                <h1 className="text-lg font-bold tracking-tight">Walk-in Waitlist</h1>
                <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#CADFA4] text-[#1E3823]">
                  DEV MODE
                </span>
              </div>
              <p className="text-xs text-[#CADFA4]">Restaurant / Tables &amp; Dine-in / Walk-in Waitlist</p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <button
              type="button"
              onClick={() => setShowAddModal(true)}
              className="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-lg bg-[#CADFA4] text-[#1E3823] font-semibold text-sm"
            >
              <Plus className="w-4 h-4" />
              Add Walk-in Party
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
              onClick={reloadState}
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

        {/* Live Summary Cards */}
        <section className="grid grid-cols-2 md:grid-cols-4 gap-3">
          <div className="p-4 rounded-2xl bg-gradient-to-br from-[#1E3823] to-[#24432B] text-[#FAF8F3]">
            <div className="text-xs uppercase tracking-wider text-[#CADFA4]">Active Waiting Parties</div>
            <div className="text-2xl font-bold mt-1">{data.waiting_count}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
            <div className="text-xs uppercase tracking-wider text-stone-500">Guests Waiting</div>
            <div className="text-2xl font-bold mt-1">{totalGuestsWaiting}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-emerald-200 dark:border-emerald-900">
            <div className="text-xs uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Available Tables</div>
            <div className="text-2xl font-bold mt-1">{data.available_tables_count}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-sky-200 dark:border-sky-900">
            <div className="text-xs uppercase tracking-wider text-sky-700 dark:text-sky-300">Notifications</div>
            <div className="text-xs font-semibold mt-2">Notifications disabled — development mode</div>
          </div>
        </section>

        {/* Queue Filter Tabs */}
        <section className="flex flex-wrap gap-2">
          {(['ACTIVE', 'WAITING', 'NOTIFIED', 'HISTORY'] as const).map((t) => (
            <button
              key={t}
              type="button"
              onClick={() => setTab(t)}
              className={`min-h-[44px] px-4 rounded-full text-sm font-semibold border transition ${
                tab === t
                  ? 'bg-[#1E3823] text-[#FAF8F3] border-[#1E3823]'
                  : 'bg-[#F9F6F1] dark:bg-[#171F16] border-stone-300 dark:border-stone-700'
              }`}
            >
              {t === 'ACTIVE' ? 'Active Queue' : t === 'WAITING' ? 'Waiting' : t === 'NOTIFIED' ? 'Notified' : 'Seated / History'}
            </button>
          ))}
        </section>

        {/* Split Workspace: Queue List + Details Panel */}
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
          <div className="lg:col-span-2 space-y-3">
            {filteredEntries.length === 0 ? (
              <div className="p-8 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 text-center text-sm text-stone-500">
                No parties in this queue view.
              </div>
            ) : (
              filteredEntries.map((entry) => {
                const badge = STATUS_BADGE[entry.status];
                const isSelected = selectedEntry?.id === entry.id;
                return (
                  <button
                    key={entry.id}
                    type="button"
                    onClick={() => setSelectedId(entry.id)}
                    className={`w-full text-left p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border-2 transition flex items-center justify-between gap-3 ${
                      isSelected
                        ? 'border-[#1E3823] dark:border-[#CADFA4] shadow-sm'
                        : 'border-stone-200 dark:border-stone-800'
                    }`}
                  >
                    <div>
                      <div className="font-bold text-base">
                        {entry.queue_rank ? `#${entry.queue_rank} · ` : ''}
                        {entry.guest_display_name}{' '}
                        <span className="text-xs font-normal text-stone-500">({entry.waitlist_code})</span>
                      </div>
                      <div className="text-xs text-stone-600 dark:text-stone-400 mt-0.5 flex items-center gap-2">
                        <span>Party of {entry.party_size}</span>
                        <span>·</span>
                        <span className="inline-flex items-center gap-1">
                          <Clock className="w-3.5 h-3.5" />
                          Estimated wait: {entry.est_min_minutes}–{entry.est_max_minutes} min (Illustrative)
                        </span>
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
            {!selectedEntry ? (
              <p className="text-sm text-stone-500">Select a party from the queue to notify or seat them.</p>
            ) : (
              <>
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <h2 className="text-lg font-bold">{selectedEntry.guest_display_name}</h2>
                    <p className="text-xs text-stone-500">
                      {selectedEntry.waitlist_code} · Party of {selectedEntry.party_size}
                    </p>
                  </div>
                  <span className={`px-2.5 py-1 rounded-full text-xs font-bold border ${STATUS_BADGE[selectedEntry.status].cls}`}>
                    {STATUS_BADGE[selectedEntry.status].label}
                  </span>
                </div>

                <div className="text-xs space-y-1.5 pt-2 border-t border-stone-200 dark:border-stone-800">
                  <div>
                    <strong>Estimated Wait:</strong> {selectedEntry.est_min_minutes}–{selectedEntry.est_max_minutes} min (Illustrative)
                  </div>
                  <div>
                    <strong>Contact Ref:</strong> {selectedEntry.contact_masked || 'masked'}
                  </div>
                </div>

                {(selectedEntry.status === 'WAITING' || selectedEntry.status === 'NOTIFIED') && (
                  <div className="space-y-2.5 pt-2 border-t border-stone-200 dark:border-stone-800">
                    {selectedEntry.status === 'WAITING' && (
                      <button
                        type="button"
                        disabled={busy}
                        onClick={() =>
                          postAction(`/restaurant/dine-in/waitlist/${selectedEntry.id}/notify`, {
                            expected_version: selectedEntry.waitlist_version,
                          })
                        }
                        className="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 rounded-xl bg-sky-700 text-white text-xs font-semibold"
                      >
                        <Bell className="w-4 h-4" />
                        Notify Guest (Test Stub)
                      </button>
                    )}

                    <select
                      value={chosenTableId || (suitableTables[0]?.id ? String(suitableTables[0].id) : '')}
                      onChange={(e) => setChosenTableId(e.target.value)}
                      className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-xs"
                    >
                      {suitableTables.length === 0 ? (
                        <option value="">No suitable tables available</option>
                      ) : (
                        suitableTables.map((t) => (
                          <option key={t.id} value={t.id}>
                            {t.table_code} ({t.capacity} seats)
                          </option>
                        ))
                      )}
                    </select>

                    <button
                      type="button"
                      disabled={busy || suitableTables.length === 0}
                      onClick={() =>
                        postAction(`/restaurant/dine-in/waitlist/${selectedEntry.id}/seat`, {
                          expected_version: selectedEntry.waitlist_version,
                          dining_table_id: Number(chosenTableId || suitableTables[0]?.id),
                        })
                      }
                      className="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-[#24432B] text-[#FAF8F3] text-sm font-semibold disabled:opacity-50"
                    >
                      <Users className="w-4 h-4" />
                      Seat Party
                    </button>

                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        postAction(`/restaurant/dine-in/waitlist/${selectedEntry.id}/cancel`, {
                          expected_version: selectedEntry.waitlist_version,
                          reason_code: 'GUEST_LEFT',
                        })
                      }
                      className="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-xl border border-rose-400 text-rose-700 dark:text-rose-300 text-xs font-semibold"
                    >
                      <XCircle className="w-4 h-4" />
                      Cancel Entry
                    </button>
                  </div>
                )}
              </>
            )}
          </aside>
        </div>
      </main>

      {/* Quick Add Walk-in Dialog */}
      {showAddModal && (
        <div role="dialog" aria-modal="true" className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
          <form
            onSubmit={handleJoin}
            className="w-full max-w-md rounded-2xl bg-[#FAF8F3] dark:bg-[#171F16] p-5 shadow-xl space-y-4"
          >
            <div className="flex items-center justify-between">
              <h2 className="text-base font-bold">Add Walk-in Party</h2>
              <button
                type="button"
                onClick={() => setShowAddModal(false)}
                className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-stone-300 dark:border-stone-700"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="space-y-3">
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
                <div className="grid grid-cols-4 gap-2">
                  {[1, 2, 3, 4, 5, 6, 7, 8].map((n) => (
                    <button
                      key={n}
                      type="button"
                      onClick={() => setPartySize(n)}
                      className={`min-h-[44px] rounded-xl text-sm font-bold border ${
                        partySize === n
                          ? 'bg-[#24432B] text-[#FAF8F3] border-[#24432B]'
                          : 'bg-white dark:bg-[#0D120E] border-stone-300 dark:border-stone-700'
                      }`}
                    >
                      {n}
                    </button>
                  ))}
                </div>
              </div>
            </div>

            <div className="flex justify-end gap-2">
              <button
                type="button"
                onClick={() => setShowAddModal(false)}
                className="min-h-[44px] px-4 rounded-xl border border-stone-300 dark:border-stone-700 text-sm font-semibold"
              >
                Cancel
              </button>
              <button
                type="submit"
                disabled={busy}
                className="min-h-[44px] px-4 rounded-xl bg-[#24432B] text-[#FAF8F3] text-sm font-semibold"
              >
                Add to Waitlist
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
              <h2 className="text-base font-bold">Waitlist Audit History (Append-Only)</h2>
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
                    Entry #{a.waitlist_entry_id} · {a.from_status || '-'} → {a.to_status || '-'}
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
