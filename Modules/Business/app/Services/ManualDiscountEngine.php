<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\RestaurantManualDiscountAudit;
use Modules\Business\Models\RestaurantManualDiscountPolicy;
use Modules\Business\Models\RestaurantManualDiscountRequest;

class ManualDiscountEngine
{
    public const STATUS_REQUESTED = 'REQUESTED';
    public const STATUS_PENDING_APPROVAL = 'PENDING_APPROVAL';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_APPLIED = 'APPLIED';
    public const STATUS_DENIED = 'DENIED';
    public const STATUS_CANCELLED = 'CANCELLED';
    public const STATUS_EXPIRED = 'EXPIRED';
    public const STATUS_INVALIDATED = 'INVALIDATED';

    public function calculateEffectiveDiscountPence(string $discountType, int $requestedValue, int $eligibleSubtotalPence): int
    {
        if ($eligibleSubtotalPence <= 0 || $requestedValue <= 0) {
            return 0;
        }

        if ($discountType === 'percentage') {
            return (int) floor(($eligibleSubtotalPence * $requestedValue + 5000) / 10000);
        }

        if ($discountType === 'fixed_amount') {
            return $requestedValue;
        }

        throw ValidationException::withMessages([
            'discount_type' => "Unsupported manual discount type '{$discountType}'.",
        ]);
    }

