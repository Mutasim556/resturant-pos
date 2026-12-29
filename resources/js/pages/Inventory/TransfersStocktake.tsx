import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRightLeft, ClipboardCheck, RefreshCw } from 'lucide-react';

interface StocktakeSession {
  id: number;
  session_code: string;
  mode: string;
  status: string;
  session_version: number;
}

interface ReconData {
  sessions: StocktakeSession[];
  locations: { id: number; location_code: string; name: string }[];
  ingredients: { id: number; sku: string; name: string }[];
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

export default function TransfersStocktake({ initialData }: { initialData: ReconData }) {
  const [data, setData] = useState<ReconData>(initialData);
  const [busy, setBusy] = useState(false);

  const reload = async () => {
    setBusy(true);
    try {
      const res = await fetch('/restaurant/inventory/stocktakes/state', { headers: { Accept: 'application/json' } });
      if (res.ok) {
        setData(await res.json());
      }
    } finally {
      setBusy(false);
    }
  };

  const createBlindSession = async () => {
    setBusy(true);
    try {
      await fetch('/restaurant/inventory/stocktakes', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({
          stock_location_id: data.locations[0]?.id ?? 1,
          mode: 'BLIND',
          operation_ulid: `op_stk_${Date.now()}`,
        }),
      });
      await reload();
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title="Transfers, Waste & Stocktakes — Spice N Grill" />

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
              <h1 className="text-lg font-bold">Transfers, Waste &amp; Stocktakes</h1>
              <p className="text-xs text-[#CADFA4]">
                Paired Transfers · Blind Stocktakes · Self-Approval Variance Guard
              </p>
            </div>
          </div>
          <div className="flex items-center gap-2">
            <button
              type="button"
              disabled={busy}
              onClick={createBlindSession}
              className="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-lg bg-[#CADFA4] text-[#1E3823] font-semibold text-sm"
            >
              <ClipboardCheck className="w-4 h-4" />
              New Blind Stocktake
            </button>
            <button
              type="button"
              onClick={reload}
              disabled={busy}
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] text-[#FAF8F3] text-sm"
            >
              <RefreshCw className={`w-4 h-4 ${busy ? 'animate-spin' : ''}`} />
            </button>
          </div>
        </div>
      </header>

      <main className="max-w-7xl mx-auto px-4 py-6 space-y-6">
        <section className="space-y-3">
          <h2 className="text-sm font-bold flex items-center gap-2">
            <ArrowRightLeft className="w-4 h-4" />
            Stocktake Sessions ({data.sessions.length})
          </h2>
          {data.sessions.map((s) => (
            <div
              key={s.id}
              className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 flex items-center justify-between"
            >
              <div>
                <div className="font-bold text-sm">{s.session_code}</div>
                <div className="text-xs text-stone-500">
                  Mode: {s.mode} · v{s.session_version}
                </div>
              </div>
              <span className="px-2.5 py-1 rounded-full text-xs font-bold border bg-emerald-100 text-emerald-900 border-emerald-300">
                {s.status}
              </span>
            </div>
          ))}
        </section>
      </main>
    </div>
  );
}
