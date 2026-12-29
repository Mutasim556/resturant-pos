import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import {
  ArrowLeft,
  Truck,
  AlertTriangle,
  Plus,
  RefreshCw,
  CheckCircle2,
  PackageCheck,
  XCircle,
  ArrowRightLeft,
} from 'lucide-react';

interface Courier {
  id: number;
  courier_code: string;
  display_name: string;
  courier_type: 'INTERNAL' | 'THIRD_PARTY_STUB';
  status: string;
}

interface DeliveryDispatch {
  id: number;
  ulid: string;
  order_number: string | null;
  courier_id: number;
  courier_code?: string | null;
  courier_name?: string | null;
  courier_type?: string | null;
  guest_display_name: string;
  contact_masked: string | null;
  status: 'ASSIGNED' | 'PICKED_UP' | 'OUT_FOR_DELIVERY' | 'DELIVERED' | 'FAILED_ATTEMPT';
  attempt_count: number;
  pod_type: string | null;
  pod_ref: string | null;
  dispatch_version: number;
}

interface DispatchAudit {
  id: number;
  event_type: string;
  delivery_dispatch_id: number;
  from_status: string | null;
  to_status: string | null;
  operation_ulid: string;
}

interface DispatchData {
  couriers: Courier[];
  dispatches: DeliveryDispatch[];
  audits: DispatchAudit[];
  isolated_dev_only: boolean;
}

