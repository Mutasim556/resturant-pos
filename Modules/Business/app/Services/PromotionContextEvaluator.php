<?php

declare(strict_types=1);

namespace Modules\Business\Services;

/**
 * R058: Evaluates Branch, Terminal, Sales Channel, Order Type, Customer Identity,
 * Customer Group, Verified First-Order, and Delivery Eligibility conditions.
 *
 * Unknown or unavailable offline identity/membership/history/delivery evidence
 * is explicitly denied (never converted into eligibility).
 */
class PromotionContextEvaluator
{
    public function __construct(
        private readonly PromotionCapEvaluator $capEvaluator
    ) {}

    /**
     * @param  array<string, mixed>  $conditions
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function evaluateContext(array $conditions, array $context): array
    {
        $outcomes = [];

        // 1. Branch scope
        $branchRes = $this->evaluateIncludeExclude(
            $context['branch_id'] ?? null,
            $conditions['included_branch_ids'] ?? null,
            $conditions['excluded_branch_ids'] ?? [],
            'BRANCH_NOT_ELIGIBLE',
            'BRANCH_UNKNOWN'
        );
        $outcomes['branch'] = $branchRes;
        if (!$branchRes['satisfied']) {
            return $this->failed($branchRes['reason_code'], $outcomes);
        }

        // 2. Terminal scope (and branch ownership check)
        if (!empty($conditions['included_terminal_ids']) || !empty($conditions['excluded_terminal_ids'])) {
            $terminalId = $context['terminal_id'] ?? null;
            if ($terminalId !== null && isset($context['terminal_branch_id'], $context['branch_id'])) {
                if ((string) $context['terminal_branch_id'] !== (string) $context['branch_id']) {
                    $outcomes['terminal'] = ['satisfied' => false, 'reason_code' => 'TERMINAL_BRANCH_MISMATCH'];
                    return $this->failed('TERMINAL_BRANCH_MISMATCH', $outcomes);
                }
            }
            $termRes = $this->evaluateIncludeExclude(
                $terminalId,
                $conditions['included_terminal_ids'] ?? null,
                $conditions['excluded_terminal_ids'] ?? [],
                'TERMINAL_NOT_ELIGIBLE',
                'TERMINAL_UNKNOWN'
            );
            $outcomes['terminal'] = $termRes;
            if (!$termRes['satisfied']) {
                return $this->failed($termRes['reason_code'], $outcomes);
            }
        }

        // 3. Sales Channel (independent of order type)
        $channelRes = $this->evaluateIncludeExclude(
            $context['sales_channel'] ?? null,
            $conditions['included_channels'] ?? null,
            $conditions['excluded_channels'] ?? [],
            'CHANNEL_NOT_ELIGIBLE',
            'CHANNEL_UNKNOWN'
        );
        $outcomes['sales_channel'] = $channelRes;
        if (!$channelRes['satisfied']) {
            return $this->failed($channelRes['reason_code'], $outcomes);
        }

        // 4. Order Type / Fulfilment
        $orderTypeRes = $this->evaluateIncludeExclude(
            $context['order_type'] ?? null,
            $conditions['included_order_types'] ?? null,
            $conditions['excluded_order_types'] ?? [],
            'ORDER_TYPE_NOT_ELIGIBLE',
            'ORDER_TYPE_UNKNOWN'
        );
        $outcomes['order_type'] = $orderTypeRes;
        if (!$orderTypeRes['satisfied']) {
            return $this->failed($orderTypeRes['reason_code'], $outcomes);
        }

        // 5. Customer Identity & Groups
        $requiresIdentity = (bool) ($conditions['requires_verified_identity'] ?? false);
        $includedGroups = $conditions['included_customer_group_ids'] ?? null;
        $excludedGroups = (array) ($conditions['excluded_customer_group_ids'] ?? []);
        $requiresFirstOrder = (bool) ($conditions['requires_first_order'] ?? false);

        $needsCustomer = $requiresIdentity || $includedGroups !== null || $excludedGroups !== [] || $requiresFirstOrder;
        $customerId = $context['verified_customer_id'] ?? null;
        $identityVerified = (bool) ($context['identity_verified'] ?? ($customerId !== null && $customerId !== ''));

        if ($needsCustomer && !$identityVerified) {
            $outcomes['customer_identity'] = ['satisfied' => false, 'reason_code' => 'IDENTITY_UNVERIFIED'];
            return $this->failed('IDENTITY_UNVERIFIED', $outcomes);
        }

        if ($includedGroups !== null || $excludedGroups !== []) {
            $membershipVerified = (bool) ($context['membership_verified'] ?? false);
            if (!$membershipVerified) {
                $outcomes['customer_groups'] = ['satisfied' => false, 'reason_code' => 'MEMBERSHIP_UNVERIFIED'];
                return $this->failed('MEMBERSHIP_UNVERIFIED', $outcomes);
            }

            $customerGroups = array_map('strval', (array) ($context['customer_group_ids'] ?? []));
            foreach ($excludedGroups as $ex) {
                if (in_array((string) $ex, $customerGroups, true)) {
                    $outcomes['customer_groups'] = ['satisfied' => false, 'reason_code' => 'CUSTOMER_GROUP_EXCLUDED'];
                    return $this->failed('CUSTOMER_GROUP_EXCLUDED', $outcomes);
                }
            }

            if ($includedGroups !== null) {
                $inc = array_map('strval', (array) $includedGroups);
                if ($inc === []) {
                    $outcomes['customer_groups'] = ['satisfied' => false, 'reason_code' => 'CUSTOMER_GROUP_NOT_ELIGIBLE'];
                    return $this->failed('CUSTOMER_GROUP_NOT_ELIGIBLE', $outcomes);
                }
                $matchMode = (string) ($conditions['group_match_mode'] ?? 'any');
                $matched = $matchMode === 'all'
                    ? count(array_intersect($inc, $customerGroups)) === count($inc)
                    : count(array_intersect($inc, $customerGroups)) > 0;

                if (!$matched) {
                    $outcomes['customer_groups'] = ['satisfied' => false, 'reason_code' => 'CUSTOMER_GROUP_NOT_ELIGIBLE'];
                    return $this->failed('CUSTOMER_GROUP_NOT_ELIGIBLE', $outcomes);
                }
            }
            $outcomes['customer_groups'] = ['satisfied' => true, 'reason_code' => 'SATISFIED'];
        }

        // 6. Verified First-Order Eligibility
        if ($requiresFirstOrder) {
            if (!($context['order_history_available'] ?? false)) {
                $outcomes['first_order'] = ['satisfied' => false, 'reason_code' => 'ORDER_HISTORY_UNAVAILABLE'];
                return $this->failed('ORDER_HISTORY_UNAVAILABLE', $outcomes);
            }
            if ((int) ($context['prior_completed_orders'] ?? 0) > 0) {
                $outcomes['first_order'] = ['satisfied' => false, 'reason_code' => 'NOT_FIRST_ORDER'];
                return $this->failed('NOT_FIRST_ORDER', $outcomes);
            }
            $outcomes['first_order'] = ['satisfied' => true, 'reason_code' => 'SATISFIED'];
        }

        // 7. Delivery Serviceability
        if (!empty($conditions['requires_delivery_serviceability'])) {
            if (!($context['delivery_provider_available'] ?? false)) {
                $outcomes['delivery'] = ['satisfied' => false, 'reason_code' => 'DELIVERY_ELIGIBILITY_UNAVAILABLE'];
                return $this->failed('DELIVERY_ELIGIBILITY_UNAVAILABLE', $outcomes);
            }
            if (!($context['delivery_serviceable'] ?? false)) {
                $outcomes['delivery'] = ['satisfied' => false, 'reason_code' => 'DELIVERY_UNSERVICEABLE'];
                return $this->failed('DELIVERY_UNSERVICEABLE', $outcomes);
            }
            $outcomes['delivery'] = ['satisfied' => true, 'reason_code' => 'SATISFIED'];
        }

        return [
            'eligible' => true,
            'reason_code' => 'CONTEXT_SATISFIED',
            'condition_outcomes' => $outcomes,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function evaluateWithBasket(array $lines, array $rule, array $context): array
    {
        $conditions = (array) ($rule['context_conditions'] ?? []);
        $ctxResult = $this->evaluateContext($conditions, $context);
        if (!$ctxResult['eligible']) {
            return array_merge($ctxResult, [
                'final_discount_pence' => 0,
                'final_subtotal_pence' => 0,
            ]);
        }

        $capRule = $rule;
        unset($capRule['context_conditions']);

        $capResult = $this->capEvaluator->evaluate($lines, $capRule, $context);

        return array_merge($capResult, [
            'condition_outcomes' => $ctxResult['condition_outcomes'],
        ]);
    }

    /**
     * @param  array<int, mixed>|null  $included
     * @param  array<int, mixed>  $excluded
     * @return array<string, mixed>
     */
    private function evaluateIncludeExclude(
        mixed $actual,
        ?array $included,
        array $excluded,
        string $notEligibleCode,
        string $unknownCode,
    ): array {
        if ($included === null && $excluded === []) {
            return ['satisfied' => true, 'reason_code' => 'UNRESTRICTED'];
        }

        if ($actual === null || $actual === '') {
            return ['satisfied' => false, 'reason_code' => $unknownCode];
        }

        $actualStr = (string) $actual;
        $excludedStrs = array_map('strval', $excluded);
        if (in_array($actualStr, $excludedStrs, true)) {
            return ['satisfied' => false, 'reason_code' => $notEligibleCode];
        }

        if ($included !== null) {
            $includedStrs = array_map('strval', $included);
            if ($includedStrs === [] || !in_array($actualStr, $includedStrs, true)) {
                return ['satisfied' => false, 'reason_code' => $notEligibleCode];
            }
        }

        return ['satisfied' => true, 'reason_code' => 'SATISFIED'];
    }

    /**
     * @param  array<string, mixed>  $outcomes
     * @return array<string, mixed>
     */
    private function failed(string $reasonCode, array $outcomes): array
    {
        return [
            'eligible' => false,
            'reason_code' => $reasonCode,
            'condition_outcomes' => $outcomes,
        ];
    }
}
