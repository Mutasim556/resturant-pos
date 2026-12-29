import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, PackageCheck, RefreshCw } from 'lucide-react';

interface GrnRecord {
  id: number;
  grn_number: string;
  po_number: string;
  status: string;
  discrepancy_flag: boolean;
  received_at: string;
}

interface ApprovedPo {
  id: number;
  po_number: string;
  status: string;
  po_version: number;
  lines: { id: number; ingredient_id: number; unit_code: string; qty_ordered: number; unit_cost_pence: number }[];
}

interface GrnData {
  grns: GrnRecord[];
  approved_pos: ApprovedPo[];
  locations: { id: number; location_code: string; name: string }[];
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

export default function GoodsReceiving({ initialData }: { initialData: GrnData }) {
  const [data, setData] = useState<GrnData>(initialData);
  const [busy, setBusy] = useState(false);

  const reload = async () => {
    setBusy(true);
    try {
      const res = await fetch('/restaurant/inventory/grns/state', { headers: { Accept: 'application/json' } });
      if (res.ok) {
        setData(await res.json());
      }
    } finally {
      setBusy(false);
    }
  };

  const receivePo = async (po: ApprovedPo) => {
    setBusy(true);
    try {
      await fetch(`/restaurant/inventory/purchase-orders/${po.id}/receive`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({
          stock_location_id: data.locations[0]?.id ?? 1,
          expected_po_version: po.po_version,
          operation_ulid: `op_grn_${Date.now()}`,
          lines: po.lines.map((l) => ({
            purchase_order_line_id: l.id,
            ingredient_id: l.ingredient_id,
            unit_code: l.unit_code,
            qty_accepted: l.qty_ordered,
            qty_damaged: 0,
            unit_cost_pence: l.unit_cost_pence,
            batch_code: 'LOT-DEV-01',
          })),
        }),
      });
      await reload();
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title="Goods Receiving (GRN) — Spice N Grill" />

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
              <h1 className="text-lg font-bold">Goods Receiving &amp; GRN</h1>
              <p className="text-xs text-[#CADFA4]">
                Accepted Qty Only to R116 Ledger · Batch/Expiry Traceability
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={reload}
            disabled={busy}
            className="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-lg bg-[#CADFA4] text-[#1E3823] font-semibold text-sm"
          >
            <RefreshCw className={`w-4 h-4 ${busy ? 'animate-spin' : ''}`} />
            Refresh
          </button>
        </div>
      </header>

      <main className="max-w-7xl mx-auto px-4 py-6 space-y-6">
        <section className="space-y-3">
          <h2 className="text-sm font-bold">Receivable Purchase Orders ({data.approved_pos.length})</h2>
          {data.approved_pos.map((po) => (
            <div
              key={po.id}
              className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 flex items-center justify-between"
            >
              <div>
                <div className="font-bold text-sm">{po.po_number}</div>
                <div className="text-xs text-stone-500">Status: {po.status} · v{po.po_version}</div>
              </div>
              <button
                type="button"
                disabled={busy}
                onClick={() => receivePo(po)}
                className="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-xs font-semibold"
              >
                <PackageCheck className="w-4 h-4" />
                Post GRN
              </button>
            </div>
          ))}
        </section>

        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3">Posted GRNs ({data.grns.length})</h2>
          <div className="space-y-2 text-xs">
            {data.grns.map((g) => (
              <div key={g.id} className="p-2.5 rounded-xl bg-white dark:bg-[#0D120E] border border-stone-200 dark:border-stone-800">
                <strong>{g.grn_number}</strong> · PO: {g.po_number} · {g.status}
              </div>
            ))}
          </div>
        </section>
      </main>
    </div>
  );
}
