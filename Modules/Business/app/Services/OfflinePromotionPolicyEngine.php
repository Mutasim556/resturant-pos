<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\RestaurantOfflinePromotionPolicy;
use Modules\Business\Models\RestaurantPromotionQuotaEvent;
use Modules\Business\Models\RestaurantPromotionQuotaGrant;

class OfflinePromotionPolicyEngine
{
    public const MODE_ONLINE = 'ONLINE';
    public const MODE_WAN_OFFLINE_BRANCH_ONLINE = 'WAN_OFFLINE_BRANCH_ONLINE';
    public const MODE_EDGE_OFFLINE_TERMINAL_ISOLATED = 'EDGE_OFFLINE_TERMINAL_ISOLATED';
    public const MODE_CONFIG_STALE_OR_UNTRUSTED = 'CONFIG_STALE_OR_UNTRUSTED';

    public const POLICY_ONLINE_ONLY = 'ONLINE_ONLY';
    public const POLICY_BRANCH_OFFLINE_ALLOWED = 'BRANCH_OFFLINE_ALLOWED';
    public const POLICY_DEVICE_OFFLINE_ALLOWED = 'DEVICE_OFFLINE_ALLOWED';
    public const POLICY_DISABLED = 'DISABLED';

    /**
     * Evaluate whether a promotion is eligible under the given connectivity mode and snapshot state.
     *
     * @return array{allowed: bool, reason_code: string, reason: string, remaining_quota: int|null}
     */
    public function evaluateOfflineEligibility(
        string $businessId,
        int $promotionId,
        int $promotionVersionNumber,
        string $connectivityMode,
        ?string $branchId = null,
        ?string $deviceId = null,
        int $snapshotAgeSeconds = 0,
        bool $customerVerifiedOnline = false
    ): array {
        if ($connectivityMode === self::MODE_CONFIG_STALE_OR_UNTRUSTED) {
            return [
                'allowed' => false,
                'reason_code' => 'CONFIGURATION_STALE_OR_UNTRUSTED',
                'reason' => 'Unavailable — configuration snapshot is stale or untrusted.',
                'remaining_quota' => null,
            ];
        }

        $policy = RestaurantOfflinePromotionPolicy::query()
            ->where('business_id', $businessId)
            ->where('promotion_id', $promotionId)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->when($branchId !== null, fn ($q) => $q->where(fn ($sq) => $sq->where('branch_id', $branchId)->orWhereNull('branch_id')))
            ->orderByDesc('version_number')
            ->first();

        if (! $policy) {
            return [
                'allowed' => false,
                'reason_code' => 'MISSING_OFFLINE_POLICY',
                'reason' => 'Unavailable — no active offline promotion policy configured.',
                'remaining_quota' => null,
            ];
        }

        if ((int) $policy->promotion_version_number !== $promotionVersionNumber) {
            return [
                'allowed' => false,
                'reason_code' => 'VERSION_MISMATCH',
                'reason' => 'Unavailable — policy references a different promotion version.',
                'remaining_quota' => null,
            ];
        }

        if ($snapshotAgeSeconds > (int) $policy->max_snapshot_age_seconds) {
            return [
                'allowed' => false,
                'reason_code' => 'SNAPSHOT_EXPIRED',
                'reason' => 'Unavailable — configuration snapshot is stale.',
                'remaining_quota' => null,
            ];
        }

        if ($policy->connectivity_mode === self::POLICY_DISABLED) {
            return [
                'allowed' => false,
                'reason_code' => 'POLICY_DISABLED',
                'reason' => 'Unavailable — promotion is disabled.',
                'remaining_quota' => null,
            ];
        }

        if ($connectivityMode !== self::MODE_ONLINE && $policy->connectivity_mode === self::POLICY_ONLINE_ONLY) {
            return [
                'allowed' => false,
                'reason_code' => 'ONLINE_ONLY_PROMOTION',
                'reason' => 'Unavailable — promotion requires cloud connectivity.',
                'remaining_quota' => null,
            ];
        }

        if ($connectivityMode === self::MODE_EDGE_OFFLINE_TERMINAL_ISOLATED && $policy->connectivity_mode !== self::POLICY_DEVICE_OFFLINE_ALLOWED) {
            return [
                'allowed' => false,
                'reason_code' => 'DEVICE_OFFLINE_NOT_PERMITTED',
                'reason' => 'Unavailable — promotion is not authorised for isolated device operation.',
                'remaining_quota' => null,
            ];
        }

        if ($policy->requires_customer_verification && $connectivityMode !== self::MODE_ONLINE && ! $customerVerifiedOnline) {
            return [
                'allowed' => false,
                'reason_code' => 'CUSTOMER_VERIFICATION_REQUIRED',
                'reason' => 'This coupon requires an online eligibility check.',
                'remaining_quota' => null,
            ];
        }

        if ($policy->requires_quota_grant && $connectivityMode !== self::MODE_ONLINE) {
            $scopeType = $connectivityMode === self::MODE_EDGE_OFFLINE_TERMINAL_ISOLATED ? 'DEVICE' : 'BRANCH';
            $grant = RestaurantPromotionQuotaGrant::query()
                ->where('business_id', $businessId)
                ->where('promotion_id', $promotionId)
                ->where('promotion_version_number', $promotionVersionNumber)
                ->where('scope_type', $scopeType)
                ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
                ->when($scopeType === 'DEVICE' && $deviceId !== null, fn ($q) => $q->where('device_id', $deviceId))
                ->where('status', 'ACTIVE')
                ->first();

            if (! $grant) {
                return [
                    'allowed' => false,
                    'reason_code' => 'NO_ACTIVE_QUOTA_GRANT',
                    'reason' => 'Unavailable — no active quota grant for this scope.',
                    'remaining_quota' => 0,
                ];
            }

            if ($grant->expires_at->isPast()) {
                return [
                    'allowed' => false,
                    'reason_code' => 'GRANT_EXPIRED',
                    'reason' => 'Unavailable — offline authority expired.',
                    'remaining_quota' => 0,
                ];
            }

            $avail = $grant->availableQuantity();
            if ($avail <= 0) {
                return [
                    'allowed' => false,
                    'reason_code' => 'GRANT_EXHAUSTED',
                    'reason' => 'Unavailable — device or branch grant exhausted.',
                    'remaining_quota' => 0,
                ];
            }

            return [
                'allowed' => true,
                'reason_code' => 'ALLOWED_WITH_GRANT',
                'reason' => 'Applied in preview — valid offline policy and quota grant.',
                'remaining_quota' => $avail,
            ];
        }

        return [
            'allowed' => true,
            'reason_code' => 'ALLOWED_DETERMINISTIC',
            'reason' => 'Applied in preview — valid deterministic offline policy.',
            'remaining_quota' => null,
        ];
    }

