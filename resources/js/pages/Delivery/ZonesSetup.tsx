import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import {
  ArrowLeft,
  MapPin,
  AlertTriangle,
  RefreshCw,
  CheckCircle2,
  PauseCircle,
  PlayCircle,
  Search,
} from 'lucide-react';

interface DeliveryZone {
  id: number;
  zone_code: string;
  name: string;
  match_type: string;
  postcode_prefixes_json: string[];
  delivery_fee_pence: number;
  min_order_pence: number;
  eta_buffer_min_minutes: number;
  eta_buffer_max_minutes: number;
  calibration_status: string;
  active: boolean;
  zone_version: number;
}

interface DeliverySettings {
  id: number;
  delivery_enabled: boolean;
  pause_reason_code: string | null;
  settings_version: number;
}

interface DeliveryAudit {
  id: number;
  event_type: string;
  from_version: number | null;
  to_version: number | null;
  operation_ulid: string;
}

interface ZonesData {
  zones: DeliveryZone[];
  settings: DeliverySettings;
  audits: DeliveryAudit[];
  isolated_dev_only: boolean;
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

function makeOpUlid(): string {
  return `op_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
}

export default function ZonesSetup({ initialData }: { initialData: ZonesData }) {
  const [data, setData] = useState<ZonesData>(initialData);
  const [busy, setBusy] = useState(false);
  const [banner, setBanner] = useState<string | null>(null);
  const [postcode, setPostcode] = useState('SO14 7AA');
  const [subtotalGbp, setSubtotalGbp] = useState('18.00');
  const [dryRunResult, setDryRunResult] = useState<Record<string, unknown> | null>(null);
  const [showHistory, setShowHistory] = useState(false);

  const reloadState = async () => {
    setBusy(true);
    try {
      const res = await fetch('/restaurant/delivery/zones/state', {
        headers: { Accept: 'application/json' },
      });
      if (res.ok) {
        setData(await res.json());
      }
    } finally {
      setBusy(false);
    }
  };

  const toggleDelivery = async () => {
    setBusy(true);
    setBanner(null);
    try {
      const res = await fetch('/restaurant/delivery/settings', {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({
          delivery_enabled: !data.settings?.delivery_enabled,
          expected_version: data.settings?.settings_version,
          operation_ulid: makeOpUlid(),
        }),
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok) {
        setBanner(json.message || json.error || `Failed (${res.status})`);
      }
      await reloadState();
    } finally {
      setBusy(false);
    }
  };

  const runDryCheck = async (e: React.FormEvent) => {
    e.preventDefault();
    setBusy(true);
    try {
      const parsed = Number.parseFloat(subtotalGbp);
      const cartTotalPence = Number.isFinite(parsed) && parsed >= 0 ? Math.round(parsed * 100) : 0;
      const res = await fetch('/restaurant/delivery/eligibility/dry-run', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({
          postcode,
          cart_total_pence: cartTotalPence,
        }),
      });
      setDryRunResult(await res.json());
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title="Delivery Zones & Setup — Spice N Grill" />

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
              <h1 className="text-lg font-bold tracking-tight">Delivery Setup &amp; Zones</h1>
              <p className="text-xs text-[#CADFA4]">
                Integer Pence Fees · ILLUSTRATIVE_UNVERIFIED ETA Buffers · Zero Live Dispatch
              </p>
            </div>
          </div>

          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={toggleDelivery}
              disabled={busy}
              className={`inline-flex items-center gap-2 min-h-[44px] px-4 rounded-lg text-sm font-semibold ${
                data.settings?.delivery_enabled
                  ? 'bg-amber-500 text-stone-950'
                  : 'bg-emerald-500 text-stone-950'
              }`}
            >
              {data.settings?.delivery_enabled ? (
                <>
                  <PauseCircle className="w-4 h-4" />
                  Pause Delivery
                </>
              ) : (
                <>
                  <PlayCircle className="w-4 h-4" />
                  Resume Delivery
                </>
              )}
            </button>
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
        </div>
      </header>

      <main className="max-w-7xl mx-auto px-4 py-6 space-y-6">
        {banner && (
          <div role="alert" className="p-4 rounded-xl border border-amber-400 bg-amber-50 text-amber-950 text-sm">
            {banner}
          </div>
        )}

        {/* Dry-Run Eligibility Checker */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <Search className="w-4 h-4 text-[#1E3823] dark:text-[#CADFA4]" />
            Postcode &amp; Minimum-Order Dry-Run Checker
          </h2>
          <form onSubmit={runDryCheck} className="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
              <label className="block text-xs font-semibold mb-1">UK Postcode</label>
              <input
                type="text"
                value={postcode}
                onChange={(e) => setPostcode(e.target.value)}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm uppercase"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Basket subtotal (£)</label>
              <input
                type="number"
                step="0.01"
                min="0"
                value={subtotalGbp}
                onChange={(e) => setSubtotalGbp(e.target.value)}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              />
            </div>
            <button
              type="submit"
              disabled={busy}
              className="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-sm font-semibold"
            >
              Check Eligibility
            </button>
          </form>

          {dryRunResult && (
            <div
              data-testid="dry-run-result"
              className={`mt-4 p-3 rounded-xl border text-xs ${
                dryRunResult.eligible
                  ? 'bg-emerald-50 border-emerald-300 text-emerald-950 dark:bg-emerald-950/40 dark:text-emerald-100'
                  : 'bg-rose-50 border-rose-300 text-rose-950 dark:bg-rose-950/40 dark:text-rose-100'
              }`}
            >
              {dryRunResult.eligible ? (
                <div>
                  <span className="font-bold">ELIGIBLE</span> · Zone: {String(dryRunResult.zone_code)} · Fee: £
                  {(Number(dryRunResult.delivery_fee_pence) / 100).toFixed(2)} · ETA Buffer:{' '}
                  {String(dryRunResult.eta_buffer_min_minutes)}–{String(dryRunResult.eta_buffer_max_minutes)} min (
                  {String(dryRunResult.calibration_status)})
                </div>
              ) : (
                <div>
                  <span className="font-bold">BLOCKED ({String(dryRunResult.error)})</span> ·{' '}
                  {String(dryRunResult.message)}
                </div>
              )}
            </div>
          )}
        </section>

        {/* Active Zones */}
        <section className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {data.zones.map((z) => (
            <div
              key={z.id}
              className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 space-y-2"
            >
              <div className="flex items-start justify-between">
                <div>
                  <div className="font-bold text-base flex items-center gap-1.5">
                    <MapPin className="w-4 h-4 text-[#1E3823] dark:text-[#CADFA4]" />
                    {z.zone_code} · {z.name}
                  </div>
                  <div className="text-xs text-stone-500 mt-0.5">
                    Prefixes: {z.postcode_prefixes_json.join(', ')} · v{z.zone_version}
                  </div>
                </div>
                <span className="px-2.5 py-1 rounded-full text-xs font-bold border bg-emerald-100 text-emerald-900 border-emerald-300">
                  {z.active ? 'ACTIVE' : 'ARCHIVED'}
                </span>
              </div>
              <div className="text-xs">
                Fee: <span className="font-semibold">£{(z.delivery_fee_pence / 100).toFixed(2)}</span> · Min Order:{' '}
                <span className="font-semibold">£{(z.min_order_pence / 100).toFixed(2)}</span> · Buffer:{' '}
                {z.eta_buffer_min_minutes}–{z.eta_buffer_max_minutes}m ({z.calibration_status})
              </div>
            </div>
          ))}
        </section>

        {/* Audit History */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 text-[#1E3823] dark:text-[#CADFA4]" />
            Recent Delivery Zone Audits (Append-Only)
          </h2>
          {data.audits.length === 0 ? (
            <p className="text-xs text-stone-500">No delivery zone audits recorded yet.</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-xs text-left">
                <thead>
                  <tr className="border-b border-stone-200 dark:border-stone-700 text-stone-500">
                    <th className="py-2 pr-3">Event</th>
                    <th className="py-2 pr-3">Version</th>
                    <th className="py-2">Operation ULID</th>
                  </tr>
                </thead>
                <tbody>
                  {data.audits.slice(0, 10).map((a) => (
                    <tr key={a.id} className="border-b border-stone-100 dark:border-stone-800/60">
                      <td className="py-2 pr-3 font-semibold">{a.event_type}</td>
                      <td className="py-2 pr-3">
                        v{a.from_version ?? '-'} → v{a.to_version ?? '-'}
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
