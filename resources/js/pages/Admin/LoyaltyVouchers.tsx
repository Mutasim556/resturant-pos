import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Ticket, Search, CheckCircle2, XCircle } from 'lucide-react';

interface Voucher {
  id: number;
  code: string;
  discount_type: string;
  discount_value: number;
  max_discount_pence: number;
  min_spend_pence: number;
  max_total_uses: number;
  uses_count: number;
  status: string;
}

interface VoucherAudit {
  id: number;
  event_type: string;
  voucher_id: number | null;
  operation_ulid: string;
}

interface VouchersData {
  vouchers: Voucher[];
  audits: VoucherAudit[];
  accounting_bucket: string;
  loyalty_policy: { points_enabled: boolean; account_bucket: string };
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

export default function LoyaltyVouchers({ initialData }: { initialData: VouchersData }) {
  const [data, setData] = useState<VouchersData>(initialData);
  const [code, setCode] = useState('SPICE10');
  const [subtotalPence, setSubtotalPence] = useState(2000);
  const [dryRunResult, setDryRunResult] = useState<Record<string, unknown> | null>(null);
  const [busy, setBusy] = useState(false);

  const reload = async () => {
    const res = await fetch('/restaurant/promotions/vouchers/state', {
      headers: { Accept: 'application/json' },
    });
    if (res.ok) {
      setData(await res.json());
    }
  };

  const runDryCheck = async (e: React.FormEvent) => {
    e.preventDefault();
    setBusy(true);
    try {
      const res = await fetch('/restaurant/promotions/vouchers/dry-run', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({ code, subtotal_pence: subtotalPence }),
      });
      setDryRunResult(await res.json());
      await reload();
    } finally {
      setBusy(false);
    }
  };

  const revokeVoucher = async (id: number) => {
    setBusy(true);
    try {
      await fetch(`/restaurant/promotions/vouchers/${id}/revoke`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
      });
      await reload();
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title="Loyalty & Vouchers — Spice N Grill" />

      <header className="bg-[#1E3823] text-[#FAF8F3] px-4 py-3 shadow-md">
        <div className="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <Link
              href="/restaurant/pos"
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] text-sm font-medium"
            >
              <ArrowLeft className="w-4 h-4" />
              POS
            </Link>
            <div>
              <h1 className="text-lg font-bold">Customer Loyalty &amp; Vouchers</h1>
              <p className="text-xs text-[#CADFA4]">
                Bucket: {data.accounting_bucket} · Loyalty Points:{' '}
                {data.loyalty_policy.points_enabled ? 'ENABLED' : 'DEV_DISABLED'}
              </p>
            </div>
          </div>
          <span className="px-3 py-1 rounded-full text-xs font-bold bg-[#CADFA4] text-[#1E3823]">
            {data.accounting_bucket}
          </span>
        </div>
      </header>

      <main className="max-w-7xl mx-auto px-4 py-6 space-y-6">
        {/* Dry-Run Tester */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <Search className="w-4 h-4" />
            Voucher Eligibility Dry-Run
          </h2>
          <form onSubmit={runDryCheck} className="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
              <label className="block text-xs font-semibold mb-1">Voucher Code</label>
              <input
                type="text"
                value={code}
                onChange={(e) => setCode(e.target.value)}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm uppercase"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Subtotal (pence)</label>
              <input
                type="number"
                value={subtotalPence}
                onChange={(e) => setSubtotalPence(Number(e.target.value))}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              />
            </div>
            <button
              type="submit"
              disabled={busy}
              className="min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-sm font-semibold"
            >
              Test Eligibility
            </button>
          </form>
          {dryRunResult && (
            <div
              className={`mt-3 p-3 rounded-xl border text-xs ${
                dryRunResult.eligible
                  ? 'bg-emerald-50 border-emerald-300 text-emerald-950'
                  : 'bg-rose-50 border-rose-300 text-rose-950'
              }`}
            >
              {dryRunResult.eligible ? (
                <span>
                  <strong>ELIGIBLE</strong> · Discount: £{(Number(dryRunResult.discount_pence) / 100).toFixed(2)} ·
                  Payable: £{(Number(dryRunResult.payable_pence) / 100).toFixed(2)} · Bucket:{' '}
                  {String(dryRunResult.accounting_bucket)}
                </span>
              ) : (
                <span>
                  <strong>INELIGIBLE</strong> ({String(dryRunResult.error)})
                </span>
              )}
            </div>
          )}
        </section>

        {/* Vouchers */}
        <section className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {data.vouchers.map((v) => (
            <div
              key={v.id}
              className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 flex items-center justify-between"
            >
              <div>
                <div className="font-bold text-base flex items-center gap-1.5">
                  <Ticket className="w-4 h-4" />
                  {v.code}
                </div>
                <div className="text-xs text-stone-500 mt-0.5">
                  {v.discount_type} ({v.discount_value}) · Min £{(v.min_spend_pence / 100).toFixed(2)} · Uses{' '}
                  {v.uses_count}/{v.max_total_uses}
                </div>
              </div>
              <div className="flex items-center gap-2">
                <span className="px-2.5 py-1 rounded-full text-xs font-bold border bg-emerald-100 text-emerald-900 border-emerald-300">
                  {v.status}
                </span>
                {v.status === 'ACTIVE' && (
                  <button
                    type="button"
                    disabled={busy}
                    onClick={() => revokeVoucher(v.id)}
                    className="inline-flex items-center gap-1 min-h-[44px] px-3 rounded-xl border border-rose-400 text-rose-700 text-xs font-semibold"
                  >
                    <XCircle className="w-4 h-4" />
                    Revoke
                  </button>
                )}
              </div>
            </div>
          ))}
        </section>

        {/* Audit History */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4" />
            Recent Voucher Audits (Append-Only)
          </h2>
          <div className="overflow-x-auto">
            <table className="w-full text-xs text-left">
              <thead>
                <tr className="border-b border-stone-200 dark:border-stone-700 text-stone-500">
                  <th className="py-2 pr-3">Event</th>
                  <th className="py-2">Operation ULID</th>
                </tr>
              </thead>
              <tbody>
                {data.audits.slice(0, 10).map((a) => (
                  <tr key={a.id} className="border-b border-stone-100 dark:border-stone-800/60">
                    <td className="py-2 pr-3 font-semibold">{a.event_type}</td>
                    <td className="py-2 font-mono text-[11px]">{a.operation_ulid}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>
  );
}
