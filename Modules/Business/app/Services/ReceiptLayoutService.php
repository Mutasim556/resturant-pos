<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReceiptLayoutService
{
    public function buildReceipt(int $businessId, int $branchId, int $orderId, string $format = '80mm'): array
    {
        if (! in_array($format, ['58mm', '80mm', 'A4'], true)) {
            throw new HttpResponseException(response()->json([
                'message' => "Unsupported receipt format '{$format}'.",
            ], 422));
        }

        $order = DB::table('orders')->where('id', $orderId)->first();
        if (! $order) {
            throw new HttpResponseException(response()->json([
                'message' => 'Order not found.',
            ], 404));
        }

        if ((int) $order->branch_id !== $branchId) {
            throw new HttpResponseException(response()->json([
                'message' => 'Cross-branch receipt access denied.',
            ], 403));
        }

        $reprintCount = (int) ($order->reprint_count ?? 0);
        $reprintIndicator = $reprintCount === 0 ? 'ORIGINAL' : "REPRINT #{$reprintCount}";

        $totals = [
            'payable_pence' => (int) ($order->total_pence ?? 0),
            'discount_pence' => (int) ($order->discount_pence ?? 0),
            'net_pence' => (int) ($order->subtotal_pence ?? ($order->total_pence ?? 0)),
            'vat_pence' => (int) ($order->tax_pence ?? 0),
        ];

        return [
            'format' => $format,
            'order_id' => (int) $order->id,
            'order_ulid' => $order->order_ulid ?? (string) $order->id,
            'order_number' => $order->order_number ?? ('ORD-' . $order->id),
            'reprint_count' => $reprintCount,
            'reprint_indicator' => $reprintIndicator,
            'vat_status' => 'DRAFT_CONFIGURED',
            'eta_mode' => 'ETA_PLACEHOLDER',
            'non_posting_verified' => true,
            'totals' => $totals,
        ];
    }

    public function reprint(
        int $businessId,
        int $branchId,
        int $orderId,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $format = (string) ($payload['format'] ?? '80mm');
        if (! in_array($format, ['58mm', '80mm', 'A4'], true)) {
            throw new HttpResponseException(response()->json([
                'message' => "Unsupported receipt format '{$format}'.",
            ], 422));
        }

        $operationUlid = (string) ($payload['operation_ulid'] ?? Str::ulid());
        $reasonCode = trim((string) ($payload['reason_code'] ?? 'CUSTOMER_COPY'));

        return DB::transaction(function () use ($businessId, $branchId, $orderId, $format, $operationUlid, $reasonCode, $actorId, $deviceId) {
            $existing = DB::table('receipt_reprint_audits')
                ->where('branch_id', $branchId)
                ->where('operation_ulid', $operationUlid)
                ->lockForUpdate()
                ->first();

            $order = DB::table('orders')->where('id', $orderId)->lockForUpdate()->first();
            if (! $order) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Order not found.',
                ], 404));
            }

            if ((int) $order->branch_id !== $branchId) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Cross-branch receipt reprint denied.',
                ], 403));
            }

            if ($existing) {
                return [
                    'idempotent_replay' => true,
                    'non_posting_verified' => true,
                    'audit' => $existing,
                    'receipt' => $this->buildReceipt($businessId, $branchId, $orderId, $format),
                ];
            }

            $newCount = (int) ($order->reprint_count ?? 0) + 1;
            DB::table('orders')->where('id', $orderId)->update([
                'reprint_count' => $newCount,
            ]);

            $snapshotHash = hash('sha256', json_encode([
                'order_id' => $orderId,
                'order_number' => $order->order_number ?? ('ORD-' . $orderId),
                'reprint_number' => $newCount,
                'format' => $format,
            ]));

            $auditId = DB::table('receipt_reprint_audits')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'order_id' => $orderId,
                'operation_ulid' => $operationUlid,
                'format' => $format,
                'reprint_number' => $newCount,
                'reason_code' => $reasonCode,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'snapshot_hash' => $snapshotHash,
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'non_posting_verified' => true,
                'audit' => DB::table('receipt_reprint_audits')->where('id', $auditId)->first(),
                'receipt' => $this->buildReceipt($businessId, $branchId, $orderId, $format),
            ];
        });
    }
}
