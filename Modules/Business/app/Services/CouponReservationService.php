<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * R056: Atomic MySQL coupon reservation, commit, release, and reconciliation service.
 */
class CouponReservationService
{
    public function __construct(
        private readonly CouponCodeNormalizer $normalizer
    ) {}

    /**
     * Atomically reserves a coupon use with idempotency, row-level locking,
     * per-customer quota locking, and first-order claim protection.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function reserve(int $businessId, string $rawCode, string $idempotencyKey, array $payload = []): array
    {
        $normalizedCode = $this->normalizer->normalize($rawCode);
        $customerId = isset($payload['customer_id']) ? (string) $payload['customer_id'] : null;
        $requestHash = hash('sha256', json_encode([
            'business_id' => $businessId,
            'code' => $normalizedCode,
            'customer_id' => $customerId,
            'branch_id' => $payload['branch_id'] ?? null,
            'counter_id' => $payload['counter_id'] ?? null,
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($businessId, $normalizedCode, $idempotencyKey, $requestHash, $customerId, $payload) {
            $existing = DB::table('restaurant_coupon_reservations')
                ->where('business_id', $businessId)
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->request_hash !== $requestHash) {
                    return ['success' => false, 'reason_code' => 'IDEMPOTENCY_CONFLICT'];
                }

                return [
                    'success' => true,
                    'idempotent_replay' => true,
                    'reservation_uuid' => $existing->uuid,
                    'status' => $existing->status,
                ];
            }

            $coupon = DB::table('restaurant_coupons')
                ->where('business_id', $businessId)
                ->where('normalized_code', $normalizedCode)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if ($coupon === null) {
                return ['success' => false, 'reason_code' => 'COUPON_NOT_FOUND'];
            }

            if ($coupon->lifecycle_status !== 'published') {
                return ['success' => false, 'reason_code' => 'COUPON_LIFECYCLE_BLOCKED'];
            }

            if ($coupon->total_limit !== null) {
                $used = (int) $coupon->committed_count + (int) $coupon->reserved_count;
                if ((int) $coupon->total_limit === 0 || $used >= (int) $coupon->total_limit) {
                    return ['success' => false, 'reason_code' => 'COUPON_QUOTA_EXHAUSTED'];
                }
            }

            if ((bool) $coupon->requires_verified_identity && ($customerId === null || $customerId === '')) {
                return ['success' => false, 'reason_code' => 'IDENTITY_UNVERIFIED'];
            }

            if ($coupon->per_customer_limit !== null) {
                if ($customerId === null || $customerId === '') {
                    return ['success' => false, 'reason_code' => 'IDENTITY_UNVERIFIED'];
                }

                DB::table('restaurant_coupon_customer_quotas')->insertOrIgnore([
                    'business_id' => $businessId,
                    'coupon_id' => $coupon->id,
                    'customer_id' => $customerId,
                    'committed_count' => 0,
                    'reserved_count' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $custQuota = DB::table('restaurant_coupon_customer_quotas')
                    ->where('coupon_id', $coupon->id)
                    ->where('customer_id', $customerId)
                    ->lockForUpdate()
                    ->first();

                $custUsed = (int) $custQuota->committed_count + (int) $custQuota->reserved_count;
                if ((int) $coupon->per_customer_limit === 0 || $custUsed >= (int) $coupon->per_customer_limit) {
                    return ['success' => false, 'reason_code' => 'CUSTOMER_QUOTA_EXHAUSTED'];
                }

                DB::table('restaurant_coupon_customer_quotas')
                    ->where('id', $custQuota->id)
                    ->increment('reserved_count');
            }

            $reservationUuid = (string) Str::uuid();

            if ((bool) $coupon->requires_first_order) {
                if ($customerId === null || $customerId === '') {
                    return ['success' => false, 'reason_code' => 'IDENTITY_UNVERIFIED'];
                }

                $inserted = DB::table('restaurant_first_order_claims')->insertOrIgnore([
                    'business_id' => $businessId,
                    'customer_id' => $customerId,
                    'coupon_id' => $coupon->id,
                    'reservation_uuid' => $reservationUuid,
                    'status' => 'reserved',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($inserted === 0) {
                    return ['success' => false, 'reason_code' => 'FIRST_ORDER_ALREADY_CLAIMED'];
                }
            }

            DB::table('restaurant_coupons')
                ->where('id', $coupon->id)
                ->increment('reserved_count');

            DB::table('restaurant_coupon_reservations')->insert([
                'uuid' => $reservationUuid,
                'business_id' => $businessId,
                'coupon_id' => $coupon->id,
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $requestHash,
                'customer_id' => $customerId,
                'branch_id' => $payload['branch_id'] ?? null,
                'counter_id' => $payload['counter_id'] ?? null,
                'status' => 'reserved',
                'expires_at' => now()->addMinutes(10),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'success' => true,
                'idempotent_replay' => false,
                'reservation_uuid' => $reservationUuid,
                'status' => 'reserved',
            ];
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    public function commit(int $businessId, string $reservationUuid): array
    {
        return DB::transaction(function () use ($businessId, $reservationUuid) {
            $res = DB::table('restaurant_coupon_reservations')
                ->where('business_id', $businessId)
                ->where('uuid', $reservationUuid)
                ->lockForUpdate()
                ->first();

            if ($res === null) {
                throw new RuntimeException('Reservation not found.');
            }

            if ($res->status === 'committed') {
                return ['success' => true, 'idempotent_replay' => true, 'status' => 'committed'];
            }

            if ($res->status !== 'reserved') {
                return ['success' => false, 'reason_code' => 'INVALID_RESERVATION_STATE', 'status' => $res->status];
            }

            DB::table('restaurant_coupons')
                ->where('id', $res->coupon_id)
                ->lockForUpdate()
                ->update([
                    'reserved_count' => DB::raw('CASE WHEN reserved_count > 0 THEN reserved_count - 1 ELSE 0 END'),
                    'committed_count' => DB::raw('committed_count + 1'),
                    'updated_at' => now(),
                ]);

            if ($res->customer_id !== null) {
                DB::table('restaurant_coupon_customer_quotas')
                    ->where('coupon_id', $res->coupon_id)
                    ->where('customer_id', $res->customer_id)
                    ->update([
                        'reserved_count' => DB::raw('CASE WHEN reserved_count > 0 THEN reserved_count - 1 ELSE 0 END'),
                        'committed_count' => DB::raw('committed_count + 1'),
                        'updated_at' => now(),
                    ]);

                DB::table('restaurant_first_order_claims')
                    ->where('reservation_uuid', $reservationUuid)
                    ->update(['status' => 'committed', 'updated_at' => now()]);
            }

            DB::table('restaurant_coupon_reservations')
                ->where('id', $res->id)
                ->update(['status' => 'committed', 'committed_at' => now(), 'updated_at' => now()]);

            return ['success' => true, 'idempotent_replay' => false, 'status' => 'committed'];
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    public function release(int $businessId, string $reservationUuid, string $reason = 'cancelled'): array
    {
        return DB::transaction(function () use ($businessId, $reservationUuid, $reason) {
            $res = DB::table('restaurant_coupon_reservations')
                ->where('business_id', $businessId)
                ->where('uuid', $reservationUuid)
                ->lockForUpdate()
                ->first();

            if ($res === null) {
                throw new RuntimeException('Reservation not found.');
            }

            if ($res->status === 'released') {
                return ['success' => true, 'idempotent_replay' => true, 'status' => 'released'];
            }

            if ($res->status !== 'reserved') {
                return ['success' => false, 'reason_code' => 'INVALID_RESERVATION_STATE', 'status' => $res->status];
            }

            DB::table('restaurant_coupons')
                ->where('id', $res->coupon_id)
                ->lockForUpdate()
                ->update([
                    'reserved_count' => DB::raw('CASE WHEN reserved_count > 0 THEN reserved_count - 1 ELSE 0 END'),
                    'updated_at' => now(),
                ]);

            if ($res->customer_id !== null) {
                DB::table('restaurant_coupon_customer_quotas')
                    ->where('coupon_id', $res->coupon_id)
                    ->where('customer_id', $res->customer_id)
                    ->update([
                        'reserved_count' => DB::raw('CASE WHEN reserved_count > 0 THEN reserved_count - 1 ELSE 0 END'),
                        'updated_at' => now(),
                    ]);

                DB::table('restaurant_first_order_claims')
                    ->where('reservation_uuid', $reservationUuid)
                    ->delete();
            }

            DB::table('restaurant_coupon_reservations')
                ->where('id', $res->id)
                ->update([
                    'status' => 'released',
                    'released_at' => now(),
                    'release_reason' => $reason,
                    'updated_at' => now(),
                ]);

            return ['success' => true, 'idempotent_replay' => false, 'status' => 'released'];
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    public function markReconciliationRequired(int $businessId, string $reservationUuid, string $reason = 'uncertain_checkout'): array
    {
        DB::table('restaurant_coupon_reservations')
            ->where('business_id', $businessId)
            ->where('uuid', $reservationUuid)
            ->where('status', 'reserved')
            ->update([
                'status' => 'reconciliation_required',
                'release_reason' => $reason,
                'updated_at' => now(),
            ]);

        return ['success' => true, 'status' => 'reconciliation_required'];
    }
}
