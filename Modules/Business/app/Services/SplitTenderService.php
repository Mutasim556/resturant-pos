<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SplitTenderService
{
    public function getSplitTenders(int $businessId, int $branchId, int $orderId, int $payablePence = 0): array
    {
        $allocations = DB::table('order_payment_allocations')
            ->where('branch_id', $branchId)
            ->where('order_id', $orderId)
            ->orderBy('id')
            ->get();

        $settledSum = (int) $allocations
            ->where('status', 'SETTLED_DEV')
            ->sum('allocated_pence');

        $paymentStatus = ($payablePence > 0 && $settledSum === $payablePence)
            ? 'SETTLED_DEV'
            : 'PARTIAL_UNPAID';

        $audits = DB::table('split_tender_audits')
            ->where('order_id', $orderId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'order_id' => $orderId,
            'payable_pence' => $payablePence,
            'settled_sum_pence' => $settledSum,
            'remaining_pence' => max(0, $payablePence - $settledSum),
            'payment_status' => $paymentStatus,
            'allocations' => $allocations,
            'audits' => $audits,
        ];
    }

    public function addLeg(
        int $businessId,
        int $branchId,
        int $orderId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $operationUlid = (string) ($payload['operation_ulid'] ?? Str::ulid());
        $tenderCode = strtoupper(trim((string) ($payload['tender_code'] ?? 'CASH')));
        $allocatedPence = (int) ($payload['allocated_pence'] ?? 0);
        $tenderedPence = (int) ($payload['tendered_pence'] ?? $allocatedPence);
        $payablePence = (int) ($payload['payable_pence'] ?? 0);
        $status = strtoupper(trim((string) ($payload['status'] ?? 'SETTLED_DEV')));

        if ($allocatedPence <= 0 || $payablePence <= 0) {
            throw new HttpResponseException(response()->json([
                'message' => 'allocated_pence and payable_pence must be positive.',
            ], 422));
        }

        $changePence = $tenderCode === 'CASH'
            ? max(0, $tenderedPence - $allocatedPence)
            : 0;

        return DB::transaction(function () use (
            $businessId,
            $branchId,
            $orderId,
            $operationUlid,
            $tenderCode,
            $allocatedPence,
            $tenderedPence,
            $changePence,
            $payablePence,
            $status,
            $payload,
            $actorId,
            $deviceId
        ) {
            $existing = DB::table('order_payment_allocations')
                ->where('branch_id', $branchId)
                ->where('operation_ulid', $operationUlid)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $state = $this->getSplitTenders($businessId, $branchId, $orderId, $payablePence);
                return array_merge($state, ['idempotent_replay' => true, 'leg' => $existing]);
            }

            $currentSettled = (int) DB::table('order_payment_allocations')
                ->where('branch_id', $branchId)
                ->where('order_id', $orderId)
                ->where('status', 'SETTLED_DEV')
                ->lockForUpdate()
                ->sum('allocated_pence');

            if ($status === 'SETTLED_DEV' && ($currentSettled + $allocatedPence) > $payablePence) {
                throw new HttpResponseException(response()->json([
                    'code' => 'TENDER_SUM_MISMATCH',
                    'message' => 'Allocated tender sum exceeds payable_pence.',
                ], 422));
            }

            $legId = DB::table('order_payment_allocations')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'order_id' => $orderId,
                'payment_attempt_id' => $payload['payment_attempt_id'] ?? null,
                'tender_code' => $tenderCode,
                'allocated_pence' => $allocatedPence,
                'tendered_pence' => $tenderedPence,
                'change_pence' => $changePence,
                'status' => $status,
                'operation_ulid' => $operationUlid,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $newSettled = $status === 'SETTLED_DEV' ? ($currentSettled + $allocatedPence) : $currentSettled;

            DB::table('split_tender_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'order_id' => $orderId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'LEG_ADDED_' . $status,
                'settled_sum_pence' => $newSettled,
                'payable_pence' => $payablePence,
                'change_pence' => $changePence,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode([
                    'tender_code' => $tenderCode,
                    'allocated_pence' => $allocatedPence,
                ]),
                'created_at' => now(),
            ]);

            $state = $this->getSplitTenders($businessId, $branchId, $orderId, $payablePence);
            return array_merge($state, [
                'idempotent_replay' => false,
                'leg' => DB::table('order_payment_allocations')->where('id', $legId)->first(),
            ]);
        });
    }

    public function retryLeg(
        int $businessId,
        int $branchId,
        int $orderId,
        string $legIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $failedLeg = DB::table('order_payment_allocations')
            ->where('branch_id', $branchId)
            ->where('order_id', $orderId)
            ->where(function ($q) use ($legIdentifier) {
                if (is_numeric($legIdentifier)) {
                    $q->where('id', (int) $legIdentifier);
                } else {
                    $q->where('ulid', $legIdentifier);
                }
            })
            ->first();

        if (! $failedLeg) {
            throw new HttpResponseException(response()->json([
                'message' => 'Split tender leg not found.',
            ], 404));
        }

        return $this->addLeg($businessId, $branchId, $orderId, [
            'operation_ulid' => $payload['operation_ulid'] ?? ('retry-' . Str::ulid()),
            'tender_code' => $failedLeg->tender_code,
            'allocated_pence' => (int) $failedLeg->allocated_pence,
            'tendered_pence' => (int) ($payload['tendered_pence'] ?? $failedLeg->allocated_pence),
            'payable_pence' => (int) ($payload['payable_pence'] ?? $failedLeg->allocated_pence),
            'status' => 'SETTLED_DEV',
        ], $actorId, $deviceId);
    }

    public function finalize(
        int $businessId,
        int $branchId,
        int $orderId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $payablePence = (int) ($payload['payable_pence'] ?? 0);
        $state = $this->getSplitTenders($businessId, $branchId, $orderId, $payablePence);

        if ($state['settled_sum_pence'] !== $payablePence) {
            throw new HttpResponseException(response()->json([
                'code' => 'TENDER_SUM_MISMATCH',
                'message' => 'Cannot finalize: settled tender sum does not equal payable_pence.',
                'settled_sum_pence' => $state['settled_sum_pence'],
                'payable_pence' => $payablePence,
            ], 422));
        }

        DB::table('split_tender_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'order_id' => $orderId,
            'operation_ulid' => $payload['operation_ulid'] ?? ('fin-' . Str::ulid()),
            'event_type' => 'SPLIT_FINALIZED',
            'settled_sum_pence' => $state['settled_sum_pence'],
            'payable_pence' => $payablePence,
            'change_pence' => 0,
            'actor_id' => $actorId,
            'device_id' => $deviceId,
            'metadata_json' => json_encode(['outbox_event' => 'order.payment_settled.v1']),
            'created_at' => now(),
        ]);

        return array_merge($state, [
            'outbox_event' => 'order.payment_settled.v1',
            'outbox_status' => 'OUTBOX_PENDING',
        ]);
    }
}
