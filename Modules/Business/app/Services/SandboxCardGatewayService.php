<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SandboxCardGatewayService
{
    public function authorize(
        int $businessId,
        int $branchId,
        string $attemptIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        if (! empty($payload['live_capture_allowed'])) {
            throw new HttpResponseException(response()->json([
                'code' => 'LIVE_CARD_BLOCKED',
                'message' => 'Live card charges are blocked in isolated development mode.',
            ], 422));
        }

        $idempotencyKey = (string) ($payload['idempotency_key'] ?? ('auth-' . Str::ulid()));
        $providerRef = (string) ($payload['provider_ref_masked'] ?? ('sb_pi_' . substr(md5($attemptIdentifier . $idempotencyKey), 0, 8)));

        return DB::transaction(function () use ($businessId, $branchId, $attemptIdentifier, $payload, $idempotencyKey, $providerRef, $actorId, $deviceId) {
            $attempt = $this->lockAttempt($businessId, $branchId, $attemptIdentifier);

            $existing = DB::table('card_payment_operations')
                ->where('branch_id', $branchId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return [
                    'idempotent_replay' => true,
                    'attempt' => $attempt,
                    'operation' => $existing,
                ];
            }

            $fromStatus = (string) $attempt->status;
            $toStatus = 'AUTHORIZED_SANDBOX';
            $amountPence = (int) ($payload['amount_pence'] ?? $attempt->amount_pence);

            DB::table('payment_attempts')
                ->where('id', $attempt->id)
                ->update([
                    'status' => $toStatus,
                    'updated_at' => now(),
                ]);

            $opId = DB::table('card_payment_operations')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'payment_attempt_id' => $attempt->id,
                'operation_type' => 'AUTHORIZE',
                'idempotency_key' => $idempotencyKey,
                'provider_ref_masked' => $providerRef,
                'amount_pence' => $amountPence,
                'outcome_status' => $toStatus,
                'response_json' => json_encode(['sandbox' => true, 'provider_ref_masked' => $providerRef]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('card_integration_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'payment_attempt_id' => $attempt->id,
                'event_type' => 'CARD_AUTHORIZED_SANDBOX',
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'provider_ref_masked' => $providerRef,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['amount_pence' => $amountPence]),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'attempt' => DB::table('payment_attempts')->where('id', $attempt->id)->first(),
                'operation' => DB::table('card_payment_operations')->where('id', $opId)->first(),
            ];
        });
    }

    public function capture(
        int $businessId,
        int $branchId,
        string $attemptIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        if (! empty($payload['live_capture_allowed'])) {
            throw new HttpResponseException(response()->json([
                'code' => 'LIVE_CARD_BLOCKED',
                'message' => 'Live card capture is blocked in isolated development mode.',
            ], 422));
        }

        $captureKey = (string) ($payload['capture_key'] ?? $payload['idempotency_key'] ?? ('cap-' . Str::ulid()));

        return DB::transaction(function () use ($businessId, $branchId, $attemptIdentifier, $captureKey, $actorId, $deviceId) {
            $attempt = $this->lockAttempt($businessId, $branchId, $attemptIdentifier);

            $existing = DB::table('card_payment_operations')
                ->where('branch_id', $branchId)
                ->where('idempotency_key', $captureKey)
                ->first();

            if ($existing) {
                return [
                    'idempotent_replay' => true,
                    'attempt' => $attempt,
                    'operation' => $existing,
                    'captured_total_pence' => (int) $attempt->amount_pence,
                ];
            }

            if ((string) $attempt->status === 'CAPTURED_SANDBOX') {
                throw new HttpResponseException(response()->json([
                    'code' => 'DOUBLE_CAPTURE_PREVENTED',
                    'message' => 'Payment attempt is already captured; double capture is prohibited.',
                    'captured_total_pence' => (int) $attempt->amount_pence,
                ], 409));
            }

            if ((string) $attempt->status !== 'AUTHORIZED_SANDBOX') {
                throw new HttpResponseException(response()->json([
                    'code' => 'INVALID_CAPTURE_STATE',
                    'message' => "Cannot capture attempt in state '{$attempt->status}'.",
                ], 422));
            }

            $fromStatus = (string) $attempt->status;
            $toStatus = 'CAPTURED_SANDBOX';
            $amountPence = (int) $attempt->amount_pence;

            DB::table('payment_attempts')
                ->where('id', $attempt->id)
                ->update([
                    'status' => $toStatus,
                    'updated_at' => now(),
                ]);

            $opId = DB::table('card_payment_operations')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'payment_attempt_id' => $attempt->id,
                'operation_type' => 'CAPTURE',
                'idempotency_key' => $captureKey,
                'provider_ref_masked' => $attempt->provider_reference ?? null,
                'amount_pence' => $amountPence,
                'outcome_status' => $toStatus,
                'response_json' => json_encode(['sandbox' => true, 'captured_total_pence' => $amountPence]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('card_integration_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'payment_attempt_id' => $attempt->id,
                'event_type' => 'CARD_CAPTURED_SANDBOX',
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'provider_ref_masked' => $attempt->provider_reference ?? null,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['captured_total_pence' => $amountPence]),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'attempt' => DB::table('payment_attempts')->where('id', $attempt->id)->first(),
                'operation' => DB::table('card_payment_operations')->where('id', $opId)->first(),
                'captured_total_pence' => $amountPence,
            ];
        });
    }

    public function simulateOutcome(
        int $businessId,
        int $branchId,
        string $attemptIdentifier,
        string $outcome,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $normalized = strtoupper(trim($outcome));
        $targetStatus = match ($normalized) {
            'DECLINED' => 'DECLINED',
            'TIMEOUT', 'UNKNOWN_OUTCOME', 'RECONCILE' => 'RECONCILE_REQUIRED',
            default => throw new HttpResponseException(response()->json([
                'message' => "Unsupported simulated outcome '{$outcome}'.",
            ], 422)),
        };

        return DB::transaction(function () use ($businessId, $branchId, $attemptIdentifier, $normalized, $targetStatus, $actorId, $deviceId) {
            $attempt = $this->lockAttempt($businessId, $branchId, $attemptIdentifier);
            $fromStatus = (string) $attempt->status;

            DB::table('payment_attempts')
                ->where('id', $attempt->id)
                ->update([
                    'status' => $targetStatus,
                    'updated_at' => now(),
                ]);

            DB::table('card_integration_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'payment_attempt_id' => $attempt->id,
                'event_type' => 'SIMULATED_' . $normalized,
                'from_status' => $fromStatus,
                'to_status' => $targetStatus,
                'provider_ref_masked' => $attempt->provider_reference ?? null,
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode(['simulated_outcome' => $normalized]),
                'created_at' => now(),
            ]);

            return [
                'attempt' => DB::table('payment_attempts')->where('id', $attempt->id)->first(),
                'status' => $targetStatus,
            ];
        });
    }

    private function lockAttempt(int $businessId, int $branchId, string $attemptIdentifier): object
    {
        $query = DB::table('payment_attempts');
        if (is_numeric($attemptIdentifier)) {
            $query->where('id', (int) $attemptIdentifier);
        } else {
            $query->where('attempt_ulid', $attemptIdentifier);
        }

        $attempt = $query->lockForUpdate()->first();
        if (! $attempt) {
            throw new HttpResponseException(response()->json([
                'message' => 'Payment attempt not found.',
            ], 404));
        }

        if ((int) $attempt->business_id !== $businessId || (int) $attempt->branch_id !== $branchId) {
            throw new HttpResponseException(response()->json([
                'message' => 'Cross-branch payment attempt access denied.',
            ], 403));
        }

        return $attempt;
    }
}