const STATUS_BADGE: Record<DeliveryDispatch['status'], { label: string; cls: string }> = {
  ASSIGNED: {
    label: 'ASSIGNED',
    cls: 'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800',
  },
  PICKED_UP: {
    label: 'PICKED UP',
    cls: 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800',
  },
  OUT_FOR_DELIVERY: {
    label: 'OUT FOR DELIVERY',
    cls: 'bg-indigo-100 text-indigo-900 border-indigo-300 dark:bg-indigo-950/60 dark:text-indigo-200 dark:border-indigo-800',
  },
  DELIVERED: {
    label: 'DELIVERED (POD)',
    cls: 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
  },
  FAILED_ATTEMPT: {
    label: 'FAILED ATTEMPT',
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

export default function CourierDispatch({ initialData }: { initialData: DispatchData }) {
  const [data, setData] = useState<DispatchData>(initialData);
  const [busy, setBusy] = useState(false);
  const [banner, setBanner] = useState<string | null>(null);
  const [orderNumber, setOrderNumber] = useState('ORD-20261221-012');
  const [guestName, setGuestName] = useState('R. Hussain');
  const [contactMasked, setContactMasked] = useState('****6420');
  const [courierId, setCourierId] = useState<string>(initialData.couriers[0]?.id ? String(initialData.couriers[0].id) : '');

  const reloadState = async () => {
    setBusy(true);
    try {
      const res = await fetch('/restaurant/delivery/dispatches/state', {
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
      }
      await reloadState();
    } finally {
      setBusy(false);
    }
  };

  const handleAssign = async (e: React.FormEvent) => {
    e.preventDefault();
    await postAction('/restaurant/delivery/dispatches', {
      order_number: orderNumber,
      guest_display_name: guestName,
      contact_masked: contactMasked,
      courier_id: Number(courierId),
      kitchen_status: 'READY_FOR_HANDOFF',
    });
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title="Courier Dispatch — Spice N Grill" />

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
            <div>
              <h1 className="text-lg font-bold tracking-tight">Courier Dispatch &amp; Handoff</h1>
              <p className="text-xs text-[#CADFA4]">
                READY_FOR_HANDOFF Gate · Privacy-Minimal POD · 3P Couriers DEV_STUBBED
              </p>
            </div>
          </div>

          <button
            type="button"
            onClick={reloadState}
            disabled={busy}
            className="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-lg bg-[#CADFA4] text-[#1E3823] font-semibold text-sm"
          >
            <RefreshCw className={`w-4 h-4 ${busy ? 'animate-spin' : ''}`} />
            Refresh
          </button>
        </div>
      </header>

      <main className="max-w-7xl mx-auto px-4 py-6 space-y-6">
        {banner && (
          <div role="alert" className="p-4 rounded-xl border border-amber-400 bg-amber-50 text-amber-950 text-sm flex items-center gap-2">
            <AlertTriangle className="w-5 h-5 shrink-0" />
            <span>{banner}</span>
          </div>
        )}

        {/* Couriers Rail */}
        <section className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          {data.couriers.map((c) => (
            <div
              key={c.id}
              className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 flex items-center justify-between"
            >
              <div>
                <div className="font-bold text-sm flex items-center gap-1.5">
                  <Truck className="w-4 h-4 text-[#1E3823] dark:text-[#CADFA4]" />
                  {c.courier_code} · {c.display_name}
                </div>
                <div className="text-xs text-stone-500 mt-0.5">Type: {c.courier_type}</div>
              </div>
              <span className="px-2.5 py-1 rounded-full text-xs font-bold border bg-emerald-100 text-emerald-900 border-emerald-300">
                {c.status}
              </span>
            </div>
          ))}
        </section>

        {/* Assign Dispatch Form */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <Plus className="w-4 h-4 text-[#1E3823] dark:text-[#CADFA4]" />
            Dispatch Ready Order (READY_FOR_HANDOFF)
          </h2>
          <form onSubmit={handleAssign} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
              <label className="block text-xs font-semibold mb-1">Order Number</label>
              <input
                type="text"
                value={orderNumber}
                onChange={(e) => setOrderNumber(e.target.value)}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Guest Display Name</label>
              <input
                type="text"
                value={guestName}
                onChange={(e) => setGuestName(e.target.value)}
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
              <label className="block text-xs font-semibold mb-1">Courier</label>
              <select
                value={courierId}
                onChange={(e) => setCourierId(e.target.value)}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              >
                {data.couriers.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.courier_code} ({c.courier_type})
                  </option>
                ))}
              </select>
            </div>
            <button
              type="submit"
              disabled={busy}
              className="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-sm font-semibold"
            >
              <Truck className="w-4 h-4" />
              Assign Dispatch
            </button>
          </form>
        </section>

        {/* Active Dispatches */}
        <section className="space-y-3">
          <h2 className="text-sm font-bold">Dispatches ({data.dispatches.length})</h2>
          {data.dispatches.length === 0 ? (
            <div className="p-6 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 text-sm text-stone-500">
              No dispatches assigned yet.
            </div>
          ) : (
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              {data.dispatches.map((d) => {
                const badge = STATUS_BADGE[d.status];
                const altCourier = data.couriers.find((c) => c.id !== d.courier_id);
                return (
                  <div
                    key={d.id}
                    className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 flex flex-col justify-between gap-3"
                  >
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <div className="font-bold text-base">
                          {d.order_number} · {d.guest_display_name}{' '}
                          <span className="text-xs font-normal text-stone-500">({d.contact_masked})</span>
                        </div>
                        <div className="text-xs text-stone-600 dark:text-stone-400 mt-0.5">
                          Courier: {d.courier_code} ({d.courier_type}) · Attempts: {d.attempt_count} · v
                          {d.dispatch_version}
                        </div>
                        {d.pod_ref && (
                          <div className="text-xs text-emerald-700 dark:text-emerald-300 mt-0.5">
                            POD: {d.pod_type} ({d.pod_ref})
                          </div>
                        )}
                      </div>
                      <span className={`px-2.5 py-1 rounded-full text-xs font-bold border ${badge.cls}`}>
                        {badge.label}
                      </span>
                    </div>

                    {d.status !== 'DELIVERED' && (
                      <div className="flex flex-wrap gap-2">
                        {d.status === 'ASSIGNED' && (
                          <button
                            type="button"
                            disabled={busy}
                            onClick={() =>
                              postAction(`/restaurant/delivery/dispatches/${d.id}/pickup`, {
                                expected_version: d.dispatch_version,
                              })
                            }
                            className="inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-xl bg-amber-600 text-white text-xs font-semibold"
                          >
                            Confirm Pickup
                          </button>
                        )}
                        <button
                          type="button"
                          disabled={busy}
                          onClick={() =>
                            postAction(`/restaurant/delivery/dispatches/${d.id}/deliver`, {
                              expected_version: d.dispatch_version,
                              pod_type: 'CODE_VERIFIED',
                              pod_ref: 'POD-DEV-OK',
                            })
                          }
                          className="inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-xs font-semibold"
                        >
                          <PackageCheck className="w-4 h-4" />
                          Confirm Delivery (POD)
                        </button>
                        <button
                          type="button"
                          disabled={busy}
                          onClick={() =>
                            postAction(`/restaurant/delivery/dispatches/${d.id}/fail`, {
                              expected_version: d.dispatch_version,
                              reason_code: 'NO_ANSWER',
                            })
                          }
                          className="inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-xl border border-rose-400 text-rose-700 dark:text-rose-300 text-xs font-semibold"
                        >
                          <XCircle className="w-4 h-4" />
                          Failed Attempt
                        </button>
                        {altCourier && (
                          <button
                            type="button"
                            disabled={busy}
                            onClick={() =>
                              postAction(`/restaurant/delivery/dispatches/${d.id}/reassign`, {
                                expected_version: d.dispatch_version,
                                courier_id: altCourier.id,
                                reason_code: 'COURIER_REASSIGNED',
                              })
                            }
                            className="inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 text-xs font-semibold"
                          >
                            <ArrowRightLeft className="w-4 h-4" />
                            Reassign to {altCourier.courier_code}
                          </button>
                        )}
                      </div>
                    )}
                  </div>
                );
              })}
            </div>
          )}
        </section>

        {/* Audit History */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 text-[#1E3823] dark:text-[#CADFA4]" />
            Recent Dispatch Audits (Append-Only)
          </h2>
          {data.audits.length === 0 ? (
            <p className="text-xs text-stone-500">No dispatch audits recorded yet.</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-xs text-left">
                <thead>
                  <tr className="border-b border-stone-200 dark:border-stone-700 text-stone-500">
                    <th className="py-2 pr-3">Event</th>
                    <th className="py-2 pr-3">Dispatch ID</th>
                    <th className="py-2 pr-3">Transition</th>
                    <th className="py-2">Operation ULID</th>
                  </tr>
                </thead>
                <tbody>
                  {data.audits.slice(0, 10).map((a) => (
                    <tr key={a.id} className="border-b border-stone-100 dark:border-stone-800/60">
                      <td className="py-2 pr-3 font-semibold">{a.event_type}</td>
                      <td className="py-2 pr-3">#{a.delivery_dispatch_id}</td>
                      <td className="py-2 pr-3">
                        {a.from_status || '-'} → {a.to_status || '-'}
                      </td>
                      <td className="py-2 font-mono text-[11px]">{a.operation_ulid}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>
      </main>
    </div>
  );
}
