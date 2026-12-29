<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RefundService
{
    public function getRefunds(int $businessId, int $branchId, int $orderId, int $settledOrderPence = 0): array
    {
        $refunds = DB::table('order_refunds')
            ->where('branch_id', $branchId)
            ->where('order_id', $orderId)
            ->orderBy('id')
            ->get();

        $refundedPence = (int) $refunds->sum('amount_pence');
        $remaining = max(0, $settledOrderPence - $refundedPence);

        $audits = DB::table('order_refund_audits')
            ->where('order_id', $orderId)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'order_id' => $orderId,
            'settled_order_pence' => $settledOrderPence,
            'refunded_pence' => $refundedPence,
            'remaining_refundable_pence' => $remaining,
            'refunds' => $refunds,
            'audits' => $audits,
        ];
    }

    public function recordRefund(
        int $businessId,
        int $branchId,
        int $orderId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $supervisorId = $payload['supervisor_id'] ?? null;
        if (empty($supervisorId)) {
            throw new HttpResponseException(response()->json([
                'code' => 'SUPERVISOR_REQUIRED',
                'message' => 'Supervisor authorisation is required for refunds, voids, and chargebacks.',
            ], 403));
        }

        $reasonCode = trim((string) ($payload['reason_code'] ?? ''));
        $reasonNote = trim((string) ($payload['reason_note'] ?? ''));
        if ($reasonCode === '' || $reasonNote === '') {
            throw new HttpResponseException(response()->json([
                'code' => 'REASON_REQUIRED',
                'message' => 'Both reason_code and reason_note are required.',
            ], 422));
        }

        $refundKey = (string) ($payload['refund_key'] ?? ('ref-' . Str::ulid()));
        $refundType = strtoupper(trim((string) ($payload['refund_type'] ?? 'PARTIAL_REFUND')));
        $amountPence = (int) ($payload['amount_pence'] ?? 0);
        $settledOrderPence = (int) ($payload['settled_order_pence'] ?? 0);

        if ($amountPence <= 0 || $settledOrderPence <= 0) {
            throw new HttpResponseException(response()->json([
                'message' => 'amount_pence and settled_order_pence must be positive.',
            ], 422));
        }

        return DB::transaction(function () use (
            $businessId,
            $branchId,
            $orderId,
            $refundKey,
            $refundType,
            $amountPence,
            $settledOrderPence,
            $supervisorId,
            $reasonCode,
            $reasonNote,
            $payload,
            $actorId,
            $deviceId
        ) {
            $existing = DB::table('order_refunds')
                ->where('branch_id', $branchId)
                ->where('refund_key', $refundKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $state = $this->getRefunds($businessId, $branchId, $orderId, $settledOrderPence);
                return array_merge($state, [
                    'idempotent_replay' => true,
                    'refund' => $existing,
                ]);
            }

            $priorRefunds = DB::table('order_refunds')
                ->where('branch_id', $branchId)
                ->where('order_id', $orderId)
                ->lockForUpdate()
                ->get();

            $currentVersion = $priorRefunds->count();
            if (isset($payload['expected_refund_version']) && (int) $payload['expected_refund_version'] !== $currentVersion) {
                throw new HttpResponseException(response()->json([
                    'code' => 'REFUND_VERSION_CONFLICT',
                    'message' => 'Stale expected_refund_version.',
                    'current_version' => $currentVersion,
                ], 409));
            }

            $alreadyRefunded = (int) $priorRefunds->sum('amount_pence');
            if (($alreadyRefunded + $amountPence) > $settledOrderPence) {
                throw new HttpResponseException(response()->json([
                    'code' => 'OVER_REFUND_BLOCKED',
                    'message' => 'Requested refund exceeds remaining refundable order balance.',
                    'remaining_refundable_pence' => max(0, $settledOrderPence - $alreadyRefunded),
                ], 422));
            }

            $newVersion = $currentVersion + 1;
            $remainingAfter = $settledOrderPence - ($alreadyRefunded + $amountPence);
            $allocation = $payload['allocation_json'] ?? [['tender_code' => 'CASH', 'amount_pence' => $amountPence]];

            $refundId = DB::table('order_refunds')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'order_id' => $orderId,
                'refund_type' => $refundType,
                'refund_key' => $refundKey,
                'amount_pence' => $amountPence,
                'allocation_json' => json_encode($allocation),
                'status' => 'PENDING_DEV_ACK',
                'provider_ref_masked' => $payload['provider_ref_masked'] ?? null,
                'supervisor_id' => (int) $supervisorId,
                'reason_code' => $reasonCode,
                'reason_note' => $reasonNote,
                'refund_version' => $newVersion,
                'created_at' => now(),
            ]);

            DB::table('order_refund_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'order_refund_id' => $refundId,
                'order_id' => $orderId,
                'refund_key' => $refundKey,
                'event_type' => $refundType === 'CHARGEBACK_RECORD' ? 'CHARGEBACK_RECORD' : 'REFUND_RECORDED',
                'remaining_refundable_pence' => $remainingAfter,
                'actor_id' => $actorId,
                'supervisor_id' => (int) $supervisorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode([
                    'amount_pence' => $amountPence,
                    'outbox_event' => 'order.refund_recorded.v1',
                ]),
                'created_at' => now(),
            ]);

            $state = $this->getRefunds($businessId, $branchId, $orderId, $settledOrderPence);
            return array_merge($state, [
                'idempotent_replay' => false,
                'outbox_event' => 'order.refund_recorded.v1',
                'refund' => DB::table('order_refunds')->where('id', $refundId)->first(),
            ]);
        });
    }

    public function reconcileRefund(
        int $businessId,
        int $branchId,
        int $orderId,
        string $refundIdentifier,
        ?int $actorId = null
    ): array {
        return DB::transaction(function () use ($businessId, $branchId, $orderId, $refundIdentifier, $actorId) {
            $query = DB::table('order_refunds')
                ->where('branch_id', $branchId)
                ->where('order_id', $orderId);

            if (is_numeric($refundIdentifier)) {
                $query->where('id', (int) $refundIdentifier);
            } else {
                $query->where('ulid', $refundIdentifier);
            }

            $refund = $query->lockForUpdate()->first();
            if (! $refund) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Refund record not found.',
                ], 404));
            }

            DB::table('order_refunds')
                ->where('id', $refund->id)
                ->update(['status' => 'RECONCILED_DEV']);

            DB::table('order_refund_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'order_refund_id' => $refund->id,
                'order_id' => $orderId,
                'refund_key' => $refund->refund_key,
                'event_type' => 'REFUND_RECONCILED_DEV',
                'remaining_refundable_pence' => 0,
                'actor_id' => $actorId,
                'supervisor_id' => $refund->supervisor_id,
                'device_id' => null,
                'metadata_json' => json_encode(['status' => 'RECONCILED_DEV']),
                'created_at' => now(),
            ]);

            return [
                'refund' => DB::table('order_refunds')->where('id', $refund->id)->first(),
            ];
        });
    }
}
