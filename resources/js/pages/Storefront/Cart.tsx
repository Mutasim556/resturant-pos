import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Plus, Minus, Trash2, ShoppingBag, AlertTriangle, CheckCircle2 } from 'lucide-react';

interface CartItem {
  id: number;
  menu_item_id: number;
  item_name: string;
  quantity: number;
  unit_price_pence: number;
}

interface CartState {
  branch: { slug: string; display_name: string };
  cart: { cart_ulid: string; fulfilment_mode: 'PICKUP' | 'DELIVERY'; delivery_postcode: string | null };
  items: CartItem[];
  subtotal_pence: number;
  delivery_fee_pence: number;
  total_payable_pence: number;
}

interface MenuItem {
  id: number;
  name: string;
  price_pence: number;
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

function gbp(pence: number): string {
  return `£${(pence / 100).toFixed(2)}`;
}

export default function Cart({
  menu,
  initialCart,
}: {
  menu: { items: MenuItem[] };
  initialCart: CartState;
}) {
  const [cartState, setCartState] = useState<CartState>(initialCart);
  const [postcode, setPostcode] = useState(initialCart.cart.delivery_postcode || 'SO14 7AA');
  const [busy, setBusy] = useState(false);
  const [banner, setBanner] = useState<string | null>(null);
  const [submittedOrder, setSubmittedOrder] = useState<Record<string, unknown> | null>(null);

  const slug = cartState.branch.slug;
  const cartUlid = cartState.cart.cart_ulid;

  const callApi = async (url: string, body?: Record<string, unknown>, method: string = 'POST') => {
    setBusy(true);
    setBanner(null);
    try {
      const res = await fetch(url, {
        method,
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: body ? JSON.stringify({ ...body, cart_ulid: cartUlid }) : undefined,
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok) {
        setBanner(json.message || json.error || `Request failed (${res.status})`);
        return null;
      }
      if (json.cart) {
        setCartState(json);
      }
      return json;
    } finally {
      setBusy(false);
    }
  };

  const handleSubmit = async () => {
    const res = await callApi(`/api/public/branches/${slug}/cart/submit`, {
      operation_ulid: `op_web_${Date.now()}`,
    });
    if (res?.order) {
      setSubmittedOrder(res.order);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title={`Online Cart — ${cartState.branch.display_name}`} />

      <header className="bg-[#1E3823] text-[#FAF8F3] px-4 py-3 shadow-md">
        <div className="max-w-5xl mx-auto flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <Link
              href={`/menu/${slug}`}
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] text-sm font-medium"
            >
              <ArrowLeft className="w-4 h-4" />
              Back to Menu
            </Link>
            <div>
              <h1 className="text-lg font-bold">Online Cart &amp; Order Preview</h1>
              <p className="text-xs text-[#CADFA4]">DEV_ORDER_SANDBOX · Server-Computed Integer Pence</p>
            </div>
          </div>
          <span className="px-3 py-1 rounded-full text-xs font-bold bg-[#CADFA4] text-[#1E3823]">
            DEV_ORDER_SANDBOX
          </span>
        </div>
      </header>

      <main className="max-w-5xl mx-auto px-4 py-6 space-y-6">
        {banner && (
          <div role="alert" className="p-4 rounded-xl border border-rose-400 bg-rose-50 text-rose-950 text-sm flex items-center gap-2">
            <AlertTriangle className="w-5 h-5 shrink-0" />
            <span>{banner}</span>
          </div>
        )}

        {submittedOrder && (
          <div className="p-4 rounded-2xl border border-emerald-400 bg-emerald-50 text-emerald-950 text-sm flex items-center gap-2">
            <CheckCircle2 className="w-5 h-5 shrink-0" />
            <span>
              Sandbox Order Created: <strong>{String(submittedOrder.order_number)}</strong> · Status:{' '}
              <strong>{String(submittedOrder.status)}</strong> · Total:{' '}
              <strong>{gbp(Number(submittedOrder.total_payable_pence))}</strong>
            </span>
          </div>
        )}

        {/* Quick Add Published Items */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3">Add Published Items</h2>
          <div className="flex flex-wrap gap-2">
            {menu.items.slice(0, 6).map((item) => (
              <button
                key={item.id}
                type="button"
                disabled={busy}
                onClick={() =>
                  callApi(`/api/public/branches/${slug}/cart/items`, {
                    menu_item_id: item.id,
                    quantity: 1,
                  })
                }
                className="inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-xs font-semibold"
              >
                <Plus className="w-4 h-4" />
                {item.name} ({gbp(item.price_pence)})
              </button>
            ))}
          </div>
        </section>

        {/* Cart Items */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 space-y-3">
          <h2 className="text-sm font-bold flex items-center gap-2">
            <ShoppingBag className="w-4 h-4" />
            Cart Items ({cartState.items.length})
          </h2>
          {cartState.items.length === 0 ? (
            <p className="text-xs text-stone-500">Your cart is empty.</p>
          ) : (
            <div className="space-y-2">
              {cartState.items.map((item) => (
                <div
                  key={item.id}
                  className="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-white dark:bg-[#0D120E] border border-stone-200 dark:border-stone-800"
                >
                  <div>
                    <div className="font-semibold text-sm">{item.item_name}</div>
                    <div className="text-xs text-stone-500">
                      {gbp(item.unit_price_pence)} × {item.quantity} ={' '}
                      <strong>{gbp(item.unit_price_pence * item.quantity)}</strong>
                    </div>
                  </div>
                  <div className="flex items-center gap-2">
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        callApi(`/api/public/branches/${slug}/cart/items/${item.id}`, {
                          quantity: item.quantity - 1,
                        }, 'PATCH')
                      }
                      aria-label="Decrease quantity"
                      className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-stone-300 dark:border-stone-700"
                    >
                      <Minus className="w-4 h-4" />
                    </button>
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        callApi(`/api/public/branches/${slug}/cart/items/${item.id}`, {
                          quantity: item.quantity + 1,
                        }, 'PATCH')
                      }
                      aria-label="Increase quantity"
                      className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-stone-300 dark:border-stone-700"
                    >
                      <Plus className="w-4 h-4" />
                    </button>
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        callApi(`/api/public/branches/${slug}/cart/items/${item.id}`, {
                          quantity: 0,
                        }, 'PATCH')
                      }
                      aria-label="Remove item"
                      className="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-rose-300 text-rose-700"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  </div>
                </div>
              ))}
            </div>
          )}
        </section>

        {/* Fulfilment & Totals */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 space-y-4">
          <div className="flex flex-wrap gap-2">
            <button
              type="button"
              disabled={busy}
              onClick={() =>
                callApi(`/api/public/branches/${slug}/cart/fulfilment`, {
                  fulfilment_mode: 'PICKUP',
                })
              }
              className={`min-h-[44px] px-4 rounded-xl text-sm font-semibold border ${
                cartState.cart.fulfilment_mode === 'PICKUP'
                  ? 'bg-[#1E3823] text-[#FAF8F3] border-[#1E3823]'
                  : 'border-stone-300 dark:border-stone-700'
              }`}
            >
              Pickup
            </button>
            <button
              type="button"
              disabled={busy}
              onClick={() =>
                callApi(`/api/public/branches/${slug}/cart/fulfilment`, {
                  fulfilment_mode: 'DELIVERY',
                  delivery_postcode: postcode,
                })
              }
              className={`min-h-[44px] px-4 rounded-xl text-sm font-semibold border ${
                cartState.cart.fulfilment_mode === 'DELIVERY'
                  ? 'bg-[#1E3823] text-[#FAF8F3] border-[#1E3823]'
                  : 'border-stone-300 dark:border-stone-700'
              }`}
            >
              Delivery
            </button>
            <input
              type="text"
              value={postcode}
              onChange={(e) => setPostcode(e.target.value)}
              placeholder="Postcode"
              className="min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm uppercase"
            />
          </div>

          <div className="border-t border-stone-200 dark:border-stone-800 pt-3 space-y-1 text-sm">
            <div className="flex justify-between">
              <span>Subtotal</span>
              <span>{gbp(cartState.subtotal_pence)}</span>
            </div>
            <div className="flex justify-between">
              <span>Delivery Fee</span>
              <span>{gbp(cartState.delivery_fee_pence)}</span>
            </div>
            <div className="flex justify-between font-bold text-base pt-1">
              <span>Total Payable (Server-Computed)</span>
              <span>{gbp(cartState.total_payable_pence)}</span>
            </div>
          </div>

          <button
            type="button"
            disabled={busy || cartState.items.length === 0}
            onClick={handleSubmit}
            className="w-full min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] font-bold text-sm disabled:opacity-50"
          >
            Submit Dev Order ({gbp(cartState.total_payable_pence)})
          </button>
        </section>
      </main>
    </div>
  );
}
