<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoyaltyVoucherService
{
    public function ensureDefaults(int $businessId, int $branchId): void
    {
        if (DB::table('vouchers')->where('branch_id', $branchId)->exists()) {
            return;
        }

        $now = now();
        DB::table('vouchers')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'code' => 'SPICE10',
            'discount_type' => 'PERCENT_CAPPED',
            'discount_value' => 10,
            'max_discount_pence' => 500,
            'min_spend_pence' => 1500,
            'max_total_uses' => 100,
            'uses_count' => 0,
            'per_customer_limit' => 1,
            'channel_scope_json' => json_encode(['ONLINE', 'POS']),
            'status' => 'ACTIVE',
            'voucher_version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function getVouchersState(int $businessId, int $branchId): array
    {
        $this->ensureDefaults($businessId, $branchId);

        $vouchers = DB::table('vouchers')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->get()
            ->all();

        $audits = DB::table('voucher_audits')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->all();

        return [
            'vouchers' => $vouchers,
            'audits' => $audits,
            'accounting_bucket' => 'PROMO_CONTRA_DEV',
            'loyalty_policy' => [
                'points_enabled' => false,
                'account_bucket' => 'LOYALTY_CONTRA_DEV',
            ],
        ];
    }

    public function createVoucher(int $businessId, int $branchId, array $payload, ?int $actorId = null): array
    {
        $code = strtoupper(trim((string) ($payload['code'] ?? '')));
        if ($code === '') {
            return ['status_code' => 422, 'error' => 'VOUCHER_CODE_REQUIRED'];
        }

        $now = now();
        $id = DB::table('vouchers')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'code' => $code,
            'discount_type' => strtoupper((string) ($payload['discount_type'] ?? 'PERCENT_CAPPED')),
            'discount_value' => max(1, (int) ($payload['discount_value'] ?? 10)),
            'max_discount_pence' => max(0, (int) ($payload['max_discount_pence'] ?? 500)),
            'min_spend_pence' => max(0, (int) ($payload['min_spend_pence'] ?? 1500)),
            'max_total_uses' => max(1, (int) ($payload['max_total_uses'] ?? 100)),
            'uses_count' => 0,
            'per_customer_limit' => max(1, (int) ($payload['per_customer_limit'] ?? 1)),
            'expires_at' => $payload['expires_at'] ?? null,
            'status' => 'ACTIVE',
            'voucher_version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('voucher_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'voucher_id' => $id,
            'operation_ulid' => 'op_' . Str::ulid(),
            'event_type' => 'VOUCHER_CREATED',
            'actor_id' => $actorId,
            'metadata_json' => json_encode(['code' => $code]),
            'created_at' => $now,
        ]);

        return ['status_code' => 201, 'voucher' => DB::table('vouchers')->where('id', $id)->first()];
    }

    public function dryRunEligibility(int $businessId, int $branchId, array $payload): array
    {
        $this->ensureDefaults($businessId, $branchId);
        $code = strtoupper(trim((string) ($payload['code'] ?? '')));
        $subtotal = max(0, (int) ($payload['subtotal_pence'] ?? 0));

        $voucher = DB::table('vouchers')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('code', $code)
            ->first();

        if (! $voucher) {
            DB::table('voucher_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'voucher_id' => null,
                'operation_ulid' => 'op_' . Str::ulid(),
                'event_type' => 'VOUCHER_PROBE_FAILED',
                'metadata_json' => json_encode(['reason' => 'NOT_FOUND']),
                'created_at' => now(),
            ]);

            return ['status_code' => 422, 'eligible' => false, 'error' => 'VOUCHER_INELIGIBLE'];
        }

        if ($voucher->status !== 'ACTIVE' || ($voucher->expires_at && now()->greaterThan($voucher->expires_at))) {
            return ['status_code' => 422, 'eligible' => false, 'error' => 'VOUCHER_INELIGIBLE'];
        }

        if ($subtotal < (int) $voucher->min_spend_pence) {
            return ['status_code' => 422, 'eligible' => false, 'error' => 'VOUCHER_INELIGIBLE'];
        }

        $discount = $voucher->discount_type === 'FIXED_PENCE'
            ? min($subtotal, (int) $voucher->discount_value)
            : min((int) $voucher->max_discount_pence, (int) floor(($subtotal * (int) $voucher->discount_value) / 100));

        return [
            'status_code' => 200,
            'eligible' => true,
            'code' => $voucher->code,
            'discount_pence' => $discount,
            'payable_pence' => max(0, $subtotal - $discount),
            'accounting_bucket' => 'PROMO_CONTRA_DEV',
        ];
    }

    public function redeemVoucher(int $businessId, int $branchId, int $voucherId, array $payload, ?int $actorId = null): array
    {
        $operationUlid = trim((string) ($payload['operation_ulid'] ?? '')) ?: ('op_' . Str::ulid());
        $existing = DB::table('voucher_redemptions')
            ->where('branch_id', $branchId)
            ->where('operation_ulid', $operationUlid)
            ->first();

        if ($existing) {
            return ['status_code' => 200, 'idempotent_replay' => true, 'redemption' => $existing];
        }

        $subtotal = max(0, (int) ($payload['subtotal_pence'] ?? 2000));

        return DB::transaction(function () use ($businessId, $branchId, $voucherId, $subtotal, $payload, $operationUlid, $actorId) {
            $voucher = DB::table('vouchers')
                ->where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('id', $voucherId)
                ->lockForUpdate()
                ->first();

            if (! $voucher) {
                return ['status_code' => 404, 'error' => 'VOUCHER_NOT_FOUND'];
            }

            if ($voucher->status !== 'ACTIVE' || (int) $voucher->uses_count >= (int) $voucher->max_total_uses) {
                return ['status_code' => 409, 'error' => 'VOUCHER_USAGE_CAP_REACHED'];
            }

            if ($subtotal < (int) $voucher->min_spend_pence) {
                return ['status_code' => 422, 'error' => 'VOUCHER_INELIGIBLE'];
            }

            $discount = $voucher->discount_type === 'FIXED_PENCE'
                ? min($subtotal, (int) $voucher->discount_value)
                : min((int) $voucher->max_discount_pence, (int) floor(($subtotal * (int) $voucher->discount_value) / 100));

            $now = now();
            DB::table('vouchers')->where('id', $voucherId)->update([
                'uses_count' => ((int) $voucher->uses_count) + 1,
                'voucher_version' => ((int) $voucher->voucher_version) + 1,
                'updated_at' => $now,
            ]);

            $redId = DB::table('voucher_redemptions')->insertGetId([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'voucher_id' => $voucherId,
                'customer_account_id' => $payload['customer_account_id'] ?? null,
                'order_id' => $payload['order_id'] ?? null,
                'discount_pence' => $discount,
                'accounting_bucket' => 'PROMO_CONTRA_DEV',
                'status' => 'APPLIED',
                'operation_ulid' => $operationUlid,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('voucher_audits')->insert([
                'ulid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'voucher_id' => $voucherId,
                'operation_ulid' => $operationUlid,
                'event_type' => 'VOUCHER_APPLIED',
                'actor_id' => $actorId,
                'metadata_json' => json_encode(['discount_pence' => $discount, 'accounting_bucket' => 'PROMO_CONTRA_DEV']),
                'created_at' => $now,
            ]);

            return [
                'status_code' => 201,
                'idempotent_replay' => false,
                'redemption' => DB::table('voucher_redemptions')->where('id', $redId)->first(),
            ];
        });
    }

    public function revokeVoucher(int $businessId, int $branchId, int $voucherId, ?int $actorId = null): array
    {
        $now = now();
        DB::table('vouchers')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('id', $voucherId)
            ->update(['status' => 'REVOKED', 'updated_at' => $now]);

        DB::table('voucher_audits')->insert([
            'ulid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'voucher_id' => $voucherId,
            'operation_ulid' => 'op_' . Str::ulid(),
            'event_type' => 'VOUCHER_REVOKED',
            'actor_id' => $actorId,
            'metadata_json' => null,
            'created_at' => $now,
        ]);

        return ['status_code' => 200];
    }
}