    public function computeContextHash(array $context): string
    {
        $payload = [
            'business_id' => (string) ($context['business_id'] ?? ''),
            'branch_id' => (string) ($context['branch_id'] ?? ''),
            'cart_reference' => (string) ($context['cart_reference'] ?? ''),
            'cart_version' => (int) ($context['cart_version'] ?? 1),
            'discount_type' => (string) ($context['discount_type'] ?? ''),
            'requested_value' => (int) ($context['requested_value'] ?? 0),
            'eligible_subtotal_pence' => (int) ($context['eligible_subtotal_pence'] ?? 0),
            'reason_category' => (string) ($context['reason_category'] ?? ''),
            'reason_text' => (string) ($context['reason_text'] ?? ''),
            'auto_promotion_discount_pence' => (int) ($context['auto_promotion_discount_pence'] ?? 0),
        ];

        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    public function requestDiscount(array $input): RestaurantManualDiscountRequest
    {
        $businessId = (string) ($input['business_id'] ?? '');
        $branchId = isset($input['branch_id']) ? (string) $input['branch_id'] : null;
        $actorId = (int) ($input['requested_by'] ?? 0);
        $discountType = (string) ($input['discount_type'] ?? '');
        $requestedValue = (int) ($input['requested_value'] ?? 0);
        $eligibleSubtotalPence = (int) ($input['eligible_subtotal_pence'] ?? 0);
        $reasonCategory = trim((string) ($input['reason_category'] ?? ''));
        $reasonText = trim((string) ($input['reason_text'] ?? ''));
        $autoPromoDiscount = (int) ($input['auto_promotion_discount_pence'] ?? 0);
        $replaceAutoPromo = (bool) ($input['replace_auto_promotion'] ?? false);
        $isOffline = (bool) ($input['is_offline'] ?? false);
        $idempotencyKey = isset($input['idempotency_key']) ? trim((string) $input['idempotency_key']) : null;

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = RestaurantManualDiscountRequest::query()
                ->where('business_id', $businessId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $this->validateReason($reasonCategory, $reasonText);

        $policy = $this->resolveActivePolicy($businessId, $branchId);
        if (! $policy) {
            $this->recordAudit($businessId, $branchId, $input['device_id'] ?? null, null, $actorId, null, 'POLICY_UNAVAILABLE', 'DENIED', 'No active manual discount policy.', $requestedValue, 0, $eligibleSubtotalPence, $eligibleSubtotalPence, $eligibleSubtotalPence, null);
            throw ValidationException::withMessages(['policy' => 'POLICY_UNAVAILABLE: No active manual discount policy is configured.']);
        }

        if ($discountType === 'percentage' && ! $policy->allow_percentage) {
            throw ValidationException::withMessages(['discount_type' => 'Percentage discounts are not permitted by this policy.']);
        }
        if ($discountType === 'fixed_amount' && ! $policy->allow_fixed_amount) {
            throw ValidationException::withMessages(['discount_type' => 'Fixed-amount discounts are not permitted by this policy.']);
        }
        if ($requestedValue <= 0) {
            throw ValidationException::withMessages(['requested_value' => 'Discount value must be greater than zero.']);
        }
        if ($discountType === 'percentage' && $requestedValue > 10000) {
            throw ValidationException::withMessages(['requested_value' => 'Percentage discount cannot exceed 100% (10,000 bps).']);
        }

        $effectiveDiscount = $this->calculateEffectiveDiscountPence($discountType, $requestedValue, $eligibleSubtotalPence);

        if ($effectiveDiscount > $eligibleSubtotalPence) {
            throw ValidationException::withMessages([
                'requested_value' => 'INSUFFICIENT_ELIGIBLE_BALANCE: Requested discount exceeds eligible subtotal.',
            ]);
        }

        if ($autoPromoDiscount > 0 && ! $policy->allow_promotion_stacking && ! $replaceAutoPromo) {
            throw ValidationException::withMessages([
                'promotion_conflict' => 'PROMOTION_CONFLICT: Manual discount cannot combine with active automatic promotion unless explicit replacement is selected.',
            ]);
        }

        // Offline grant bounds
        if ($isOffline) {
            if (! $policy->offline_enabled) {
                $this->recordAudit($businessId, $branchId, $input['device_id'] ?? null, null, $actorId, null, 'OFFLINE_AUTHORITY_REJECTED', 'DENIED', 'Offline manual discounts are disabled by policy.', $requestedValue, 0, $eligibleSubtotalPence, $eligibleSubtotalPence, $eligibleSubtotalPence, $policy->version_number);
                throw ValidationException::withMessages(['offline' => 'OFFLINE_AUTHORITY_REJECTED: Manual discounts are not permitted offline.']);
            }
            if ($discountType === 'percentage' && $policy->offline_max_percentage_bps !== null && $requestedValue > $policy->offline_max_percentage_bps) {
                throw ValidationException::withMessages(['offline' => 'OFFLINE_GRANT_EXCEEDED: Requested percentage exceeds offline grant limit.']);
            }
            if ($discountType === 'fixed_amount' && $policy->offline_max_fixed_pence !== null && $requestedValue > $policy->offline_max_fixed_pence) {
                throw ValidationException::withMessages(['offline' => 'OFFLINE_GRANT_EXCEEDED: Requested amount exceeds offline grant limit.']);
            }
        }

        $withinCashierLimit = $this->isWithinLimit(
            $discountType,
            $requestedValue,
            $policy->cashier_max_percentage_bps,
            $policy->cashier_max_fixed_pence
        );

        $withinSupervisorCeiling = $this->isWithinLimit(
            $discountType,
            $requestedValue,
            $policy->supervisor_max_percentage_bps,
            $policy->supervisor_max_fixed_pence
        );

        if (! $withinCashierLimit && ! $withinSupervisorCeiling) {
            $this->recordAudit($businessId, $branchId, $input['device_id'] ?? null, null, $actorId, null, 'SUPERVISOR_CEILING_EXCEEDED', 'DENIED', $reasonText ?: $reasonCategory, $requestedValue, 0, $eligibleSubtotalPence, $eligibleSubtotalPence, $eligibleSubtotalPence, $policy->version_number);
            throw ValidationException::withMessages([
                'requested_value' => 'SUPERVISOR_CEILING_EXCEEDED: Requested discount exceeds maximum supervisor ceiling.',
            ]);
        }

        $requiresApproval = ! $withinCashierLimit;
        $status = $requiresApproval ? self::STATUS_PENDING_APPROVAL : self::STATUS_APPLIED;
        $contextHash = $this->computeContextHash($input);

        return DB::transaction(function () use (
            $businessId,
            $branchId,
            $input,
            $policy,
            $actorId,
            $discountType,
            $requestedValue,
            $eligibleSubtotalPence,
            $effectiveDiscount,
            $reasonCategory,
            $reasonText,
            $contextHash,
            $status,
            $requiresApproval,
            $idempotencyKey
        ): RestaurantManualDiscountRequest {
            $req = RestaurantManualDiscountRequest::query()->create([
                'request_uid' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'device_id' => $input['device_id'] ?? null,
                'policy_id' => $policy->id,
                'policy_version' => $policy->version_number,
                'requested_by' => $actorId,
                'cart_reference' => (string) ($input['cart_reference'] ?? 'SIMULATOR'),
                'cart_version' => (int) ($input['cart_version'] ?? 1),
                'discount_type' => $discountType,
                'requested_value' => $requestedValue,
                'eligible_subtotal_pence' => $eligibleSubtotalPence,
                'effective_discount_pence' => $effectiveDiscount,
                'reason_category' => $reasonCategory,
                'reason_text' => $reasonText !== '' ? $reasonText : null,
                'context_hash' => $contextHash,
                'status' => $status,
                'requires_approval' => $requiresApproval,
                'applied_at' => $requiresApproval ? null : now(),
                'expires_at' => $requiresApproval ? now()->addSeconds($policy->approval_expiry_seconds) : null,
                'idempotency_key' => $idempotencyKey,
            ]);

            $resultingTotal = $requiresApproval ? $eligibleSubtotalPence : max(0, $eligibleSubtotalPence - $effectiveDiscount);
            $eventType = $requiresApproval ? 'APPROVAL_REQUESTED' : 'WITHIN_LIMIT_APPLIED';

            $this->recordAudit(
                $businessId,
                $branchId,
                $input['device_id'] ?? null,
                $req->id,
                $actorId,
                null,
                $eventType,
                $status,
                $reasonText !== '' ? $reasonText : $reasonCategory,
                $requestedValue,
                $requiresApproval ? 0 : $effectiveDiscount,
                $eligibleSubtotalPence,
                $eligibleSubtotalPence,
                $resultingTotal,
                $policy->version_number
            );

            return $req;
        });
    }

    public function approveRequest(RestaurantManualDiscountRequest $req, int $supervisorId): RestaurantManualDiscountRequest
    {
        return DB::transaction(function () use ($req, $supervisorId): RestaurantManualDiscountRequest {
            /** @var RestaurantManualDiscountRequest $locked */
            $locked = RestaurantManualDiscountRequest::query()->lockForUpdate()->findOrFail($req->id);

            if ($locked->status !== self::STATUS_PENDING_APPROVAL) {
                throw ValidationException::withMessages(['status' => "Request is in '{$locked->status}' state and cannot be approved."]);
            }

            if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                $locked->update(['status' => self::STATUS_EXPIRED]);
                $this->recordAudit($locked->business_id, $locked->branch_id, $locked->device_id, $locked->id, $locked->requested_by, $supervisorId, 'REQUEST_EXPIRED', self::STATUS_EXPIRED, 'Approval window expired.', $locked->requested_value, 0, $locked->eligible_subtotal_pence, $locked->eligible_subtotal_pence, $locked->eligible_subtotal_pence, $locked->policy_version);
                throw ValidationException::withMessages(['status' => 'REQUEST_EXPIRED: Approval window has expired.']);
            }

            $policy = $locked->policy;
            if (! $policy->allow_self_approval && (int) $locked->requested_by === $supervisorId) {
                throw ValidationException::withMessages(['approver' => 'SELF_APPROVAL_PROHIBITED: Requesting staff member cannot approve their own discount.']);
            }

            $locked->update([
                'status' => self::STATUS_APPROVED,
                'approved_by' => $supervisorId,
                'approved_at' => now(),
            ]);

            $this->recordAudit($locked->business_id, $locked->branch_id, $locked->device_id, $locked->id, $locked->requested_by, $supervisorId, 'APPROVAL_GRANTED', self::STATUS_APPROVED, $locked->reason_text ?? $locked->reason_category, $locked->requested_value, $locked->effective_discount_pence, $locked->eligible_subtotal_pence, $locked->eligible_subtotal_pence, $locked->eligible_subtotal_pence, $locked->policy_version);

            return $locked->fresh();
        });
    }

    public function applyApprovedRequest(RestaurantManualDiscountRequest $req, array $currentContext): RestaurantManualDiscountRequest
    {
        return DB::transaction(function () use ($req, $currentContext): RestaurantManualDiscountRequest {
            /** @var RestaurantManualDiscountRequest $locked */
            $locked = RestaurantManualDiscountRequest::query()->lockForUpdate()->findOrFail($req->id);

            if ($locked->status === self::STATUS_APPLIED) {
                return $locked;
            }

            if ($locked->status !== self::STATUS_APPROVED) {
                throw ValidationException::withMessages(['status' => "Request is in '{$locked->status}' state and cannot be applied."]);
            }

            if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                $locked->update(['status' => self::STATUS_EXPIRED]);
                throw ValidationException::withMessages(['status' => 'REQUEST_EXPIRED: Approved request has expired.']);
            }

            $currentHash = $this->computeContextHash($currentContext);
            if (! hash_equals($locked->context_hash, $currentHash)) {
                $locked->update(['status' => self::STATUS_INVALIDATED]);
                $this->recordAudit($locked->business_id, $locked->branch_id, $locked->device_id, $locked->id, $locked->requested_by, $locked->approved_by, 'APPROVAL_INVALIDATED', self::STATUS_INVALIDATED, 'Cart or pricing context changed after approval.', $locked->requested_value, 0, $locked->eligible_subtotal_pence, $locked->eligible_subtotal_pence, $locked->eligible_subtotal_pence, $locked->policy_version);

                return $locked->fresh();
            }

            $locked->update([
                'status' => self::STATUS_APPLIED,
                'applied_at' => now(),
            ]);

            $resultingTotal = max(0, $locked->eligible_subtotal_pence - $locked->effective_discount_pence);
            $this->recordAudit($locked->business_id, $locked->branch_id, $locked->device_id, $locked->id, $locked->requested_by, $locked->approved_by, 'DISCOUNT_APPLIED', self::STATUS_APPLIED, $locked->reason_text ?? $locked->reason_category, $locked->requested_value, $locked->effective_discount_pence, $locked->eligible_subtotal_pence, $locked->eligible_subtotal_pence, $resultingTotal, $locked->policy_version);

            return $locked->fresh();
        });
    }

