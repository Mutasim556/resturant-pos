<?php

declare(strict_types=1);

namespace Modules\Business\Services;

/**
 * R054: Integrates one-time schedule evaluation with R052 thresholds, R053 caps,
 * and administrative lifecycle separation (draft/paused/withdrawn vs published).
 */
class PromotionScheduleEvaluator
{
    public function __construct(
        private readonly PromotionScheduleStatusResolver $statusResolver,
        private readonly PromotionCapEvaluator $capEvaluator
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function evaluate(array $lines, array $rule, array $context = []): array
    {
        $lifecycle = (string) ($rule['lifecycle_status'] ?? 'published');
        $allowDraftPreview = (bool) ($context['allow_draft_preview'] ?? false);
        $trustedTimeAvailable = (bool) ($context['trusted_time_available'] ?? true);
        $evaluationInstantUtc = isset($context['evaluation_instant_utc'])
            ? (string) $context['evaluation_instant_utc']
            : gmdate('Y-m-d\TH:i:s\Z');

        $operationalAllowed = $lifecycle === 'published';
        $previewAllowed = $operationalAllowed || ($lifecycle === 'draft' && $allowDraftPreview);

        $schedule = (array) ($rule['schedule'] ?? ['schedule_mode' => PromotionScheduleValidator::MODE_NO_RESTRICTION]);
        $scheduleStatus = $this->statusResolver->resolve($schedule, $evaluationInstantUtc, $trustedTimeAvailable);

        if (!$scheduleStatus['eligible']) {
            return [
                'eligible' => false,
                'operational_eligible' => false,
                'reason_code' => $scheduleStatus['reason_code'],
                'temporal_status' => $scheduleStatus['temporal_status'],
                'lifecycle_status' => $lifecycle,
                'raw_discount_pence' => 0,
                'final_discount_pence' => 0,
                'capped_by' => [],
                'effective_percentage_bps' => 0,
                'discounted_quantity' => 0,
                'eligible_subtotal_pence' => 0,
                'final_subtotal_pence' => 0,
                'schedule_evaluation' => $scheduleStatus,
            ];
        }

        if (!$previewAllowed) {
            return [
                'eligible' => false,
                'operational_eligible' => false,
                'reason_code' => 'LIFECYCLE_BLOCKED',
                'temporal_status' => $scheduleStatus['temporal_status'],
                'lifecycle_status' => $lifecycle,
                'raw_discount_pence' => 0,
                'final_discount_pence' => 0,
                'capped_by' => [],
                'effective_percentage_bps' => 0,
                'discounted_quantity' => 0,
                'eligible_subtotal_pence' => 0,
                'final_subtotal_pence' => 0,
                'schedule_evaluation' => $scheduleStatus,
            ];
        }

        // Strip 'schedule' before passing to PromotionCapEvaluator (which rejects R054+ if passed directly)
        $capRule = $rule;
        unset($capRule['schedule'], $capRule['lifecycle_status']);

        $capResult = $this->capEvaluator->evaluate($lines, $capRule, $context);

        return array_merge($capResult, [
            'operational_eligible' => $operationalAllowed && (bool) $capResult['eligible'],
            'temporal_status' => $scheduleStatus['temporal_status'],
            'lifecycle_status' => $lifecycle,
            'schedule_evaluation' => $scheduleStatus,
        ]);
    }
}
