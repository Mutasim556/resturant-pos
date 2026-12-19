<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * R055: Bounded next-occurrence resolver (does not generate infinite future records).
 */
class NextPromotionOccurrenceResolver
{
    public function __construct(
        private readonly RecurringScheduleOccurrenceResolver $occurrenceResolver
    ) {}

    /**
     * @param  array<string, mixed>  $schedule
     * @return array<string, mixed>
     */
    public function resolveNext(
        array $schedule,
        string $evaluationInstantUtc,
        bool $trustedTimeAvailable = true,
        int $maxDays = 366,
    ): array {
        if (!$trustedTimeAvailable) {
            return ['status' => 'trusted_time_unavailable', 'next_occurrence' => null];
        }

        $timezone = (string) ($schedule['timezone'] ?? 'Europe/London');
        $tz = new DateTimeZone($timezone);
        $evalDt = new DateTimeImmutable($evaluationInstantUtc, new DateTimeZone('UTC'));
        $evalTs = $evalDt->getTimestamp();
        $localStart = $evalDt->setTimezone($tz)->modify('-1 day');
        $blackouts = (array) ($schedule['blackout_dates'] ?? []);

        for ($d = 0; $d <= $maxDays; $d++) {
            $anchorDate = $localStart->modify("+{$d} days")->format('Y-m-d');
            if (in_array($anchorDate, $blackouts, true)) {
                continue;
            }

            $res = $this->occurrenceResolver->resolveForAnchorDate($anchorDate, $schedule);
            if ($res['status'] === 'coverage_unavailable') {
                return ['status' => 'coverage_unavailable', 'next_occurrence' => null];
            }

            foreach ($res['occurrences'] as $occ) {
                if ($occ['start_ts'] > $evalTs) {
                    return [
                        'status' => 'found',
                        'next_occurrence' => $occ,
                    ];
                }
            }
        }

        return ['status' => 'search_horizon_reached', 'next_occurrence' => null];
    }
}
