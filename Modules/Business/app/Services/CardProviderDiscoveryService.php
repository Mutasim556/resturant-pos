<?php

namespace Modules\Business\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CardProviderDiscoveryService
{
    private const SENSITIVE_KEYS = [
        'pan',
        'card_number',
        'cardnumber',
        'pin',
        'cvv',
        'cvc',
        'secret_key',
        'api_secret',
        'private_key',
        'webhook_secret',
    ];

    public function getOrCreateDefaultProfile(int $businessId, int $branchId): array
    {
        $profile = DB::table('card_provider_profiles')
            ->where('branch_id', $branchId)
            ->where('profile_key', 'SNG-CARD-SANDBOX-V1')
            ->first();

        if (! $profile) {
            $id = DB::table('card_provider_profiles')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'provider_code' => 'SNG_CARD_SANDBOX',
                'profile_key' => 'SNG-CARD-SANDBOX-V1',
                'environment_mode' => 'SANDBOX_DEV',
                'merchant_status' => 'SANDBOX_ONLY',
                'terminal_model' => 'Ingenico Lane/3000 (Sandbox)',
                'sdk_version' => 'v1.0.0-sandbox',
                'offline_capability' => 'DISABLED',
                'refund_capability_json' => json_encode([
                    'refund' => true,
                    'partial_refund' => true,
                    'void' => true,
                    'webhook_idempotency' => true,
                ]),
                'pci_scope_class' => 'SAQ_A_EP_DRAFT',
                'evidence_ref' => 'SNG-SANDBOX-EVIDENCE-001',
                'profile_version' => 1,
                'live_capture_permitted' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $profile = DB::table('card_provider_profiles')->where('id', $id)->first();
        }

        $audits = DB::table('card_provider_discovery_audits')
            ->where('card_provider_profile_id', $profile->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'profile' => $this->formatProfile($profile),
            'gate' => $this->evaluateGate($profile),
            'audits' => $audits,
        ];
    }

    public function updateProfile(
        int $businessId,
        int $branchId,
        string $profileIdentifier,
        array $payload,
        ?int $actorId = null,
        ?string $deviceId = null
    ): array {
        $this->assertNoSensitiveKeys($payload);

        $gateBlockedContext = null;
        try {
            return DB::transaction(function () use ($businessId, $branchId, $profileIdentifier, $payload, $actorId, $deviceId, &$gateBlockedContext) {
            $query = DB::table('card_provider_profiles');
            if (is_numeric($profileIdentifier)) {
                $query->where('id', (int) $profileIdentifier);
            } else {
                $query->where('ulid', $profileIdentifier);
            }

            $profile = $query->lockForUpdate()->first();
            if (! $profile) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Card provider discovery profile not found.',
                ], 404));
            }

