<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OfflineCashFallbackService
{
    public function getQueueAndAllowance(int $businessId, int $branchId, string $deviceId = 'REG-01'): array
    {
        $allowance = DB::table('offline_cash_allowances')
            ->where('branch_id', $branchId)
            ->where('device_id', $deviceId)
            ->first();

        if (! $allowance) {
            $id = DB::table('offline_cash_allowances')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'device_id' => $deviceId,
                'max_allowance_pence' => 25000,
                'used_pence' => 0,
                'expires_at' => now()->addDays(7),
                'revoked_at' => null,
                'policy_version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $allowance = DB::table('offline_cash_allowances')->where('id', $id)->first();
        }

        $journals = DB::table('offline_cash_journals')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $audits = DB::table('offline_cash_journal_audits')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $remainingPence = max(0, (int) $allowance->max_allowance_pence - (int) $allowance->used_pence);

        return [
            'allowance' => [
                'ulid' => $allowance->ulid,
                'device_id' => $allowance->device_id,
                'max_allowance_pence' => (int) $allowance->max_allowance_pence,
                'used_pence' => (int) $allowance->used_pence,
                'remaining_pence' => $remainingPence,
                'revoked' => $allowance->revoked_at !== null,
                'policy_version' => (int) $allowance->policy_version,
            ],
            'journals' => $journals,
            'audits' => $audits,
        ];
    }

    public function recordJournal(
        int $businessId,
        int $branchId,
        string $deviceId,
        array $payload,
        ?int $actorId = null
    ): array {
        $journalUlid = (string) ($payload['journal_ulid'] ?? Str::ulid());

        if (array_key_exists('storage_healthy', $payload) && ! $payload['storage_healthy']) {
            DB::table('offline_cash_journal_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'journal_ulid' => $journalUlid,
                'event_type' => 'PERSISTENCE_UNSAFE_BLOCKED',
                'reason_code' => 'STORAGE_HEALTH_FAILED',
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['offline_cash_enabled' => false]),
                'created_at' => now(),
            ]);

            throw new HttpResponseException(response()->json([
                'code' => 'PERSISTENCE_UNSAFE_BLOCKED',
                'offline_cash_enabled' => false,
                'message' => 'Local durable persistence is unsafe or unavailable; offline cash sale blocked.',
            ], 422));
        }

        $payablePence = (int) ($payload['payable_pence'] ?? 0);
        $tenderedPence = (int) ($payload['tendered_pence'] ?? 0);

        if ($payablePence <= 0 || $tenderedPence < $payablePence) {
            throw new HttpResponseException(response()->json([
                'code' => 'INSUFFICIENT_TENDER',
                'message' => 'Tendered amount must be greater than or equal to payable amount.',
            ], 422));
        }

        $changePence = $tenderedPence - $payablePence;
        $checkoutKey = (string) ($payload['checkout_key'] ?? ('offchk-' . $journalUlid));
        $orderNumber = (string) ($payload['order_number'] ?? ('ORD-OFF-' . substr($journalUlid, -6)));

        return DB::transaction(function () use (
            $businessId,
            $branchId,
            $deviceId,
            $journalUlid,
            $checkoutKey,
            $orderNumber,
            $payablePence,
            $tenderedPence,
            $changePence,
            $payload,
            $actorId
        ) {
            $existing = DB::table('offline_cash_journals')
                ->where('branch_id', $branchId)
                ->where('journal_ulid', $journalUlid)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [
                    'idempotent_replay' => true,
                    'journal' => $existing,
                ];
            }

            $allowance = DB::table('offline_cash_allowances')
                ->where('branch_id', $branchId)
                ->where('device_id', $deviceId)
                ->lockForUpdate()
                ->first();

            if (! $allowance) {
                $allowanceId = DB::table('offline_cash_allowances')->insertGetId([
                    'ulid' => (string) Str::ulid(),
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'device_id' => $deviceId,
                    'max_allowance_pence' => 25000,
                    'used_pence' => 0,
                    'expires_at' => now()->addDays(7),
                    'revoked_at' => null,
                    'policy_version' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $allowance = DB::table('offline_cash_allowances')->where('id', $allowanceId)->first();
            }

            if ($allowance->revoked_at !== null) {
                throw new HttpResponseException(response()->json([
                    'code' => 'DEVICE_REVOKED',
                    'message' => 'Device offline cash allowance has been revoked.',
                ], 403));
            }

            if (((int) $allowance->used_pence + $payablePence) > (int) $allowance->max_allowance_pence) {
                throw new HttpResponseException(response()->json([
                    'code' => 'ALLOWANCE_EXCEEDED',
                    'message' => 'Offline cash allowance exceeded for this terminal.',
                ], 422));
            }

            DB::table('offline_cash_allowances')
                ->where('id', $allowance->id)
                ->update([
                    'used_pence' => (int) $allowance->used_pence + $payablePence,
                    'updated_at' => now(),
                ]);

            $journalId = DB::table('offline_cash_journals')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'device_id' => $deviceId,
                'journal_ulid' => $journalUlid,
                'checkout_key' => $checkoutKey,
                'order_id' => $payload['order_id'] ?? null,
                'order_number' => $orderNumber,
                'payable_pence' => $payablePence,
                'tendered_pence' => $tenderedPence,
                'change_pence' => $changePence,
                'kitchen_handoff_mode' => 'MANUAL_OFFLINE_TICKET',
                'status' => 'PENDING_RECONCILIATION',
                'reconciled_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('offline_cash_journal_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'journal_ulid' => $journalUlid,
                'event_type' => 'JOURNAL_RECORDED',
                'reason_code' => 'ISOLATED_NO_SHARED_LEASE',
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode([
                    'payable_pence' => $payablePence,
                    'tendered_pence' => $tenderedPence,
                    'change_pence' => $changePence,
                    'order_number' => $orderNumber,
                ]),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'journal' => DB::table('offline_cash_journals')->where('id', $journalId)->first(),
            ];
        });
    }

    public function reconcileJournal(
        int $businessId,
        int $branchId,
        string $journalIdentifier,
        ?int $actorId = null
    ): array {
        return DB::transaction(function () use ($businessId, $branchId, $journalIdentifier, $actorId) {
            $query = DB::table('offline_cash_journals');
            if (is_numeric($journalIdentifier)) {
                $query->where('id', (int) $journalIdentifier);
            } else {
                $query->where('journal_ulid', $journalIdentifier);
            }

            $journal = $query->lockForUpdate()->first();
            if (! $journal) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Offline cash journal entry not found.',
                ], 404));
            }

            if ((int) $journal->business_id !== $businessId || (int) $journal->branch_id !== $branchId) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Cross-branch offline cash journal access denied.',
                ], 403));
            }

            if ((string) $journal->status === 'RECONCILED') {
                return [
                    'already_reconciled' => true,
                    'added_shift_cash_pence' => 0,
                    'journal' => $journal,
                ];
            }

            DB::table('offline_cash_journals')
                ->where('id', $journal->id)
                ->update([
                    'status' => 'RECONCILED',
                    'reconciled_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('offline_cash_journal_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'journal_ulid' => $journal->journal_ulid,
                'event_type' => 'JOURNAL_RECONCILED',
                'reason_code' => 'RECONCILED_ONCE',
                'actor_id' => $actorId,
                'device_id' => $journal->device_id,
                'metadata_json' => json_encode([
                    'payable_pence' => (int) $journal->payable_pence,
                    'checkout_key' => $journal->checkout_key,
                ]),
                'created_at' => now(),
            ]);

            return [
                'already_reconciled' => false,
                'added_shift_cash_pence' => (int) $journal->payable_pence,
                'journal' => DB::table('offline_cash_journals')->where('id', $journal->id)->first(),
            ];
        });
    }
}