    public function denyRequest(RestaurantManualDiscountRequest $req, int $supervisorId, string $denialReason): RestaurantManualDiscountRequest
    {
        $denialReason = trim($denialReason);
        if ($denialReason === '') {
            throw ValidationException::withMessages(['denial_reason' => 'A denial reason is required.']);
        }

        return DB::transaction(function () use ($req, $supervisorId, $denialReason): RestaurantManualDiscountRequest {
            /** @var RestaurantManualDiscountRequest $locked */
            $locked = RestaurantManualDiscountRequest::query()->lockForUpdate()->findOrFail($req->id);

            if ($locked->status !== self::STATUS_PENDING_APPROVAL) {
                throw ValidationException::withMessages(['status' => "Request is in '{$locked->status}' state and cannot be denied."]);
            }

            $locked->update([
                'status' => self::STATUS_DENIED,
                'denied_by' => $supervisorId,
                'denied_at' => now(),
                'denial_reason' => $denialReason,
            ]);

            $this->recordAudit($locked->business_id, $locked->branch_id, $locked->device_id, $locked->id, $locked->requested_by, $supervisorId, 'APPROVAL_DENIED', self::STATUS_DENIED, $denialReason, $locked->requested_value, 0, $locked->eligible_subtotal_pence, $locked->eligible_subtotal_pence, $locked->eligible_subtotal_pence, $locked->policy_version);

            return $locked->fresh();
        });
    }

