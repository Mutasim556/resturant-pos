import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Clock, AlertTriangle, Receipt } from 'lucide-react';

interface ConfirmationData {
  branch: { slug: string; display_name: string };
  order: {
    order_ulid: string;
    order_number: string;
    fulfilment_mode: string;
    total_payable_pence: number;
  };
  confirmation_status: 'SANDBOX_PAID' | 'PENDING_VERIFICATION' | 'FAILED' | 'INITIATED';
  pickup_code: string;
  eta_range: string;
  calibration_status: string;
  notification_status: string;
  non_posting_receipt: boolean;
}

function gbp(pence: number): string {
  return `£${(pence / 100).toFixed(2)}`;
}

export default function OrderConfirmation({ confirmation }: { confirmation: ConfirmationData }) {
  const isPaid = confirmation.confirmation_status === 'SANDBOX_PAID';
  const isFailed = confirmation.confirmation_status === 'FAILED';

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title={`Order ${confirmation.order.order_number} — Confirmation`} />

      <header className="bg-[#1E3823] text-[#FAF8F3] px-4 py-3 shadow-md">
        <div className="max-w-3xl mx-auto flex items-center justify-between gap-3">
          <Link
            href={`/menu/${confirmation.branch.slug}`}
            className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] text-sm font-medium"
          >
            <ArrowLeft className="w-4 h-4" />
            Menu
          </Link>
          <span className="px-3 py-1 rounded-full text-xs font-bold bg-[#CADFA4] text-[#1E3823]">
            SANDBOX_ONLY · NON-POSTING RECEIPT
          </span>
        </div>
      </header>

      <main className="max-w-3xl mx-auto px-4 py-8 space-y-6">
        <section className="p-6 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800 space-y-4">
          <div className="flex items-center gap-3">
            {isPaid ? (
              <CheckCircle2 className="w-8 h-8 text-emerald-600" />
            ) : isFailed ? (
              <AlertTriangle className="w-8 h-8 text-rose-600" />
            ) : (
              <Clock className="w-8 h-8 text-amber-600" />
            )}
            <div>
              <h1 className="text-xl font-bold">{confirmation.order.order_number}</h1>
              <p className="text-xs text-stone-500">
                Status: <strong>{confirmation.confirmation_status}</strong> · Notification:{' '}
                <strong>{confirmation.notification_status}</strong>
              </p>
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
            <div className="p-3 rounded-xl bg-white dark:bg-[#0D120E] border border-stone-200 dark:border-stone-800">
              <div className="text-xs text-stone-500">Pickup Code</div>
              <div className="font-mono font-bold text-lg">{confirmation.pickup_code}</div>
            </div>
            <div className="p-3 rounded-xl bg-white dark:bg-[#0D120E] border border-stone-200 dark:border-stone-800">
              <div className="text-xs text-stone-500">Estimated Time</div>
              <div className="font-bold">{confirmation.eta_range}</div>
              <div className="text-[11px] text-stone-500">{confirmation.calibration_status}</div>
            </div>
            <div className="p-3 rounded-xl bg-white dark:bg-[#0D120E] border border-stone-200 dark:border-stone-800">
              <div className="text-xs text-stone-500">Total Payable</div>
              <div className="font-bold text-lg">{gbp(confirmation.order.total_payable_pence)}</div>
            </div>
          </div>

          <div className="pt-3 border-t border-stone-200 dark:border-stone-800 flex items-center gap-2 text-xs text-stone-500">
            <Receipt className="w-4 h-4" />
            <span>
              Non-posting sandbox receipt ({confirmation.order.order_ulid}) · Zero live card charges or ledger posts.
            </span>
          </div>
        </section>
      </main>
    </div>
  );
}
