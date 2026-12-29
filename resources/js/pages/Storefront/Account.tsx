import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, User, MapPin, ShieldCheck, Download, Trash2 } from 'lucide-react';

interface AccountData {
  account: { id: number; ulid: string; display_name: string; phone_masked: string | null; status: string };
  addresses: { id: number; label: string; line_1: string; postcode: string; is_default: boolean }[];
  consents: { id: number; consent_key: string; status: string; recorded_at: string }[];
  privacy_requests: { id: number; request_ulid: string; request_type: string; status: string }[];
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

export default function Account({
  branchSlug,
  initialAccount,
}: {
  branchSlug: string;
  initialAccount: AccountData;
}) {
  const [data, setData] = useState<AccountData>(initialAccount);
  const [line1, setLine1] = useState('10 High Street');
  const [postcode, setPostcode] = useState('SO14 7AA');
  const [busy, setBusy] = useState(false);

  const reload = async () => {
    const res = await fetch(`/api/public/account/profile?account_id=${data.account.id}`, {
      headers: { Accept: 'application/json' },
    });
    if (res.ok) {
      setData(await res.json());
    }
  };

  const postApi = async (url: string, body: Record<string, unknown>) => {
    setBusy(true);
    try {
      await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({ ...body, account_id: data.account.id }),
      });
      await reload();
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title="Customer Account & Privacy — Spice N Grill" />

      <header className="bg-[#1E3823] text-[#FAF8F3] px-4 py-3 shadow-md">
        <div className="max-w-5xl mx-auto flex items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <Link
              href={`/menu/${branchSlug}`}
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] text-sm font-medium"
            >
              <ArrowLeft className="w-4 h-4" />
              Menu
            </Link>
            <div>
              <h1 className="text-lg font-bold">Customer Account &amp; Privacy</h1>
              <p className="text-xs text-[#CADFA4]">
                Privacy-Minimal Profile · Immutable Consent Ledger · DSAR Export/Anon
              </p>
            </div>
          </div>
          <span className="px-3 py-1 rounded-full text-xs font-bold bg-[#CADFA4] text-[#1E3823]">
            {data.account.status}
          </span>
        </div>
      </header>

      <main className="max-w-5xl mx-auto px-4 py-6 space-y-6">
        {/* Profile */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-2 flex items-center gap-2">
            <User className="w-4 h-4" />
            Profile
          </h2>
          <div className="text-sm">
            <strong>{data.account.display_name}</strong> · Phone: {data.account.phone_masked || 'masked'}
          </div>
        </section>

        {/* Saved Addresses */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 space-y-3">
          <h2 className="text-sm font-bold flex items-center gap-2">
            <MapPin className="w-4 h-4" />
            Saved Addresses ({data.addresses.length})
          </h2>
          <div className="flex flex-wrap gap-2 items-end">
            <input
              type="text"
              value={line1}
              onChange={(e) => setLine1(e.target.value)}
              placeholder="Address Line 1"
              className="min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm"
            />
            <input
              type="text"
              value={postcode}
              onChange={(e) => setPostcode(e.target.value)}
              placeholder="Postcode"
              className="min-h-[44px] px-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#0D120E] text-sm uppercase"
            />
            <button
              type="button"
              disabled={busy}
              onClick={() => postApi('/api/public/account/addresses', { line_1: line1, postcode, is_default: true })}
              className="min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-xs font-semibold"
            >
              Save Default Address
            </button>
          </div>
          {data.addresses.map((a) => (
            <div key={a.id} className="text-xs p-2.5 rounded-xl bg-white dark:bg-[#0D120E] border border-stone-200 dark:border-stone-800">
              <strong>{a.label}</strong>: {a.line_1}, {a.postcode} {a.is_default ? '(DEFAULT)' : ''}
            </div>
          ))}
        </section>

        {/* Consent Ledger */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 space-y-3">
          <h2 className="text-sm font-bold flex items-center gap-2">
            <ShieldCheck className="w-4 h-4" />
            Marketing &amp; Privacy Consents (Default Opt-Out)
          </h2>
          <div className="flex flex-wrap gap-2">
            <button
              type="button"
              disabled={busy}
              onClick={() => postApi('/api/public/account/consents', { consent_key: 'PROMO_EMAIL', status: 'GRANTED' })}
              className="min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-xs font-semibold"
            >
              Email offers and promotions: On
            </button>
            <button
              type="button"
              disabled={busy}
              onClick={() => postApi('/api/public/account/consents', { consent_key: 'PROMO_EMAIL', status: 'REVOKED' })}
              className="min-h-[44px] px-4 rounded-xl border border-stone-400 text-xs font-semibold"
            >
              Email offers and promotions: Off
            </button>
          </div>
          <div className="space-y-1 text-xs">
            {data.consents.slice(0, 5).map((c) => (
              <div key={c.id}>
                {c.consent_key}: <strong>{c.status}</strong> ({c.recorded_at})
              </div>
            ))}
          </div>
        </section>

        {/* DSAR Privacy Requests */}
        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 space-y-3">
          <h2 className="text-sm font-bold">DSAR Export &amp; Anonymisation</h2>
          <div className="flex flex-wrap gap-2">
            <button
              type="button"
              disabled={busy}
              onClick={() =>
                postApi('/api/public/account/privacy-requests', {
                  request_type: 'EXPORT',
                  operation_ulid: `op_exp_${Date.now()}`,
                })
              }
              className="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-[#1E3823] text-[#FAF8F3] text-xs font-semibold"
            >
              <Download className="w-4 h-4" />
              Request a copy of my personal data
            </button>
            <button
              type="button"
              disabled={busy}
              onClick={() =>
                postApi('/api/public/account/privacy-requests', {
                  request_type: 'DELETE_ANONYMISE',
                  operation_ulid: `op_anon_${Date.now()}`,
                })
              }
              className="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-xl border border-rose-400 text-rose-700 text-xs font-semibold"
            >
              <Trash2 className="w-4 h-4" />
              Request account anonymisation
            </button>
          </div>
          <div className="space-y-1 text-xs">
            {data.privacy_requests.map((r) => (
              <div key={r.id}>
                {r.request_type} ({r.request_ulid}): <strong>{r.status}</strong>
              </div>
            ))}
          </div>
        </section>
      </main>
    </div>
  );
}