    public function cancelRequest(RestaurantManualDiscountRequest $req, int $actorId): RestaurantManualDiscountRequest
    {
        return DB::transaction(function () use ($req, $actorId): RestaurantManualDiscountRequest {
            /** @var RestaurantManualDiscountRequest $locked */
            $locked = RestaurantManualDiscountRequest::query()->lockForUpdate()->findOrFail($req->id);

            if (! in_array($locked->status, [self::STATUS_PENDING_APPROVAL, self::STATUS_APPROVED, self::STATUS_APPLIED], true)) {
                throw ValidationException::withMessages(['status' => "Request in '{$locked->status}' state cannot be cancelled."]);
            }

            $previousStatus = $locked->status;
            $locked->update(['status' => self::STATUS_CANCELLED]);

            $eventType = $previousStatus === self::STATUS_APPLIED ? 'DISCOUNT_REMOVED' : 'REQUEST_CANCELLED';
            $this->recordAudit($locked->business_id, $locked->branch_id, $locked->device_id, $locked->id, $actorId, $locked->approved_by, $eventType, self::STATUS_CANCELLED, 'Cancelled/removed by staff.', $locked->requested_value, 0, $locked->eligible_subtotal_pence, max(0, $locked->eligible_subtotal_pence - $locked->effective_discount_pence), $locked->eligible_subtotal_pence, $locked->policy_version);

            return $locked->fresh();
        });
    }