    public function allocateChildGrant(
        RestaurantPromotionQuotaGrant $parentGrant,
        string $scopeType,
        ?string $branchId,
        ?string $deviceId,
        int $quantity,
        \DateTimeInterface $expiresAt
    ): RestaurantPromotionQuotaGrant {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Allocation quantity must be positive.']);
        }

        return DB::transaction(function () use ($parentGrant, $scopeType, $branchId, $deviceId, $quantity, $expiresAt): RestaurantPromotionQuotaGrant {
            /** @var RestaurantPromotionQuotaGrant $lockedParent */
            $lockedParent = RestaurantPromotionQuotaGrant::query()->lockForUpdate()->findOrFail($parentGrant->id);

            if ($lockedParent->status !== 'ACTIVE' || $lockedParent->expires_at->isPast()) {
                throw ValidationException::withMessages(['parent_grant' => 'Parent grant is not active or has expired.']);
            }

            $available = $lockedParent->availableQuantity();
            if ($quantity > $available) {
                throw ValidationException::withMessages([
                    'quantity' => "QUOTA_OVERALLOCATION: Requested {$quantity} exceeds available parent capacity ({$available}).",
                ]);
            }

            $lockedParent->increment('delegated_quantity', $quantity);

            return RestaurantPromotionQuotaGrant::query()->create([
                'grant_uid' => (string) Str::ulid(),
                'business_id' => $lockedParent->business_id,
                'promotion_id' => $lockedParent->promotion_id,
                'promotion_version_number' => $lockedParent->promotion_version_number,
                'parent_grant_id' => $lockedParent->id,
                'scope_type' => $scopeType,
                'branch_id' => $branchId,
                'device_id' => $deviceId,
                'issued_quantity' => $quantity,
                'expires_at' => $expiresAt,
                'status' => 'ACTIVE',
                'version_number' => 1,
            ]);
        });
    }

    public function consumeQuota(
        RestaurantPromotionQuotaGrant $grant,
        int $quantity,
        string $idempotencyKey,
        ?string $branchId = null,
        ?string $deviceId = null
    ): RestaurantPromotionQuotaEvent {
        return DB::transaction(function () use ($grant, $quantity, $idempotencyKey, $branchId, $deviceId): RestaurantPromotionQuotaEvent {
            $existing = RestaurantPromotionQuotaEvent::query()
                ->where('business_id', $grant->business_id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing;
            }

            /** @var RestaurantPromotionQuotaGrant $locked */
            $locked = RestaurantPromotionQuotaGrant::query()->lockForUpdate()->findOrFail($grant->id);

            if ($locked->status !== 'ACTIVE' || $locked->expires_at->isPast()) {
                if ($locked->expires_at->isPast() && $locked->status === 'ACTIVE') {
                    $locked->update(['status' => 'EXPIRED']);
                }
                throw ValidationException::withMessages(['grant' => 'GRANT_EXPIRED_OR_INACTIVE: Grant is expired or inactive.']);
            }

            if ($locked->availableQuantity() < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'GRANT_EXHAUSTED: Insufficient remaining grant capacity.']);
            }

            $locked->increment('consumed_quantity', $quantity);
            if ($locked->fresh()->availableQuantity() === 0) {
                $locked->update(['status' => 'EXHAUSTED']);
            }

            return RestaurantPromotionQuotaEvent::query()->create([
                'event_uid' => (string) Str::ulid(),
                'business_id' => $locked->business_id,
                'grant_id' => $locked->id,
                'branch_id' => $branchId ?? $locked->branch_id,
                'device_id' => $deviceId ?? $locked->device_id,
                'event_type' => 'CONSUME',
                'quantity' => $quantity,
                'idempotency_key' => $idempotencyKey,
                'status' => 'APPLIED',
                'occurred_at' => now(),
            ]);
        });
    }
}