            if ((int) $profile->business_id !== $businessId || (int) $profile->branch_id !== $branchId) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Cross-branch card discovery access denied.',
                ], 403));
            }

            $operationUlid = $payload['operation_ulid'] ?? null;
            if ($operationUlid) {
                $existingOp = DB::table('card_provider_discovery_audits')
                    ->where('card_provider_profile_id', $profile->id)
                    ->where('operation_ulid', $operationUlid)
                    ->where('event_type', 'PROFILE_UPDATED')
                    ->first();
                if ($existingOp) {
                    return [
                        'idempotent_replay' => true,
                        'profile' => $this->formatProfile($profile),
                        'gate' => $this->evaluateGate($profile),
                    ];
                }
            }

            if (! empty($payload['live_capture_permitted'])) {
                $gate = $this->evaluateGate($profile);
                $gateBlockedContext = [
                    'ulid' => (string) Str::ulid(),
                    'card_provider_profile_id' => $profile->id,
                    'operation_ulid' => $operationUlid,
                    'event_type' => 'GATE_BLOCKED',
                    'from_version' => (int) $profile->profile_version,
                    'to_version' => (int) $profile->profile_version,
                    'gate_status' => $gate['gate_status'],
                    'actor_id' => $actorId,
                    'device_id' => $deviceId,
                    'metadata_json' => json_encode([
                        'reason' => 'Live capture is blocked in isolated development mode (B01-B16, A01-A08, E09 pending).',
                    ]),
                    'created_at' => now(),
                ];

                throw new HttpResponseException(response()->json([
                    'code' => 'LIVE_CAPTURE_BLOCKED',
                    'message' => 'Live card capture is blocked in isolated development mode.',
                ], 422));
            }

            if (isset($payload['profile_version']) && (int) $payload['profile_version'] !== (int) $profile->profile_version) {
                throw new HttpResponseException(response()->json([
                    'code' => 'PROFILE_VERSION_CONFLICT',
                    'message' => 'Stale profile_version. Reload the latest discovery profile before saving.',
                    'current_version' => (int) $profile->profile_version,
                ], 409));
            }

            $fromVersion = (int) $profile->profile_version;
            $toVersion = $fromVersion + 1;

            $refundCapabilities = $payload['refund_capability_json'] ?? json_decode((string) $profile->refund_capability_json, true) ?? [];
            if (is_string($refundCapabilities)) {
                $refundCapabilities = json_decode($refundCapabilities, true) ?? [];
            }

            DB::table('card_provider_profiles')
                ->where('id', $profile->id)
                ->update([
                    'provider_code' => $payload['provider_code'] ?? $profile->provider_code,
                    'environment_mode' => $payload['environment_mode'] ?? $profile->environment_mode,
                    'merchant_status' => $payload['merchant_status'] ?? $profile->merchant_status,
                    'terminal_model' => $payload['terminal_model'] ?? $profile->terminal_model,
                    'sdk_version' => $payload['sdk_version'] ?? $profile->sdk_version,
                    'offline_capability' => $payload['offline_capability'] ?? $profile->offline_capability,
                    'refund_capability_json' => json_encode($refundCapabilities),
                    'pci_scope_class' => $payload['pci_scope_class'] ?? $profile->pci_scope_class,
                    'evidence_ref' => $payload['evidence_ref'] ?? $profile->evidence_ref,
                    'profile_version' => $toVersion,
                    'live_capture_permitted' => false,
                    'updated_at' => now(),
                ]);

            $updated = DB::table('card_provider_profiles')->where('id', $profile->id)->first();
            $gate = $this->evaluateGate($updated);

            DB::table('card_provider_discovery_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'card_provider_profile_id' => $profile->id,
                'operation_ulid' => $operationUlid,
                'event_type' => 'PROFILE_UPDATED',
                'from_version' => $fromVersion,
                'to_version' => $toVersion,
                'gate_status' => $gate['gate_status'],
                'actor_id' => $actorId,
                'device_id' => $deviceId,
                'metadata_json' => json_encode([
                    'merchant_status' => $updated->merchant_status,
                    'offline_capability' => $updated->offline_capability,
                    'evidence_ref' => $updated->evidence_ref,
                ]),
                'created_at' => now(),
            ]);

            return [
                'idempotent_replay' => false,
                'profile' => $this->formatProfile($updated),
                'gate' => $gate,
            ];
            });
        } catch (HttpResponseException $e) {
            if ($gateBlockedContext !== null) {
                DB::table('card_provider_discovery_audits')->insert($gateBlockedContext);
            }
            throw $e;
        }
    }

    public function evaluateGate(object $profile): array
    {
        $blockers = [];
        if (empty($profile->evidence_ref)) {
            $blockers[] = 'Missing PCI / merchant evidence reference.';
        }
        if (empty($profile->terminal_model)) {
            $blockers[] = 'Missing certified terminal model.';
        }
        if (empty($profile->sdk_version)) {
            $blockers[] = 'Missing SDK / adapter version.';
        }

        $gateStatus = 'PRODUCTION_BLOCKED';
        if (! empty($blockers)) {
            $gateStatus = 'BLOCKED_MISSING_EVIDENCE';
        } elseif ($profile->environment_mode === 'SANDBOX_DEV' && $profile->merchant_status === 'SANDBOX_ONLY') {
            $gateStatus = 'SANDBOX_DEV_READY';
        }

        return [
            'gate_status' => $gateStatus,
            'live_capture_permitted' => false,
            'production_readiness' => 'BLOCKED (B01-B16, A01-A08, E09 pending)',
            'blockers' => $blockers,
        ];
    }

    private function assertNoSensitiveKeys(array $payload): void
    {
        foreach ($payload as $key => $value) {
            $normalized = strtolower((string) $key);
            if (in_array($normalized, self::SENSITIVE_KEYS, true)) {
                throw new HttpResponseException(response()->json([
                    'code' => 'SENSITIVE_PAYLOAD_REJECTED',
                    'message' => "Sensitive field '{$key}' (PAN/PIN/CVV/secret) is prohibited.",
                ], 422));
            }
            if (is_array($value)) {
                $this->assertNoSensitiveKeys($value);
            }
        }
    }

    private function formatProfile(object $profile): array
    {
        return [
            'id' => (int) $profile->id,
            'ulid' => $profile->ulid,
            'business_id' => (int) $profile->business_id,
            'branch_id' => (int) $profile->branch_id,
            'provider_code' => $profile->provider_code,
            'profile_key' => $profile->profile_key,
            'environment_mode' => $profile->environment_mode,
            'merchant_status' => $profile->merchant_status,
            'terminal_model' => $profile->terminal_model,
            'sdk_version' => $profile->sdk_version,
            'offline_capability' => $profile->offline_capability,
            'refund_capability_json' => json_decode((string) $profile->refund_capability_json, true) ?? [],
            'pci_scope_class' => $profile->pci_scope_class,
            'evidence_ref' => $profile->evidence_ref,
            'profile_version' => (int) $profile->profile_version,
            'live_capture_permitted' => (bool) $profile->live_capture_permitted,
            'updated_at' => $profile->updated_at,
        ];
    }
}
