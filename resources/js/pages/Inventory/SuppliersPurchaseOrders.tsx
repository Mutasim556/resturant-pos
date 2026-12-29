import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Truck, Plus, RefreshCw, CheckCircle2, XCircle, Send } from 'lucide-react';

interface Supplier {
  id: number;
  supplier_code: string;
  name: string;
  payment_terms: string;
  status: string;
}

interface PurchaseOrder {
  id: number;
  po_number: string;
  supplier_name: string;
  status: string;
  subtotal_pence: number;
  po_version: number;
}

interface PoData {
  suppliers: Supplier[];
  purchase_orders: PurchaseOrder[];
  ingredients: { id: number; sku: string; name: string }[];
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

export default function SuppliersPurchaseOrders({ initialData }: { initialData: PoData }) {
  const [data, setData] = useState<PoData>(initialData);
  const [supplierId, setSupplierId] = useState<string>(initialData.suppliers[0]?.id ? String(initialData.suppliers[0].id) : '');
  const [ingredientId, setIngredientId] = useState<string>(initialData.ingredients[0]?.id ? String(initialData.ingredients[0].id) : '');
  const [qty, setQty] = useState(15);
  const [unitCostPence, setUnitCostPence] = useState(480);
  const [banner, setBanner] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const reload = async () => {
    setBusy(true);
    try {
      const res = await fetch('/restaurant/inventory/purchase-orders/state', { headers: { Accept: 'application/json' } });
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
        body: JSON.stringify({ ...body, operation_ulid: `op_po_${Date.now()}` }),
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok) {
        setBanner(json.message || json.error || `Failed (${res.status})`);
      }
      await reload();
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title="Suppliers & Purchase Orders — Spice N Grill" />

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
              <h1 className="text-lg font-bold">Suppliers &amp; Purchase Orders</h1>
              <p className="text-xs text-[#CADFA4]">
                Self-Approval Guard · QUEUED_DEV_STUB Dispatch · Zero Live AP/GL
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
        {banner && (
          <div role="alert" className="p-4 rounded-xl border border-rose-400 bg-rose-50 text-rose-950 text-sm">
            {banner}
          </div>
        )}

        {/* Create PO */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <Plus className="w-4 h-4" />
            Create Draft Purchase Order
          </h2>
          <div className="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
            <div>
              <label className="block text-xs font-semibold mb-1">Supplier</label>
              <select
                value={supplierId}
                onChange={(e) => setSupplierId(e.target.value)}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              >
                {data.suppliers.map((s) => (
                  <option key={s.id} value={s.id}>
                    {s.supplier_code} ({s.name})
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Ingredient</label>
              <select
                value={ingredientId}
                onChange={(e) => setIngredientId(e.target.value)}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              >
                {data.ingredients.map((i) => (
                  <option key={i.id} value={i.id}>
                    {i.sku}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Qty (kg)</label>
              <input
                type="number"
                value={qty}
                onChange={(e) => setQty(Number(e.target.value))}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Unit Cost (pence)</label>
              <input
                type="number"
                value={unitCostPence}
                onChange={(e) => setUnitCostPence(Number(e.target.value))}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              />
            </div>
            <button
              type="button"
              disabled={busy}
              onClick={() =>
                postAction('/restaurant/inventory/purchase-orders', {
                  supplier_id: Number(supplierId),
                  lines: [{ ingredient_id: Number(ingredientId), qty_ordered: qty, unit_cost_pence: unitCostPence }],
                })
              }
              className="min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-sm font-semibold"
            >
              Create Draft PO
            </button>
          </div>
        </section>

        {/* PO List */}
        <section className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {data.purchase_orders.map((po) => (
            <div
              key={po.id}
              className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 space-y-3"
            >
              <div className="flex items-start justify-between">
                <div>
                  <div className="font-bold text-base flex items-center gap-1.5">
                    <Truck className="w-4 h-4" />
                    {po.po_number}
                  </div>
                  <div className="text-xs text-stone-500">
                    {po.supplier_name} · £{(po.subtotal_pence / 100).toFixed(2)} · v{po.po_version}
                  </div>
                </div>
                <span className="px-2.5 py-1 rounded-full text-xs font-bold border bg-emerald-100 text-emerald-900 border-emerald-300">
                  {po.status}
                </span>
              </div>

              <div className="flex flex-wrap gap-2">
                {po.status === 'DRAFT' && (
                  <button
                    type="button"
                    disabled={busy}
                    onClick={() => postAction(`/restaurant/inventory/purchase-orders/${po.id}/submit`, {})}
                    className="inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-xs font-semibold"
                  >
                    <Send className="w-4 h-4" />
                    Submit
                  </button>
                )}
                {po.status === 'SUBMITTED' && (
                  <button
                    type="button"
                    disabled={busy}
                    onClick={() =>
                      postAction(`/restaurant/inventory/purchase-orders/${po.id}/approve`, {
                        expected_version: po.po_version,
                      })
                    }
                    className="inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-xl bg-emerald-700 text-white text-xs font-semibold"
                  >
                    <CheckCircle2 className="w-4 h-4" />
                    Approve
                  </button>
                )}
                {po.status !== 'CANCELLED' && po.status !== 'RECEIVED' && (
                  <button
                    type="button"
                    disabled={busy}
                    onClick={() =>
                      postAction(`/restaurant/inventory/purchase-orders/${po.id}/cancel`, {
                        reason_code: 'OPERATOR_CANCELLED',
                      })
                    }
                    className="inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-xl border border-rose-400 text-rose-700 text-xs font-semibold"
                  >
                    <XCircle className="w-4 h-4" />
                    Cancel
                  </button>
                )}
              </div>
            </div>
          ))}
        </section>
      </main>
    </div>
  );
}
