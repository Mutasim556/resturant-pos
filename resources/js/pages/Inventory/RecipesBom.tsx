import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, BookOpen, Plus, RefreshCw, AlertTriangle } from 'lucide-react';

interface BomItem {
  id: number;
  sku: string;
  ingredient_name: string;
  qty_base: number;
  wastage_bps: number;
  base_unit: string;
}

interface RecipeBom {
  id: number;
  scope_key: string;
  bom_version: number;
  status: string;
  inherited_allergens_json: string[];
  has_unresolved_allergen: boolean;
  items: BomItem[];
}

interface Ingredient {
  id: number;
  sku: string;
  name: string;
  base_unit: string;
}

interface RecipesData {
  boms: RecipeBom[];
  ingredients: Ingredient[];
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

export default function RecipesBom({ initialData }: { initialData: RecipesData }) {
  const [data, setData] = useState<RecipesData>(initialData);
  const [ingredientId, setIngredientId] = useState<string>(initialData.ingredients[0]?.id ? String(initialData.ingredients[0].id) : '');
  const [qtyBase, setQtyBase] = useState(450);
  const [wastageBps, setWastageBps] = useState(800);
  const [busy, setBusy] = useState(false);

  const reload = async () => {
    setBusy(true);
    try {
      const res = await fetch('/restaurant/inventory/recipes/state', { headers: { Accept: 'application/json' } });
      if (res.ok) {
        setData(await res.json());
      }
    } finally {
      setBusy(false);
    }
  };

  const createBom = async (e: React.FormEvent) => {
    e.preventDefault();
    setBusy(true);
    try {
      await fetch('/restaurant/inventory/recipes', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({
          menu_item_id: 1,
          items: [{ ingredient_id: Number(ingredientId), qty_base: qtyBase, wastage_bps: wastageBps }],
          inherited_allergens: ['GLUTEN'],
          has_unresolved_allergen: true,
          operation_ulid: `op_bom_${Date.now()}`,
        }),
      });
      await reload();
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title="Recipes & Bill of Materials — Spice N Grill" />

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
              <h1 className="text-lg font-bold">Recipes &amp; Bill of Materials (BOM)</h1>
              <p className="text-xs text-[#CADFA4]">
                Wastage Rollup · Allergen Inheritance · UNVERIFIED_ALLERGEN Guard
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
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <Plus className="w-4 h-4" />
            Create Recipe BOM
          </h2>
          <form onSubmit={createBom} className="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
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
              <label className="block text-xs font-semibold mb-1">Net Qty (base)</label>
              <input
                type="number"
                value={qtyBase}
                onChange={(e) => setQtyBase(Number(e.target.value))}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Wastage (bps)</label>
              <input
                type="number"
                value={wastageBps}
                onChange={(e) => setWastageBps(Number(e.target.value))}
                className="w-full min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
              />
            </div>
            <button
              type="submit"
              disabled={busy}
              className="min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-sm font-semibold"
            >
              Save BOM
            </button>
          </form>
        </section>

        <section className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {data.boms.map((bom) => (
            <div
              key={bom.id}
              className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 space-y-2"
            >
              <div className="flex items-start justify-between">
                <div className="font-bold text-sm flex items-center gap-1.5">
                  <BookOpen className="w-4 h-4" />
                  {bom.scope_key} (v{bom.bom_version})
                </div>
                <span className="px-2.5 py-1 rounded-full text-xs font-bold border bg-emerald-100 text-emerald-900 border-emerald-300">
                  {bom.status}
                </span>
              </div>
              {bom.has_unresolved_allergen && (
                <div className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-900">
                  <AlertTriangle className="w-3 h-3" />
                  UNVERIFIED_ALLERGEN
                </div>
              )}
              <div className="text-xs text-stone-600 dark:text-stone-400">
                {bom.items.map((it) => (
                  <div key={it.id}>
                    {it.sku}: {it.qty_base} {it.base_unit} (wastage {it.wastage_bps} bps)
                  </div>
                ))}
              </div>
            </div>
          ))}
        </section>
      </main>
    </div>
  );
}
