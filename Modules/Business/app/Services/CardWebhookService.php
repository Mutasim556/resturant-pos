<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CardWebhookService
{
    public function handleWebhook(
        int $businessId,
        int $branchId,
        string $providerCode,
        string $eventId,
        string $signature,
        string $rawPayload,
        ?int $paymentAttemptId = null,
        ?string $signingSecret = null
    ): array {
        $secret = $signingSecret ?? (string) config('app.key', 'sandbox-webhook-secret');
        $expectedSignature = hash_hmac('sha256', $rawPayload, $secret);
        $payloadHash = hash('sha256', $rawPayload);

        if ($signature === '' || ! hash_equals($expectedSignature, $signature)) {
            DB::table('card_integration_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'payment_attempt_id' => $paymentAttemptId,
                'event_type' => 'WEBHOOK_SIG_INVALID',
                'from_status' => null,
                'to_status' => 'REJECTED_SIG',
                'provider_ref_masked' => null,
                'actor_id' => null,
                'device_id' => null,
                'metadata_json' => json_encode([
                    'provider_code' => $providerCode,
                    'event_id' => $eventId,
                    'payload_hash' => $payloadHash,
                ]),
                'created_at' => now(),
            ]);

            throw new HttpResponseException(response()->json([
                'code' => 'WEBHOOK_SIG_INVALID',
                'message' => 'Invalid webhook signature.',
            ], 401));
        }

        return DB::transaction(function () use ($businessId, $branchId, $providerCode, $eventId, $paymentAttemptId, $payloadHash) {
            $existing = DB::table('card_webhook_events')
                ->where('provider_code', $providerCode)
                ->where('event_id', $eventId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                DB::table('card_integration_audits')->insert([
                    'ulid' => (string) Str::ulid(),
                    'payment_attempt_id' => $paymentAttemptId,
                    'event_type' => 'WEBHOOK_DUPLICATE',
                    'from_status' => $existing->status,
                    'to_status' => 'DUPLICATE_SKIPPED',
                    'provider_ref_masked' => null,
                    'actor_id' => null,
                    'device_id' => null,
                    'metadata_json' => json_encode([
                        'provider_code' => $providerCode,
                        'event_id' => $eventId,
                    ]),
                    'created_at' => now(),
                ]);

                return [
                    'status' => 'DUPLICATE_SKIPPED',
                    'duplicate' => true,
                    'event_id' => $eventId,
                ];
            }

            DB::table('card_webhook_events')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'provider_code' => $providerCode,
                'event_id' => $eventId,
                'signature_valid' => true,
                'payment_attempt_id' => $paymentAttemptId,
                'status' => 'APPLIED',
                'payload_hash' => $payloadHash,
                'received_at' => now(),
            ]);

            DB::table('card_integration_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'payment_attempt_id' => $paymentAttemptId,
                'event_type' => 'WEBHOOK_APPLIED',
                'from_status' => null,
                'to_status' => 'APPLIED',
                'provider_ref_masked' => null,
                'actor_id' => null,
                'device_id' => null,
                'metadata_json' => json_encode([
                    'provider_code' => $providerCode,
                    'event_id' => $eventId,
                ]),
                'created_at' => now(),
            ]);

            return [
                'status' => 'APPLIED',
                'duplicate' => false,
                'event_id' => $eventId,
            ];
        });
    }
}