    private function resolveActivePolicy(string $businessId, ?string $branchId): ?RestaurantManualDiscountPolicy
    {
        $query = RestaurantManualDiscountPolicy::query()
            ->where('business_id', $businessId)
            ->where('status', 'active')
            ->whereNull('archived_at');

        if ($branchId !== null) {
            $branchPolicy = (clone $query)->where('branch_id', $branchId)->orderByDesc('version_number')->first();
            if ($branchPolicy) {
                return $branchPolicy;
            }
        }

        return $query->whereNull('branch_id')->orderByDesc('version_number')->first();
    }

    private function isWithinLimit(string $type, int $requestedValue, ?int $maxBps, ?int $maxFixedPence): bool
    {
        if ($type === 'percentage') {
            return $maxBps !== null && $requestedValue <= $maxBps;
        }

        return $maxFixedPence !== null && $requestedValue <= $maxFixedPence;
    }

    private function validateReason(string $category, string $text): void
    {
        if ($category === '') {
            throw ValidationException::withMessages(['reason_category' => 'A discount reason category is required.']);
        }
        if (strcasecmp($category, 'Other') === 0 && $text === '') {
            throw ValidationException::withMessages(['reason_text' => 'Explanatory text is required when Other is selected.']);
        }
    }

    private function recordAudit(
        string $businessId,
        ?string $branchId,
        ?string $deviceId,
        ?int $requestId,
        ?int $actorId,
        ?int $approverId,
        string $eventType,
        string $decision,
        ?string $reason,
        int $requestedValue,
        int $effectiveDiscountPence,
        int $eligibleSubtotalPence,
        int $previousTotalPence,
        int $resultingTotalPence,
        ?int $policyVersion
    ): void {
        RestaurantManualDiscountAudit::query()->create([
            'audit_uid' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'device_id' => $deviceId,
            'request_id' => $requestId,
            'actor_id' => $actorId,
            'approver_id' => $approverId,
            'event_type' => $eventType,
            'decision' => $decision,
            'reason' => $reason,
            'requested_value' => $requestedValue,
            'effective_discount_pence' => $effectiveDiscountPence,
            'eligible_subtotal_pence' => $eligibleSubtotalPence,
            'previous_total_pence' => $previousTotalPence,
            'resulting_total_pence' => $resultingTotalPence,
            'policy_version' => $policyVersion,
            'occurred_at' => now(),
        ]);
    }
}
