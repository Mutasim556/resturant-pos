<?php

namespace Modules\Business\Services;

use Illuminate\Validation\ValidationException;
use Modules\Business\Models\RestaurantCategory;
use Modules\Business\Models\RestaurantProduct;
use Modules\Business\Models\RestaurantPromotionVersion;

class PromotionRuleValidator
{
    public const SCHEMA_VERSION = '1.0.0';
    public const ALLOWED_CONDITION_TYPES = [
        'and',
        'or',
        'min_spend',
        'max_spend',
        'min_qty',
        'max_qty',
        'branch',
        'channel',
        'supply_context',
        'coupon_required',
        'schedule',
    ];

    public function validateVersionPayload(string $businessId, array $payload): array
    {
        $findings = [];

        $schemaVersion = $payload['schema_version'] ?? self::SCHEMA_VERSION;
        if ($schemaVersion !== self::SCHEMA_VERSION) {
            $findings[] = ['severity' => 'error', 'code' => 'UNSUPPORTED_SCHEMA_VERSION', 'message' => "Unsupported schema version '{$schemaVersion}'."];
        }

        // Validate reward bounds
        $reward = $payload['rewards'] ?? [];
        $rewardType = $reward['type'] ?? 'percentage';
        if ($rewardType === 'percentage') {
            $bps = (int) ($reward['percentage_bps'] ?? 0);
            if ($bps < 0 || $bps > 10000) {
                $findings[] = ['severity' => 'error', 'code' => 'INVALID_PERCENTAGE_BOUNDS', 'message' => 'Percentage reward must be between 0 and 10,000 basis points (0%–100%).'];
            }
        } elseif ($rewardType === 'fixed_amount') {
            $pence = (int) ($reward['amount_pence'] ?? 0);
            if ($pence < 0 || $pence > MoneyPence::MAX_SAFE_PENCE) {
                $findings[] = ['severity' => 'error', 'code' => 'INVALID_MONETARY_REWARD', 'message' => 'Fixed monetary reward must be non-negative integer pence.'];
            }
        }

        // Validate spend thresholds
        $conditions = $payload['conditions'] ?? [];
        $minSpend = $conditions['min_spend_pence'] ?? null;
        $maxSpend = $conditions['max_spend_pence'] ?? null;
        if ($minSpend !== null && $maxSpend !== null && (int) $minSpend > (int) $maxSpend) {
            $findings[] = ['severity' => 'error', 'code' => 'INVALID_SPEND_THRESHOLDS', 'message' => 'Minimum spend cannot exceed maximum spend.'];
        }

        // Validate declarative condition tree (no eval, allowlisted types only)
        foreach ($conditions['rules'] ?? [] as $rule) {
            $type = $rule['type'] ?? '';
            if (! in_array($type, self::ALLOWED_CONDITION_TYPES, true)) {
                $findings[] = ['severity' => 'error', 'code' => 'UNKNOWN_CONDITION_TYPE', 'message' => "Unsupported condition type '{$type}'."];
            }
        }

        // Validate target ownership
        $targets = $payload['targets'] ?? [];
        foreach ($targets['product_ids'] ?? [] as $pid) {
            $exists = RestaurantProduct::query()->where('business_id', $businessId)->where('id', $pid)->exists();
            if (! $exists) {
                $findings[] = ['severity' => 'error', 'code' => 'INVALID_TARGET_PRODUCT', 'message' => "Product '{$pid}' does not belong to this business."];
            }
        }
        foreach ($targets['category_ids'] ?? [] as $cid) {
            $exists = RestaurantCategory::query()->where('business_id', $businessId)->where('id', $cid)->exists();
            if (! $exists) {
                $findings[] = ['severity' => 'error', 'code' => 'INVALID_TARGET_CATEGORY', 'message' => "Category '{$cid}' does not belong to this business."];
            }
        }

        // Validate stacking & precedence fields
        $policy = strtoupper((string) ($payload['combination_policy'] ?? 'NON_STACKABLE'));
        if (! in_array($policy, ['NON_STACKABLE', 'STACKABLE', 'EXCLUSIVE'], true)) {
            $findings[] = ['severity' => 'error', 'code' => 'INVALID_COMBINATION_POLICY', 'message' => "Unsupported combination policy '{$policy}'."];
        }

        $basis = strtoupper((string) ($payload['discount_basis'] ?? 'REMAINING_ELIGIBLE'));
        if (! in_array($basis, ['ORIGINAL_ELIGIBLE', 'REMAINING_ELIGIBLE'], true)) {
            $findings[] = ['severity' => 'error', 'code' => 'INVALID_DISCOUNT_BASIS', 'message' => "Unsupported discount basis '{$basis}'."];
        }

        $priority = (int) ($payload['priority'] ?? 100);
        if ($priority < 0 || $priority > 100000) {
            $findings[] = ['severity' => 'error', 'code' => 'INVALID_PRIORITY', 'message' => 'Priority must be between 0 and 100,000.'];
        }

        $maxDiscount = $payload['caps']['max_discount_pence'] ?? null;
        if ($maxDiscount !== null && ((int) $maxDiscount < 0 || (int) $maxDiscount > MoneyPence::MAX_SAFE_PENCE)) {
            $findings[] = ['severity' => 'error', 'code' => 'INVALID_MAX_DISCOUNT_CAP', 'message' => 'Maximum discount cap must be non-negative integer pence.'];
        }

        $selfId = isset($payload['promotion_id']) ? (string) $payload['promotion_id'] : null;
        $compatibleIds = $payload['compatible_promotion_ids'] ?? [];
        foreach ($compatibleIds as $cid) {
            if ($selfId !== null && (string) $cid === $selfId) {
                $findings[] = ['severity' => 'error', 'code' => 'SELF_STACKING_FORBIDDEN', 'message' => 'A promotion cannot list itself as a compatible promotion.'];
            }
        }

        $errors = array_values(array_filter($findings, static fn ($f) => $f['severity'] === 'error'));
        if (count($errors) > 0) {
            throw ValidationException::withMessages([
                'rules' => array_column($errors, 'message'),
            ]);
        }

        return [
            'is_structurally_valid' => true,
            'findings' => $findings,
            'operational_status' => 'calculation_engine_pending_r050_r057',
        ];
    }

    public function assertMutable(RestaurantPromotionVersion $version): void
    {
        if ($version->is_immutable) {
            throw ValidationException::withMessages([
                'version' => 'IMMUTABLE_VERSION: Historical or published promotion versions cannot be modified directly.',
            ]);
        }
    }

    public function assertPublishable(RestaurantPromotionVersion $version): void
    {
        throw ValidationException::withMessages([
            'publish' => 'UNSUPPORTED_OPERATIONAL_CAPABILITY: Promotion calculation engines are scheduled for R050–R057. Campaigns remain non-operational drafts in R049.',
        ]);
    }
}
