import React, { useMemo, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import {
  ArrowLeft,
  PackageCheck,
  AlertTriangle,
  Plus,
  RefreshCw,
  Clock,
  ChefHat,
  History,
  X,
} from 'lucide-react';

interface PickupSlot {
  id: number;
  slot_start_at: string;
  slot_end_at: string;
  max_orders: number;
  booked_orders: number;
}

interface PickupOrder {
  id: number;
  ulid: string;
  order_number: string | null;
  pickup_slot_id: number | null;
  pickup_mode: string;
  pickup_code: string;
  guest_display_name: string;
  contact_masked: string | null;
  status: 'SCHEDULED' | 'PREPARING' | 'READY_FOR_HANDOFF' | 'HANDED_OFF' | 'UNCLAIMED_HOLD' | 'UNCLAIMED_EXPIRED';
  pickup_version: number;
}

interface PickupAudit {
  id: number;
  event_type: string;
  pickup_order_id: number;
  from_status: string | null;
  to_status: string | null;
  operation_ulid: string;
}

interface PickupData {
  date: string;
  slots: PickupSlot[];
  pickups: PickupOrder[];
  audits: PickupAudit[];
  isolated_dev_only: boolean;
}

const STATUS_BADGE: Record<PickupOrder['status'], { label: string; cls: string }> = {
  SCHEDULED: {
    label: 'Scheduled',
    cls: 'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800',
  },
  PREPARING: {
    label: 'Preparing',
    cls: 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800',
  },
  READY_FOR_HANDOFF: {
    label: 'Ready for Collection',
    cls: 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
  },
  HANDED_OFF: {
    label: 'Collected',
    cls: 'bg-stone-200 text-stone-800 border-stone-400 dark:bg-stone-800 dark:text-stone-300 dark:border-stone-700',
  },
  UNCLAIMED_HOLD: {
    label: 'Unclaimed Hold',
    cls: 'bg-rose-100 text-rose-900 border-rose-300 dark:bg-rose-950/60 dark:text-rose-200 dark:border-rose-800',
  },
  UNCLAIMED_EXPIRED: {
    label: 'Unclaimed Expired',
    cls: 'bg-rose-200 text-rose-950 border-rose-400 dark:bg-rose-950 dark:text-rose-200 dark:border-rose-800',
  },
};

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

function makeOpUlid(): string {
  return `op_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
}

export default function PickupBoard({ initialData }: { initialData: PickupData }) {
  const [data, setData] = useState<PickupData>(initialData);
  const [tab, setTab] = useState<'ACTIVE' | 'SCHEDULED' | 'READY' | 'COMPLETED'>('ACTIVE');
  const [selectedId, setSelectedId] = useState<number | null>(initialData.pickups[0]?.id ?? null);
  const [showBookModal, setShowBookModal] = useState(false);
  const [showHistory, setShowHistory] = useState(false);
  const [busy, setBusy] = useState(false);
  const [banner, setBanner] = useState<string | null>(null);
  const [guestName, setGuestName] = useState('S. Begum');
  const [contactMasked, setContactMasked] = useState('****7319');
  const [orderNumber, setOrderNumber] = useState('ORD-20261221-007');
  const [slotId, setSlotId] = useState<string>(initialData.slots[0]?.id ? String(initialData.slots[0].id) : '');
  const [codeInput, setCodeInput] = useState('');

  const counts = useMemo(() => {
    const scheduled = data.pickups.filter((p) => p.status === 'SCHEDULED').length;
    const preparing = data.pickups.filter((p) => p.status === 'PREPARING').length;
    const ready = data.pickups.filter((p) => p.status === 'READY_FOR_HANDOFF').length;
    const collected = data.pickups.filter((p) => p.status === 'HANDED_OFF').length;
    return { scheduled, preparing, ready, collected };
  }, [data.pickups]);

  const filteredPickups = useMemo(() => {
    return data.pickups.filter((p) => {
      if (tab === 'ACTIVE') return p.status !== 'HANDED_OFF' && p.status !== 'UNCLAIMED_EXPIRED';
      if (tab === 'SCHEDULED') return p.status === 'SCHEDULED';
      if (tab === 'READY') return p.status === 'READY_FOR_HANDOFF';
      return p.status === 'HANDED_OFF' || p.status === 'UNCLAIMED_HOLD' || p.status === 'UNCLAIMED_EXPIRED';
    });
  }, [data.pickups, tab]);

  const selectedPickup = useMemo(
    () => data.pickups.find((p) => p.id === selectedId) ?? null,
    [data.pickups, selectedId]
  );

  const reloadState = async () => {
    setBusy(true);
    try {
      const res = await fetch(`/restaurant/takeaway/pickups/state?date=${encodeURIComponent(data.date)}`, {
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

  const handleBook = async (e: React.FormEvent) => {
    e.preventDefault();
    const ok = await postAction('/restaurant/takeaway/pickups', {
      guest_display_name: guestName,
      contact_masked: contactMasked,
      order_number: orderNumber,
      pickup_slot_id: slotId ? Number(slotId) : null,
      pickup_mode: slotId ? 'SCHEDULED' : 'ASAP',
    });
    if (ok) {
      setShowBookModal(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3] flex flex-col">
      <Head title="Takeaway & Pickup — Spice N Grill" />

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
              href="/restaurant/kitchen/kds"
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] hover:bg-[#2d5436] text-sm font-medium"
            >
              <ChefHat className="w-4 h-4" />
              Kitchen Display
            </Link>
            <div>
              <div className="flex items-center gap-2">
                <h1 className="text-lg font-bold tracking-tight">Takeaway &amp; Pickup</h1>
                <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#CADFA4] text-[#1E3823]">
                  DEV MODE
                </span>
              </div>
              <p className="text-xs text-[#CADFA4]">Restaurant / Fulfilment / Takeaway &amp; Pickup ({data.date})</p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <button
              type="button"
              onClick={() => setShowBookModal(true)}
              className="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-lg bg-[#CADFA4] text-[#1E3823] font-semibold text-sm"
            >
              <Plus className="w-4 h-4" />
              Schedule Collection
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

        {/* Summary Cards */}
        <section className="grid grid-cols-2 md:grid-cols-4 gap-3">
          <div className="p-4 rounded-2xl bg-gradient-to-br from-[#1E3823] to-[#24432B] text-[#FAF8F3]">
            <div className="text-xs uppercase tracking-wider text-[#CADFA4]">Scheduled</div>
            <div className="text-2xl font-bold mt-1">{counts.scheduled}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-amber-200 dark:border-amber-900">
            <div className="text-xs uppercase tracking-wider text-amber-700 dark:text-amber-300">Preparing</div>
            <div className="text-2xl font-bold mt-1">{counts.preparing}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-emerald-200 dark:border-emerald-900">
            <div className="text-xs uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Ready</div>
            <div className="text-2xl font-bold mt-1">{counts.ready}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
            <div className="text-xs uppercase tracking-wider text-stone-500">Collected Today</div>
            <div className="text-2xl font-bold mt-1">{counts.collected}</div>
          </div>
        </section>

        {/* Collection Slots Rail */}
        <section className="grid grid-cols-1 sm:grid-cols-3 gap-3">
          {data.slots.map((slot) => {
            const pct = slot.max_orders > 0 ? Math.min(100, Math.round((slot.booked_orders / slot.max_orders) * 100)) : 0;
            const isFull = slot.booked_orders >= slot.max_orders;
            const isLimited = !isFull && slot.booked_orders >= Math.max(1, slot.max_orders - 1);
            return (
              <div
                key={slot.id}
                className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 space-y-2"
              >
                <div className="flex items-center justify-between">
                  <div className="text-xs text-stone-500 flex items-center gap-1 font-semibold">
                    <Clock className="w-3.5 h-3.5" />
                    {slot.slot_start_at.slice(11, 16)}–{slot.slot_end_at.slice(11, 16)}
                  </div>
                  <span
                    className={`px-2 py-0.5 rounded-full text-[11px] font-bold border ${
                      isFull
                        ? 'bg-rose-100 text-rose-900 border-rose-300'
                        : isLimited
                          ? 'bg-amber-100 text-amber-900 border-amber-300'
                          : 'bg-emerald-100 text-emerald-900 border-emerald-300'
                    }`}
                  >
                    {isFull ? 'Full' : isLimited ? 'Limited' : 'Available'}
                  </span>
                </div>
                <div className="text-sm font-bold">
                  {slot.booked_orders} of {slot.max_orders} orders
                </div>
                <div className="w-full h-2 rounded-full bg-stone-200 dark:bg-stone-800 overflow-hidden">
                  <div
                    className={`h-full transition-all duration-300 ${
                      isFull ? 'bg-rose-600' : isLimited ? 'bg-amber-500' : 'bg-emerald-600'
                    }`}
                    style={{ width: `${pct}%` }}
                  />
                </div>
              </div>
            );
          })}
        </section>

        {/* Queue Tabs */}
        <section className="flex flex-wrap gap-2">
          {(['ACTIVE', 'SCHEDULED', 'READY', 'COMPLETED'] as const).map((t) => (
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
              {t === 'ACTIVE' ? 'Active' : t === 'SCHEDULED' ? 'Scheduled' : t === 'READY' ? 'Ready' : 'Completed'}
            </button>
          ))}
        </section>

        {/* Split Workspace: Pickup Queue + Details Panel */}
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
          <div className="lg:col-span-2 space-y-3">
            {filteredPickups.length === 0 ? (
              <div className="p-8 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 text-center text-sm text-stone-500">
                No active collections. Schedule a collection for an eligible order.
              </div>
            ) : (
              filteredPickups.map((p) => {
                const badge = STATUS_BADGE[p.status];
                const isSelected = selectedPickup?.id === p.id;
                return (
                  <button
                    key={p.id}
                    type="button"
                    onClick={() => {
                      setSelectedId(p.id);
                      setCodeInput('');
                    }}
                    className={`w-full text-left p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border-2 transition flex items-center justify-between gap-3 ${
                      isSelected
                        ? 'border-[#1E3823] dark:border-[#CADFA4] shadow-sm'
                        : 'border-stone-200 dark:border-stone-800'
                    }`}
                  >
                    <div>
                      <div className="font-bold text-base">
                        {p.order_number || 'Collection'} · {p.guest_display_name}
                      </div>
                      <div className="text-xs text-stone-600 dark:text-stone-400 mt-0.5">
                        {p.pickup_mode} · {p.contact_masked || 'masked'}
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
            {!selectedPickup ? (
              <p className="text-sm text-stone-500">Select a collection order to verify pickup code and complete handoff.</p>
            ) : (
              <>
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <h2 className="text-lg font-bold">{selectedPickup.order_number || 'Collection'}</h2>
                    <p className="text-xs text-stone-500">
                      {selectedPickup.guest_display_name} ({selectedPickup.contact_masked || 'masked'})
                    </p>
                  </div>
                  <span className={`px-2.5 py-1 rounded-full text-xs font-bold border ${STATUS_BADGE[selectedPickup.status].cls}`}>
                    {STATUS_BADGE[selectedPickup.status].label}
                  </span>
                </div>

                {selectedPickup.status !== 'HANDED_OFF' && selectedPickup.status !== 'UNCLAIMED_EXPIRED' && (
                  <div className="space-y-2.5 pt-2 border-t border-stone-200 dark:border-stone-800">
                    <div>
                      <label className="block text-xs font-semibold mb-1">Verify Pickup Code</label>
                      <input
                        type="text"
                        placeholder="Enter pickup code (e.g. PKP-...)"
                        value={codeInput}
                        onChange={(e) => setCodeInput(e.target.value)}
                        className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm font-mono uppercase"
                      />
                    </div>
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        postAction(`/restaurant/takeaway/pickups/${selectedPickup.id}/handoff`, {
                          pickup_code: codeInput,
                          expected_version: selectedPickup.pickup_version,
                        })
                      }
                      className="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-[#24432B] text-[#FAF8F3] text-sm font-semibold"
                    >
                      <PackageCheck className="w-4 h-4" />
                      Verify &amp; Complete Handoff
                    </button>
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        postAction(`/restaurant/takeaway/pickups/${selectedPickup.id}/unclaimed`, {
                          status: 'UNCLAIMED_HOLD',
                          reason_code: 'CUSTOMER_NO_SHOW',
                        })
                      }
                      className="w-full min-h-[44px] px-4 rounded-xl border border-rose-400 text-rose-700 dark:text-rose-300 text-xs font-semibold"
                    >
                      Mark Unclaimed
                    </button>
                  </div>
                )}
              </>
            )}
          </aside>
        </div>
      </main>

      {/* Schedule Collection Modal */}
      {showBookModal && (
        <div role="dialog" aria-modal="true" className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
          <form
            onSubmit={handleBook}
            className="w-full max-w-md rounded-2xl bg-[#FAF8F3] dark:bg-[#171F16] p-5 shadow-xl space-y-4"
          >
            <div className="flex items-center justify-between">
              <h2 className="text-base font-bold">Schedule Collection</h2>
              <button
                type="button"
                onClick={() => setShowBookModal(false)}
                className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-stone-300 dark:border-stone-700"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="space-y-3">
              <div>
                <label className="block text-xs font-semibold mb-1">Order Number</label>
                <input
                  type="text"
                  value={orderNumber}
                  onChange={(e) => setOrderNumber(e.target.value)}
                  required
                  className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
                />
              </div>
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
                <label className="block text-xs font-semibold mb-1">Collection Slot</label>
                <select
                  value={slotId}
                  onChange={(e) => setSlotId(e.target.value)}
                  className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
                >
                  <option value="">ASAP</option>
                  {data.slots.map((s) => (
                    <option key={s.id} value={s.id} disabled={s.booked_orders >= s.max_orders}>
                      {s.slot_start_at.slice(11, 16)}–{s.slot_end_at.slice(11, 16)} ({s.booked_orders}/{s.max_orders})
                    </option>
                  ))}
                </select>
              </div>
            </div>

            <div className="flex justify-end gap-2">
              <button
                type="button"
                onClick={() => setShowBookModal(false)}
                className="min-h-[44px] px-4 rounded-xl border border-stone-300 dark:border-stone-700 text-sm font-semibold"
              >
                Cancel
              </button>
              <button
                type="submit"
                disabled={busy}
                className="min-h-[44px] px-4 rounded-xl bg-[#24432B] text-[#FAF8F3] text-sm font-semibold"
              >
                Book Pickup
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
              <h2 className="text-base font-bold">Pickup &amp; Handoff Audit History (Append-Only)</h2>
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
                    Pickup #{a.pickup_order_id} · {a.from_status || '-'} → {a.to_status || '-'}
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
