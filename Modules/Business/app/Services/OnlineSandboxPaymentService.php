<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OnlineSandboxPaymentService
{
    public function signPayload(array $payload): string
    {
        return hash_hmac('sha256', json_encode($payload), (string) config('app.key', 'dev-sandbox-secret'));
    }

    public function initiateIntent(string $branchSlug, string $orderUlid, array $payload = []): array
    {
        $branch = app(StorefrontCatalogService::class)->resolveBranch($branchSlug);
        if (! $branch) {
            return ['status_code' => 404, 'error' => 'BRANCH_NOT_FOUND'];
        }

        $branchId = (int) $branch['id'];
        $order = DB::table('online_order_submissions')
            ->where('branch_id', $branchId)
            ->where('order_ulid', $orderUlid)
            ->first();

        if (! $order) {
            return ['status_code' => 404, 'error' => 'ORDER_NOT_FOUND'];
        }

        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('online_payment_intents')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'intent' => $existing,
            ];
        }

        $now = now();
        // Always use authoritative server-side total_payable_pence; ignore any client amount_pence
        $amountPence = (int) $order->total_payable_pence;
        $providerRef = 'sbx_' . strtoupper(substr((string) Str::ulid(), -8));

        $intentId = DB::table('online_payment_intents')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => 1,
            'branch_id' => $branchId,
            'order_ulid' => $orderUlid,
            'provider' => 'MOCK_SANDBOX',
            'provider_ref' => $providerRef,
            'amount_pence' => $amountPence,
            'currency' => 'GBP',
            'status' => 'INITIATED',
            'payment_version' => 1,
            'operation_ulid' => $operationUlid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('online_payment_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => 1,
            'branch_id' => $branchId,
            'payment_intent_id' => $intentId,
            'event_type' => 'INTENT_INITIATED',
            'from_status' => null,
            'to_status' => 'INITIATED',
            'metadata_json' => json_encode(['amount_pence' => $amountPence, 'sandbox_only' => true]),
            'created_at' => $now,
        ]);

        return [
            'status_code' => 201,
            'idempotent_replay' => false,
            'intent' => DB::table('online_payment_intents')->where('id', $intentId)->first(),
        ];
    }

    public function handleWebhook(array $payload, ?string $signature): array
    {
        $branchId = (int) ($payload['branch_id'] ?? 1);
        $eventId = trim((string) ($payload['webhook_event_id'] ?? '')) ?: ('evt_' . Str::ulid());
        $payloadHash = hash('sha256', json_encode($payload));
        $expectedSig = $this->signPayload($payload);
        $now = now();

        if (! $signature || ! hash_equals($expectedSig, $signature)) {
            DB::table('online_payment_webhooks')->insertOrIgnore([
                'ulid' => (string) Str::ulid(),
                'business_id' => 1,
                'branch_id' => $branchId,
                'webhook_event_id' => $eventId,
                'signature_valid' => false,
                'payload_hash' => $payloadHash,
                'processing_status' => 'REJECTED_SIGNATURE',
                'created_at' => $now,
            ]);

            DB::table('online_payment_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => 1,
                'branch_id' => $branchId,
                'payment_intent_id' => null,
                'event_type' => 'WEBHOOK_REJECTED_SIGNATURE',
                'from_status' => null,
                'to_status' => null,
                'metadata_json' => json_encode(['webhook_event_id' => $eventId]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 401,
                'error' => 'INVALID_WEBHOOK_SIGNATURE',
            ];
        }

        $existingWebhook = DB::table('online_payment_webhooks')
            ->where('branch_id', $branchId)
            ->where('webhook_event_id', $eventId)
            ->first();

        if ($existingWebhook) {
            return [
                'status_code' => 200,
                'processing_status' => 'DUPLICATE_IGNORED',
                'idempotent_replay' => true,
            ];
        }

        $orderUlid = (string) ($payload['order_ulid'] ?? '');
        $targetStatus = strtoupper((string) ($payload['status'] ?? 'SANDBOX_PAID'));
        if (! in_array($targetStatus, ['PENDING', 'SANDBOX_PAID', 'FAILED', 'EXPIRED'], true)) {
            return ['status_code' => 422, 'error' => 'INVALID_PAYMENT_STATUS'];
        }

        return DB::transaction(function () use ($branchId, $eventId, $payloadHash, $orderUlid, $targetStatus, $now) {
            DB::table('online_payment_webhooks')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => 1,
                'branch_id' => $branchId,
                'webhook_event_id' => $eventId,
                'signature_valid' => true,
                'payload_hash' => $payloadHash,
                'processing_status' => 'PROCESSED',
                'created_at' => $now,
            ]);

            $intent = DB::table('online_payment_intents')
                ->where('branch_id', $branchId)
                ->where('order_ulid', $orderUlid)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $intent) {
                return ['status_code' => 404, 'error' => 'PAYMENT_INTENT_NOT_FOUND'];
            }

            $newVer = ((int) $intent->payment_version) + 1;
            DB::table('online_payment_intents')->where('id', $intent->id)->update([
                'status' => $targetStatus,
                'payment_version' => $newVer,
                'confirmed_at' => $targetStatus === 'SANDBOX_PAID' ? $now : $intent->confirmed_at,
                'updated_at' => $now,
            ]);

            if ($targetStatus === 'SANDBOX_PAID') {
                DB::table('online_order_submissions')
                    ->where('branch_id', $branchId)
                    ->where('order_ulid', $orderUlid)
                    ->update(['status' => 'SANDBOX_PAID']);
            }

            DB::table('online_payment_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => 1,
                'branch_id' => $branchId,
                'payment_intent_id' => $intent->id,
                'event_type' => 'WEBHOOK_' . $targetStatus,
                'from_status' => $intent->status,
                'to_status' => $targetStatus,
                'metadata_json' => json_encode([
                    'webhook_event_id' => $eventId,
                    'notification_status' => $targetStatus === 'SANDBOX_PAID' ? 'QUEUED_DEV_STUB' : null,
                ]),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 200,
                'processing_status' => 'PROCESSED',
                'intent' => DB::table('online_payment_intents')->where('id', $intent->id)->first(),
            ];
        });
    }

    public function getConfirmation(string $branchSlug, string $orderUlid): ?array
    {
        $branch = app(StorefrontCatalogService::class)->resolveBranch($branchSlug);
        if (! $branch) {
            return null;
        }

        $branchId = (int) $branch['id'];
        $order = DB::table('online_order_submissions')
            ->where('branch_id', $branchId)
            ->where('order_ulid', $orderUlid)
            ->first();

        if (! $order) {
            return null;
        }

        $intent = DB::table('online_payment_intents')
            ->where('branch_id', $branchId)
            ->where('order_ulid', $orderUlid)
            ->orderByDesc('id')
            ->first();

        $status = $intent?->status ?? 'INITIATED';
        $displayState = match ($status) {
            'SANDBOX_PAID' => 'SANDBOX_PAID',
            'PENDING' => 'PENDING_VERIFICATION',
            'FAILED' => 'FAILED',
            default => 'INITIATED',
        };

        return [
            'branch' => $branch,
            'order' => json_decode($order->response_json, true),
            'intent' => $intent,
            'confirmation_status' => $displayState,
            'pickup_code' => 'PKP-' . strtoupper(substr($orderUlid, -4)),
            'eta_range' => '15–25 min',
            'calibration_status' => 'ILLUSTRATIVE_UNVERIFIED',
            'notification_status' => $status === 'SANDBOX_PAID' ? 'QUEUED_DEV_STUB' : 'NOT_SENT',
            'non_posting_receipt' => true,
        ];
    }
}
