<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * R055: Authoritative evaluator for recurring promotions with precedence:
 * 1. Trusted time check
 * 2. Schedule validation
 * 3. Actual-date blackout check (overrides overnight continuation at 00:00)
 * 4. Yesterday (overnight) + Today occurrence resolution (union, single reward)
 * 5. Lifecycle separation & R052/R053 reward + cap calculation
 */
class RecurringPromotionEvaluator
{
    public function __construct(
        private readonly RecurringScheduleValidator $validator,
        private readonly RecurringScheduleOccurrenceResolver $occurrenceResolver,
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
        $trustedTimeAvailable = (bool) ($context['trusted_time_available'] ?? true);
        $evalUtc = isset($context['evaluation_instant_utc'])
            ? (string) $context['evaluation_instant_utc']
            : gmdate('Y-m-d\TH:i:s\Z');

        if (!$trustedTimeAvailable || $evalUtc === '') {
            return $this->blocked('TRUSTED_TIME_UNAVAILABLE', 'trusted_time_unavailable');
        }

        $schedule = (array) ($rule['schedule'] ?? []);
        $validation = $this->validator->validate($schedule);
        if (!$validation['valid']) {
            return $this->blocked((string) $validation['reason_code'], 'invalid_schedule');
        }

        $timezone = (string) ($schedule['timezone'] ?? 'Europe/London');
        $tz = new DateTimeZone($timezone);
        $evalDtUtc = new DateTimeImmutable($evalUtc, new DateTimeZone('UTC'));
        $evalTs = $evalDtUtc->getTimestamp();
        $evalLocal = $evalDtUtc->setTimezone($tz);

        $todayLocalDate = $evalLocal->format('Y-m-d');
        $yesterdayLocalDate = $evalLocal->modify('-1 day')->format('Y-m-d');

        // Actual-date blackout check (blackout wins over overnight continuation & overrides)
        $blackouts = (array) ($schedule['blackout_dates'] ?? []);
        if (in_array($todayLocalDate, $blackouts, true)) {
            return $this->blocked('BLACKOUT_DATE', 'blackout', ['local_date' => $todayLocalDate]);
        }

        $matchingOccurrences = [];
        foreach ([$yesterdayLocalDate, $todayLocalDate] as $anchorDate) {
            $res = $this->occurrenceResolver->resolveForAnchorDate($anchorDate, $schedule);
            if ($res['status'] === 'coverage_unavailable') {
                return $this->blocked('CALENDAR_COVERAGE_UNAVAILABLE', 'coverage_unavailable');
            }
            if ($res['status'] === 'unresolved') {
                return $this->blocked((string) ($res['reason_code'] ?? 'UNRESOLVED_OCCURRENCE'), 'unresolved');
            }

            foreach ($res['occurrences'] as $occ) {
                if ($evalTs >= $occ['start_ts'] && $evalTs < $occ['end_ts']) {
                    $matchingOccurrences[] = $occ;
                }
            }
        }

        if ($matchingOccurrences === []) {
            return $this->blocked('OUTSIDE_RECURRENCE', 'outside_schedule', ['local_date' => $todayLocalDate]);
        }

        $lifecycle = (string) ($rule['lifecycle_status'] ?? 'published');
        $allowDraftPreview = (bool) ($context['allow_draft_preview'] ?? false);
        $operationalAllowed = $lifecycle === 'published';
        $previewAllowed = $operationalAllowed || ($lifecycle === 'draft' && $allowDraftPreview);

        if (!$previewAllowed) {
            return $this->blocked('LIFECYCLE_BLOCKED', 'within_schedule');
        }

        $capRule = $rule;
        unset($capRule['schedule'], $capRule['lifecycle_status']);
        $capResult = $this->capEvaluator->evaluate($lines, $capRule, $context);

        return array_merge($capResult, [
            'operational_eligible' => $operationalAllowed && (bool) $capResult['eligible'],
            'temporal_status' => 'within_schedule',
            'lifecycle_status' => $lifecycle,
            'matching_occurrences' => $matchingOccurrences,
            'local_date' => $todayLocalDate,
            'timezone' => $timezone,
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function blocked(string $reasonCode, string $temporalStatus, array $extra = []): array
    {
        return array_merge([
            'eligible' => false,
            'operational_eligible' => false,
            'reason_code' => $reasonCode,
            'temporal_status' => $temporalStatus,
            'raw_discount_pence' => 0,
            'final_discount_pence' => 0,
            'capped_by' => [],
            'effective_percentage_bps' => 0,
            'discounted_quantity' => 0,
            'eligible_subtotal_pence' => 0,
            'final_subtotal_pence' => 0,
            'matching_occurrences' => [],
        ], $extra);
    }
}
