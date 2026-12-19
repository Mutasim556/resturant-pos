<?php

namespace Modules\Business\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Business\Models\SyncOutboxEvent;

class OutboxRecoveryService
{
    /**
     * Atomically claim a bounded batch of eligible pending/retry-scheduled events.
     *
     * @return Collection<int, SyncOutboxEvent>
     */
    public function claimBatch(string $workerId, int $limit = 10, int $leaseSeconds = 60): Collection
    {
        return DB::transaction(function () use ($workerId, $limit, $leaseSeconds): Collection {
            $now = now('UTC');
            $claimToken = (string) Str::uuid();
            $leaseExpiresAt = $now->copy()->addSeconds($leaseSeconds);

            $events = SyncOutboxEvent::query()
                ->whereIn('status', [SyncOutboxEvent::STATUS_PENDING, SyncOutboxEvent::STATUS_RETRY_SCHEDULED])
                ->where(function ($q) use ($now): void {
                    $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', $now);
                })
                ->orderBy('id')
                ->limit($limit)
                ->lock('for update skip locked')
                ->get();

            if ($events->isEmpty()) {
                return $events;
            }

            $ids = $events->pluck('id')->all();

            SyncOutboxEvent::query()
                ->whereIn('id', $ids)
                ->update([
                    'status' => SyncOutboxEvent::STATUS_CLAIMED,
                    'claimed_by' => $workerId,
                    'claimed_at' => $now,
                    'lease_expires_at' => $leaseExpiresAt,
                    'claim_token' => $claimToken,
                    'last_attempt_at' => $now,
                    'attempt_count' => DB::raw('attempt_count + 1'),
                    'updated_at' => $now,
                ]);

            return SyncOutboxEvent::query()->whereIn('id', $ids)->get();
        });
    }

    /**
     * Recover expired claims back to RETRY_SCHEDULED without mutating event_id or payload.
     */
    public function recoverExpiredClaims(): int
    {
        return DB::transaction(function (): int {
            $now = now('UTC');

            return SyncOutboxEvent::query()
                ->where('status', SyncOutboxEvent::STATUS_CLAIMED)
                ->where('lease_expires_at', '<=', $now)
                ->update([
                    'status' => SyncOutboxEvent::STATUS_RETRY_SCHEDULED,
                    'claimed_by' => null,
                    'claimed_at' => null,
                    'lease_expires_at' => null,
                    'claim_token' => null,
                    'next_attempt_at' => $now,
                    'updated_at' => $now,
                ]);
        });
    }

    /**
     * Fenced state transition: only succeeds if the caller still holds the active claim_token.
     */
    public function markAcknowledgedWithFence(int $outboxId, string $claimToken): bool
    {
        $now = now('UTC');

        $updated = SyncOutboxEvent::query()
            ->where('id', $outboxId)
            ->where('status', SyncOutboxEvent::STATUS_CLAIMED)
            ->where('claim_token', $claimToken)
            ->update([
                'status' => SyncOutboxEvent::STATUS_ACKNOWLEDGED,
                'acknowledged_at' => $now,
                'updated_at' => $now,
            ]);

        return $updated === 1;
    }

    /**
     * Quarantine an event that failed integrity or permanent validation checks.
     */
    public function quarantine(int $outboxId, string $errorCode, string $errorSummary): void
    {
        SyncOutboxEvent::query()
            ->where('id', $outboxId)
            ->update([
                'status' => SyncOutboxEvent::STATUS_QUARANTINED,
                'last_error_code' => $errorCode,
                'last_error_summary' => Str::limit($errorSummary, 495),
                'claimed_by' => null,
                'lease_expires_at' => null,
                'claim_token' => null,
                'updated_at' => now('UTC'),
            ]);
    }
}
