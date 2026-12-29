<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerPrivacyService
{
    public function ensureDemoAccount(): int
    {
        $existing = DB::table('customer_accounts')->orderBy('id')->first();
        if ($existing) {
            return (int) $existing->id;
        }

        $now = now();

        return DB::table('customer_accounts')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => 1,
            'email_hash' => hash('sha256', 'guest.demo@spicengrill.local'),
            'display_name' => 'A. Khan',
            'phone_masked' => '****4812',
            'status' => 'ACTIVE',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function getProfileState(int $accountId, ?int $actingAccountId = null): array
    {
        if ($actingAccountId !== null && $actingAccountId !== $accountId) {
            return ['status_code' => 403, 'error' => 'CROSS_ACCOUNT_FORBIDDEN'];
        }

        $account = DB::table('customer_accounts')->where('id', $accountId)->first();
        if (! $account) {
            return ['status_code' => 404, 'error' => 'ACCOUNT_NOT_FOUND'];
        }

        $addresses = DB::table('customer_addresses')
            ->where('customer_account_id', $accountId)
            ->whereNull('archived_at')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get()
            ->all();

        $consents = DB::table('customer_consent_logs')
            ->where('customer_account_id', $accountId)
            ->orderByDesc('id')
            ->get()
            ->all();

        $requests = DB::table('customer_privacy_requests')
            ->where('customer_account_id', $accountId)
            ->orderByDesc('id')
            ->get()
            ->all();

        $audits = DB::table('customer_privacy_audits')
            ->where('customer_account_id', $accountId)
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->all();

        return [
            'status_code' => 200,
            'account' => [
                'id' => (int) $account->id,
                'ulid' => $account->ulid,
                'display_name' => $account->display_name,
                'phone_masked' => $account->phone_masked,
                'status' => $account->status,
            ],
            'addresses' => $addresses,
            'consents' => $consents,
            'privacy_requests' => $requests,
            'audits' => $audits,
        ];
    }

    public function updateProfile(int $accountId, array $payload): array
    {
        $now = now();
        DB::table('customer_accounts')->where('id', $accountId)->update([
            'display_name' => trim((string) ($payload['display_name'] ?? 'Guest')),
            'phone_masked' => trim((string) ($payload['phone_masked'] ?? '****0000')),
            'updated_at' => $now,
        ]);

        DB::table('customer_privacy_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'customer_account_id' => $accountId,
            'event_type' => 'PROFILE_UPDATED',
            'metadata_json' => json_encode(['privacy_minimised' => true]),
            'created_at' => $now,
        ]);

        return $this->getProfileState($accountId);
    }

    public function saveAddress(int $accountId, array $payload): array
    {
        $postcode = strtoupper(trim((string) ($payload['postcode'] ?? '')));
        if ($postcode === '') {
            return ['status_code' => 422, 'error' => 'POSTCODE_REQUIRED'];
        }

        $isDefault = (bool) ($payload['is_default'] ?? true);
        $now = now();

        DB::transaction(function () use ($accountId, $payload, $postcode, $isDefault, $now) {
            if ($isDefault) {
                DB::table('customer_addresses')
                    ->where('customer_account_id', $accountId)
                    ->update(['is_default' => false, 'updated_at' => $now]);
            }

            DB::table('customer_addresses')->insert([
                'ulid' => (string) Str::ulid(),
                'customer_account_id' => $accountId,
                'label' => trim((string) ($payload['label'] ?? 'Home')),
                'line_1' => trim((string) ($payload['line_1'] ?? '10 High Street')),
                'postcode' => $postcode,
                'is_default' => $isDefault,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return [...$this->getProfileState($accountId), 'status_code' => 201];
    }

    public function recordConsent(int $accountId, array $payload): array
    {
        $consentKey = strtoupper(trim((string) ($payload['consent_key'] ?? 'PROMO_EMAIL')));
        $status = strtoupper(trim((string) ($payload['status'] ?? 'REVOKED')));
        if (! in_array($status, ['GRANTED', 'REVOKED'], true)) {
            return ['status_code' => 422, 'error' => 'INVALID_CONSENT_STATUS'];
        }

        $now = now();
        DB::table('customer_consent_logs')->insert([
            'ulid' => (string) Str::ulid(),
            'customer_account_id' => $accountId,
            'consent_key' => $consentKey,
            'status' => $status,
            'policy_version' => 'v1.0',
            'recorded_at' => $now,
        ]);

        DB::table('customer_privacy_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'customer_account_id' => $accountId,
            'event_type' => 'CONSENT_' . $status,
            'metadata_json' => json_encode(['consent_key' => $consentKey]),
            'created_at' => $now,
        ]);

        return [...$this->getProfileState($accountId), 'status_code' => 201];
    }

    public function submitPrivacyRequest(int $accountId, array $payload): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('customer_privacy_requests')
            ->where('customer_account_id', $accountId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return [
                'status_code' => 200,
                'idempotent_replay' => true,
                'request' => $existing,
            ];
        }

        $type = strtoupper(trim((string) ($payload['request_type'] ?? 'EXPORT')));
        if (! in_array($type, ['EXPORT', 'DELETE_ANONYMISE'], true)) {
            return ['status_code' => 422, 'error' => 'INVALID_REQUEST_TYPE'];
        }

        $now = now();
        $reqUlid = 'dsar_' . Str::ulid();

        if ($type === 'DELETE_ANONYMISE') {
            DB::transaction(function () use ($accountId, $reqUlid, $operationUlid, $payload, $now) {
                DB::table('customer_accounts')->where('id', $accountId)->update([
                    'display_name' => 'REDACTED_CUSTOMER',
                    'phone_masked' => '****0000',
                    'status' => 'ANONYMISED',
                    'updated_at' => $now,
                ]);

                DB::table('customer_addresses')->where('customer_account_id', $accountId)->update([
                    'archived_at' => $now,
                    'is_default' => false,
                    'updated_at' => $now,
                ]);

                DB::table('customer_privacy_requests')->insert([
                    'ulid' => (string) Str::ulid(),
                    'customer_account_id' => $accountId,
                    'request_ulid' => $reqUlid,
                    'request_type' => 'DELETE_ANONYMISE',
                    'status' => 'COMPLETED_ANON',
                    'reason_note' => trim((string) ($payload['reason_note'] ?? 'User requested anonymisation')),
                    'operation_ulid' => $operationUlid,
                    'completed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('customer_privacy_audits')->insert([
                    'ulid' => (string) Str::ulid(),
                    'customer_account_id' => $accountId,
                    'event_type' => 'DSAR_ANONYMISED',
                    'metadata_json' => json_encode(['request_ulid' => $reqUlid]),
                    'created_at' => $now,
                ]);
            });

            return [
                'status_code' => 201,
                'idempotent_replay' => false,
                'request' => DB::table('customer_privacy_requests')->where('request_ulid', $reqUlid)->first(),
            ];
        }

        DB::table('customer_privacy_requests')->insert([
            'ulid' => (string) Str::ulid(),
            'customer_account_id' => $accountId,
            'request_ulid' => $reqUlid,
            'request_type' => 'EXPORT',
            'status' => 'EXPORT_READY_DEV',
            'operation_ulid' => $operationUlid,
            'completed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('customer_privacy_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'customer_account_id' => $accountId,
            'event_type' => 'DSAR_EXPORT_READY',
            'metadata_json' => json_encode(['request_ulid' => $reqUlid]),
            'created_at' => $now,
        ]);

        return [
            'status_code' => 201,
            'idempotent_replay' => false,
            'request' => DB::table('customer_privacy_requests')->where('request_ulid', $reqUlid)->first(),
            'export_payload' => $this->getProfileState($accountId),
        ];
    }
}
