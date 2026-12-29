import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Package, Plus, RefreshCw } from 'lucide-react';

interface StockLocation {
  id: number;
  location_code: string;
  name: string;
  location_type: string;
}

interface Ingredient {
  id: number;
  sku: string;
  name: string;
  dimension: string;
  base_unit: string;
  balance_base: number;
}

interface LedgerEntry {
  id: number;
  location_code: string;
  sku: string;
  ingredient_name: string;
  entry_type: string;
  qty_delta_base: number;
  base_unit: string;
  reason_code: string;
  operation_ulid: string;
}

interface LedgerData {
  locations: StockLocation[];
  ingredients: Ingredient[];
  entries: LedgerEntry[];
  valuation_status: string;
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

export default function StockLedger({ initialData }: { initialData: LedgerData }) {
  const [data, setData] = useState<LedgerData>(initialData);
  const [locationId, setLocationId] = useState<string>(initialData.locations[0]?.id ? String(initialData.locations[0].id) : '');
  const [ingredientId, setIngredientId] = useState<string>(initialData.ingredients[0]?.id ? String(initialData.ingredients[0].id) : '');
  const [entryType, setEntryType] = useState('OPENING_DEV');
  const [qtyInput, setQtyInput] = useState(15);
  const [unitInput, setUnitInput] = useState('kg');
  const [reasonCode, setReasonCode] = useState('OPENING_STOCK_DEV');
  const [busy, setBusy] = useState(false);

  const reload = async () => {
    setBusy(true);
    try {
      const res = await fetch('/restaurant/inventory/ledger/state', { headers: { Accept: 'application/json' } });
      if (res.ok) {
        setData(await res.json());
      }
    } finally {
      setBusy(false);
    }
  };

  const recordMovement = async (e: React.FormEvent) => {
    e.preventDefault();
    setBusy(true);
    try {
      await fetch('/restaurant/inventory/ledger/entries', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({
          stock_location_id: Number(locationId),
          ingredient_id: Number(ingredientId),
          entry_type: entryType,
          qty_input: qtyInput,
          unit_input: unitInput,
          reason_code: reasonCode,
          operation_ulid: `op_inv_${Date.now()}`,
        }),
      });
      await reload();
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title="Inventory & Stock Ledger — Spice N Grill" />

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
              <h1 className="text-lg font-bold">Inventory &amp; Stock Ledger</h1>
              <p className="text-xs text-[#CADFA4]">
                Append-Only Ledger · Derived Base-Unit Balances · {data.valuation_status}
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
        {/* Record Movement */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <Plus className="w-4 h-4" />
            Record Append-Only Stock Movement
          </h2>
          <form onSubmit={recordMovement} className="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
            <div>
              <label className="block text-xs font-semibold mb-1">Location</label>
              <select
                value={locationId}
                onChange={(e) => setLocationId(e.target.value)}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              >
                {data.locations.map((l) => (
                  <option key={l.id} value={l.id}>
                    {l.location_code} ({l.name})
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
                    {i.sku} ({i.name})
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Type</label>
              <select
                value={entryType}
                onChange={(e) => setEntryType(e.target.value)}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              >
                <option value="OPENING_DEV">OPENING_DEV</option>
                <option value="ADJUSTMENT_IN">ADJUSTMENT_IN</option>
                <option value="ADJUSTMENT_OUT">ADJUSTMENT_OUT</option>
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Qty</label>
              <input
                type="number"
                step="0.01"
                value={qtyInput}
                onChange={(e) => setQtyInput(Number(e.target.value))}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Unit</label>
              <select
                value={unitInput}
                onChange={(e) => setUnitInput(e.target.value)}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              >
                <option value="kg">kg</option>
                <option value="g">g</option>
                <option value="l">l</option>
                <option value="ml">ml</option>
                <option value="each">each</option>
              </select>
            </div>
            <button
              type="submit"
              disabled={busy}
              className="min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-sm font-semibold"
            >
              Post Entry
            </button>
          </form>
        </section>

        {/* Derived Balances */}
        <section className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          {data.ingredients.map((ing) => (
            <div
              key={ing.id}
              className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800"
            >
              <div className="font-bold text-base flex items-center gap-1.5">
                <Package className="w-4 h-4" />
                {ing.sku} · {ing.name}
              </div>
              <div className="text-xl font-bold mt-2">
                {ing.balance_base.toLocaleString()} {ing.base_unit}
              </div>
              <div className="text-xs text-stone-500 mt-0.5">Dimension: {ing.dimension}</div>
            </div>
          ))}
        </section>

        {/* Ledger History */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3">Append-Only Ledger History ({data.entries.length})</h2>
          <div className="overflow-x-auto">
            <table className="w-full text-xs text-left">
              <thead>
                <tr className="border-b border-stone-200 dark:border-stone-700 text-stone-500">
                  <th className="py-2 pr-3">Type</th>
                  <th className="py-2 pr-3">Location</th>
                  <th className="py-2 pr-3">Ingredient</th>
                  <th className="py-2 pr-3">Delta</th>
                  <th className="py-2">Operation ULID</th>
                </tr>
              </thead>
              <tbody>
                {data.entries.map((e) => (
                  <tr key={e.id} className="border-b border-stone-100 dark:border-stone-800/60">
                    <td className="py-2 pr-3 font-semibold">{e.entry_type}</td>
                    <td className="py-2 pr-3">{e.location_code}</td>
                    <td className="py-2 pr-3">{e.sku}</td>
                    <td className="py-2 pr-3 font-mono">
                      {e.qty_delta_base > 0 ? `+${e.qty_delta_base}` : e.qty_delta_base} {e.base_unit}
                    </td>
                    <td className="py-2 font-mono text-[11px]">{e.operation_ulid}</td>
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
