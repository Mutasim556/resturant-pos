import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ShieldCheck, Play, RefreshCw, CheckCircle2 } from 'lucide-react';

interface IsolationRun {
  id: number;
  run_key: string;
  scenario_count: number;
  leak_count: number;
  conflict_mismatch_count: number;
  status: 'PASS' | 'DRIFT_DETECTED' | 'BLOCKED';
  created_at: string;
}

interface IsolationAudit {
  id: number;
  channel_isolation_run_id: number;
  scenario_code: string;
  expected_code: number;
  observed_code: number;
  invariant_status: string;
}

interface SuiteData {
  runs: IsolationRun[];
  audits: IsolationAudit[];
  isolated_dev_only: boolean;
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
  return meta?.content ?? '';
}

export default function ChannelIsolationSuite({ initialData }: { initialData: SuiteData }) {
  const [data, setData] = useState<SuiteData>(initialData);
  const [busy, setBusy] = useState(false);

  const reloadState = async () => {
    setBusy(true);
    try {
      const res = await fetch('/restaurant/channels/isolation/runs', {
        headers: { Accept: 'application/json' },
      });
      if (res.ok) {
        setData(await res.json());
      }
    } finally {
      setBusy(false);
    }
  };

  const runVerify = async () => {
    setBusy(true);
    try {
      await fetch('/restaurant/channels/isolation/verify', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({ run_key: `ui_${Date.now()}` }),
      });
      await reloadState();
    } finally {
      setBusy(false);
    }
  };

  const latest = data.runs[0];

  return (
    <div className="min-h-screen bg-[#FAF8F3] text-[#0D120E] dark:bg-[#0D120E] dark:text-[#FAF8F3]">
      <Head title="Channel Isolation Suite — Spice N Grill" />

      <header className="sticky top-0 z-20 bg-[#1E3823] text-[#FAF8F3] px-4 py-3 shadow-md">
        <div className="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <Link
              href="/restaurant/pos"
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] hover:bg-[#2d5436] text-sm font-medium"
            >
              <ArrowLeft className="w-4 h-4" />
              POS
            </Link>
            <div>
              <h1 className="text-lg font-bold tracking-tight">Channel Isolation &amp; Conflict Suite</h1>
              <p className="text-xs text-[#CADFA4]">
                DINE_IN · TAKEAWAY · DELIVERY · Real MySQL Concurrency Invariants
              </p>
            </div>
          </div>

          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={runVerify}
              disabled={busy}
              className="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-lg bg-[#CADFA4] text-[#1E3823] font-semibold text-sm"
            >
              <Play className="w-4 h-4" />
              Run Isolation Verification
            </button>
            <button
              type="button"
              onClick={reloadState}
              disabled={busy}
              className="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-lg bg-[#24432B] text-[#FAF8F3] text-sm"
            >
              <RefreshCw className={`w-4 h-4 ${busy ? 'animate-spin' : ''}`} />
            </button>
          </div>
        </div>
      </header>

      <main className="max-w-7xl mx-auto px-4 py-6 space-y-6">
        <section className="grid grid-cols-2 md:grid-cols-4 gap-3">
          <div className="p-4 rounded-2xl bg-gradient-to-br from-[#1E3823] to-[#24432B] text-[#FAF8F3]">
            <div className="text-xs uppercase tracking-wider text-[#CADFA4]">Latest Status</div>
            <div className="text-2xl font-bold mt-1">{latest?.status ?? 'NOT RUN'}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
            <div className="text-xs uppercase tracking-wider text-stone-500">Scenarios Checked</div>
            <div className="text-2xl font-bold mt-1">{latest?.scenario_count ?? 0}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-emerald-200 dark:border-emerald-900">
            <div className="text-xs uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Leak Count</div>
            <div className="text-2xl font-bold mt-1">{latest?.leak_count ?? 0}</div>
          </div>
          <div className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
            <div className="text-xs uppercase tracking-wider text-stone-500">Conflict Mismatches</div>
            <div className="text-2xl font-bold mt-1">{latest?.conflict_mismatch_count ?? 0}</div>
          </div>
        </section>

        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <ShieldCheck className="w-4 h-4 text-[#1E3823] dark:text-[#CADFA4]" />
            Verification Runs ({data.runs.length})
          </h2>
          {data.runs.length === 0 ? (
            <p className="text-xs text-stone-500">No verification runs yet. Click &ldquo;Run Isolation Verification&rdquo;.</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-xs text-left">
                <thead>
                  <tr className="border-b border-stone-200 dark:border-stone-700 text-stone-500">
                    <th className="py-2 pr-3">Run Key</th>
                    <th className="py-2 pr-3">Status</th>
                    <th className="py-2 pr-3">Scenarios</th>
                    <th className="py-2 pr-3">Leaks</th>
                    <th className="py-2">Mismatches</th>
                  </tr>
                </thead>
                <tbody>
                  {data.runs.map((r) => (
                    <tr key={r.id} className="border-b border-stone-100 dark:border-stone-800/60">
                      <td className="py-2 pr-3 font-mono">{r.run_key}</td>
                      <td className="py-2 pr-3 font-bold">{r.status}</td>
                      <td className="py-2 pr-3">{r.scenario_count}</td>
                      <td className="py-2 pr-3">{r.leak_count}</td>
                      <td className="py-2">{r.conflict_mismatch_count}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>

        <section className="p-4 rounded-2xl bg-[#F9F6F1] dark:bg-[#171F16] border border-stone-200 dark:border-stone-800">
          <h2 className="text-sm font-bold mb-3 flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 text-[#1E3823] dark:text-[#CADFA4]" />
            Scenario Audits (Append-Only)
          </h2>
          {data.audits.length === 0 ? (
            <p className="text-xs text-stone-500">No scenario audits recorded yet.</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-xs text-left">
                <thead>
                  <tr className="border-b border-stone-200 dark:border-stone-700 text-stone-500">
                    <th className="py-2 pr-3">Scenario</th>
                    <th className="py-2 pr-3">Expected</th>
                    <th className="py-2 pr-3">Observed</th>
                    <th className="py-2">Invariant</th>
                  </tr>
                </thead>
                <tbody>
                  {data.audits.slice(0, 12).map((a) => (
                    <tr key={a.id} className="border-b border-stone-100 dark:border-stone-800/60">
                      <td className="py-2 pr-3 font-semibold">{a.scenario_code}</td>
                      <td className="py-2 pr-3">{a.expected_code}</td>
                      <td className="py-2 pr-3">{a.observed_code}</td>
                      <td className="py-2 font-bold">{a.invariant_status}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>
      </main>
    </div>
  );
}
