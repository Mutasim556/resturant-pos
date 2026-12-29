import React, { useMemo, useState } from 'react';
import { Head } from '@inertiajs/react';
import { AlertTriangle, MapPin, Clock, X, UtensilsCrossed } from 'lucide-react';

interface Branch {
  id: number;
  branch_code: string;
  slug: string;
  display_name: string;
  opening_hours_summary: string;
  timezone: string;
}

interface Category {
  id: number;
  name: string;
}

interface MenuItem {
  id: number;
  name: string;
  category_id: number | null;
  category_name: string;
  price_pence: number;
  description: string | null;
  allergen_status: string;
}

interface StorefrontData {
  branch: Branch;
  branches: Branch[];
  categories: Category[];
  items: MenuItem[];
  dev_preview: boolean;
  robots: string;
}

function formatGbp(pence: number): string {
  return `£${(pence / 100).toFixed(2)}`;
}

export default function Menu({ storefront }: { storefront: StorefrontData }) {
  const [selectedCategoryId, setSelectedCategoryId] = useState<number | 'ALL'>('ALL');
  const [activeItem, setActiveItem] = useState<MenuItem | null>(null);

  const filteredItems = useMemo(() => {
    if (selectedCategoryId === 'ALL') return storefront.items;
    return storefront.items.filter((i) => i.category_id === selectedCategoryId);
  }, [storefront.items, selectedCategoryId]);

  const jsonLd = {
    '@context': 'https://schema.org',
    '@type': 'Restaurant',
    name: storefront.branch.display_name,
    servesCuisine: 'Grill & Indian',
    address: {
      '@type': 'PostalAddress',
      addressLocality: 'Southampton',
      addressCountry: 'GB',
    },
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3] flex flex-col">
      <Head>
        <title>{`${storefront.branch.display_name} — Menu`}</title>
        <meta
          name="description"
          content={`Browse the public menu for ${storefront.branch.display_name}.`}
        />
        <meta name="robots" content={storefront.robots || 'noindex, nofollow'} />
        <meta property="og:title" content={`${storefront.branch.display_name} — Menu`} />
        <meta property="og:type" content="website" />
        <link rel="canonical" href={`/menu/${storefront.branch.slug}`} />
        <script type="application/ld+json">{JSON.stringify(jsonLd)}</script>
      </Head>

      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:rounded-lg focus:bg-[#1E3823] focus:text-[#FAF8F3] focus:font-semibold"
      >
        Skip to content
      </a>

      <header className="bg-[#1E3823] text-[#FAF8F3] px-4 py-4 shadow-md">
        <div className="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <div className="w-11 h-11 rounded-xl bg-[#24432B] flex items-center justify-center">
              <UtensilsCrossed className="w-6 h-6 text-[#CADFA4]" />
            </div>
            <div>
              <h1 className="text-xl font-bold tracking-tight">{storefront.branch.display_name}</h1>
              <div className="flex flex-wrap items-center gap-3 text-xs text-[#CADFA4] mt-0.5">
                <span className="inline-flex items-center gap-1">
                  <MapPin className="w-3.5 h-3.5" />
                  {storefront.branch.branch_code}
                </span>
                <span className="inline-flex items-center gap-1">
                  <Clock className="w-3.5 h-3.5" />
                  {storefront.branch.opening_hours_summary} ({storefront.branch.timezone})
                </span>
              </div>
            </div>
          </div>

          {storefront.dev_preview && (
            <span className="px-3 py-1.5 rounded-full text-xs font-bold bg-[#CADFA4] text-[#1E3823]">
              DEV_PREVIEW · Online Checkout Disabled
            </span>
          )}
        </div>
      </header>

      <nav aria-label="Menu categories" className="bg-[#F9F6F1] dark:bg-[#171F16] border-b border-stone-200 dark:border-stone-800 px-4 py-3">
        <div className="max-w-6xl mx-auto flex flex-wrap gap-2">
          <button
            type="button"
            onClick={() => setSelectedCategoryId('ALL')}
            className={`min-h-[44px] px-4 rounded-full text-sm font-semibold border transition ${
              selectedCategoryId === 'ALL'
                ? 'bg-[#1E3823] text-[#FAF8F3] border-[#1E3823]'
                : 'bg-white dark:bg-[#0D120E] border-stone-300 dark:border-stone-700'
            }`}
          >
            All Items ({storefront.items.length})
          </button>
          {storefront.categories.map((cat) => (
            <button
              key={cat.id}
              type="button"
              onClick={() => setSelectedCategoryId(cat.id)}
              className={`min-h-[44px] px-4 rounded-full text-sm font-semibold border transition ${
                selectedCategoryId === cat.id
                  ? 'bg-[#1E3823] text-[#FAF8F3] border-[#1E3823]'
                  : 'bg-white dark:bg-[#0D120E] border-stone-300 dark:border-stone-700'
              }`}
            >
              {cat.name}
            </button>
          ))}
        </div>
      </nav>

      <main id="main-content" className="flex-1 max-w-6xl w-full mx-auto px-4 py-6">
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          {filteredItems.map((item) => (
            <article
              key={item.id}
              className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 flex flex-col justify-between gap-3"
            >
              <div>
                <div className="flex items-start justify-between gap-2">
                  <h2 className="font-bold text-base">{item.name}</h2>
                  <span className="font-bold text-base text-[#1E3823] dark:text-[#CADFA4]">
                    {formatGbp(item.price_pence)}
                  </span>
                </div>
                <div className="text-xs text-stone-500 mt-0.5">{item.category_name}</div>
                {item.description && (
                  <p className="text-xs text-stone-600 dark:text-stone-400 mt-2">{item.description}</p>
                )}
              </div>

              <div className="flex items-center justify-between gap-2 pt-2 border-t border-stone-200 dark:border-stone-800">
                <span className="inline-flex items-center gap-1 px-2 py-1 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-900 border border-amber-300">
                  <AlertTriangle className="w-3 h-3" />
                  {item.allergen_status}
                </span>
                <button
                  type="button"
                  onClick={() => setActiveItem(item)}
                  className="min-h-[44px] px-3 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-xs font-semibold"
                >
                  View Details
                </button>
              </div>
            </article>
          ))}
        </div>
      </main>

      {activeItem && (
        <div
          role="dialog"
          aria-modal="true"
          aria-labelledby="item-modal-title"
          className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4"
        >
          <div className="w-full max-w-md rounded-2xl bg-[#FAF8F3] dark:bg-[#171F16] p-5 shadow-xl space-y-4">
            <div className="flex items-start justify-between gap-3">
              <div>
                <h2 id="item-modal-title" className="text-lg font-bold">
                  {activeItem.name}
                </h2>
                <div className="text-sm font-semibold text-[#1E3823] dark:text-[#CADFA4]">
                  {formatGbp(activeItem.price_pence)}
                </div>
              </div>
              <button
                type="button"
                onClick={() => setActiveItem(null)}
                aria-label="Close item details"
                className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-stone-300 dark:border-stone-700"
              >
                <X className="w-5 h-5" />
              </button>
            </div>
            <p className="text-sm text-stone-600 dark:text-stone-300">
              {activeItem.description || 'Prepared fresh to order.'}
            </p>
            <div className="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 text-xs text-amber-950 dark:text-amber-100">
              Allergen Notice: <strong>{activeItem.allergen_status}</strong> — Please ask staff before ordering.
            </div>
          </div>
        </div>
      )}

      <footer className="bg-[#1E3823] text-[#CADFA4] px-4 py-4 text-xs text-center">
        {storefront.branch.display_name} · Public Storefront Foundation (DEV_PREVIEW)
      </footer>
    </div>
  );
}
