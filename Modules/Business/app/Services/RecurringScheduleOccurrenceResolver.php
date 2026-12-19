<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * R055: Resolves all valid UTC occurrence intervals anchored on a given restaurant-local date,
 * applying special date overrides, holiday-only rules, all-day/overnight windows, DST policies,
 * and effective date range clipping.
 */
class RecurringScheduleOccurrenceResolver
{
    public function __construct(
        private readonly LocalScheduleTimeResolver $timeResolver,
        private readonly HolidayCalendarResolver $holidayResolver
    ) {}

    /**
     * @param  array<string, mixed>  $schedule
     * @return array<string, mixed>
     */
    public function resolveForAnchorDate(string $anchorDate, array $schedule): array
    {
        $timezone = (string) ($schedule['timezone'] ?? 'Europe/London');
        $mode = (string) ($schedule['schedule_mode'] ?? 'daily');
        $missingPolicy = (string) ($schedule['missing_time_policy'] ?? 'skip');
        $repeatedPolicy = $schedule['repeated_time_policy'] ?? null;

        $anchorDt = new DateTimeImmutable($anchorDate, new DateTimeZone($timezone));
        $isoWeekday = (int) $anchorDt->format('N'); // 1 (Mon) .. 7 (Sun)

        // Check special date override for this anchor date
        $overrides = (array) ($schedule['special_overrides'] ?? []);
        $hasOverride = array_key_exists($anchorDate, $overrides);

        if ($hasOverride) {
            $override = (array) $overrides[$anchorDate];
            if (!empty($override['no_occurrence'])) {
                return ['status' => 'resolved', 'occurrences' => [], 'skipped' => []];
            }
            $windows = (array) ($override['windows'] ?? []);
            $allDay = (bool) ($override['all_day'] ?? false);
        } else {
            if ($mode === RecurringScheduleValidator::MODE_SELECTED_WEEKDAYS) {
                $weekdays = (array) ($schedule['weekdays'] ?? []);
                if (!in_array($isoWeekday, $weekdays, true)) {
                    return ['status' => 'resolved', 'occurrences' => [], 'skipped' => []];
                }
            } elseif ($mode === RecurringScheduleValidator::MODE_HOLIDAY_ONLY) {
                $holidayCheck = $this->holidayResolver->isHoliday(
                    $anchorDate,
                    $schedule['holiday_calendar'] ?? null
                );
                if ($holidayCheck['status'] === 'coverage_unavailable') {
                    return [
                        'status' => 'coverage_unavailable',
                        'reason_code' => 'CALENDAR_COVERAGE_UNAVAILABLE',
                        'occurrences' => [],
                        'skipped' => [],
                    ];
                }
                if (!$holidayCheck['is_holiday']) {
                    return ['status' => 'resolved', 'occurrences' => [], 'skipped' => []];
                }
            }

            $allDay = (bool) ($schedule['all_day'] ?? false);
            $windows = (array) ($schedule['windows'] ?? []);
        }

        if ($allDay) {
            $windows = [[
                'window_id' => 'all_day',
                'start_time' => '00:00',
                'end_time' => '00:00',
                'ends_following_day' => true,
            ]];
        }

        // Effective date range bounds in UTC
        $effStartTs = null;
        if (!empty($schedule['effective_start_date'])) {
            $effStart = $this->timeResolver->resolve((string) $schedule['effective_start_date'], '00:00', $timezone, 'first');
            if ($effStart['status'] === 'valid') {
                $effStartTs = (int) $effStart['utc_timestamp_seconds'];
            }
        }

        $effEndTs = null;
        if (!empty($schedule['effective_end_date'])) {
            $nextAfterEnd = (new DateTimeImmutable((string) $schedule['effective_end_date']))->modify('+1 day')->format('Y-m-d');
            $effEnd = $this->timeResolver->resolve($nextAfterEnd, '00:00', $timezone, 'first');
            if ($effEnd['status'] === 'valid') {
                $effEndTs = (int) $effEnd['utc_timestamp_seconds'];
            }
        }

        $occurrences = [];
        $skipped = [];

        foreach ($windows as $idx => $w) {
            $windowId = (string) ($w['window_id'] ?? "win_{$idx}");
            $startTime = (string) ($w['start_time'] ?? '00:00');
            $endTime = (string) ($w['end_time'] ?? '00:00');
            $endsNextDay = (bool) ($w['ends_following_day'] ?? false);
            $endDate = $endsNextDay ? $anchorDt->modify('+1 day')->format('Y-m-d') : $anchorDate;

            $startRes = $this->timeResolver->resolve(
                $anchorDate,
                $startTime,
                $timezone,
                is_string($repeatedPolicy) ? $repeatedPolicy : null
            );

            $endRes = $this->timeResolver->resolve(
                $endDate,
                $endTime,
                $timezone,
                is_string($repeatedPolicy) ? $repeatedPolicy : null
            );

            if ($startRes['status'] !== 'valid' || $endRes['status'] !== 'valid') {
                $reason = $startRes['status'] !== 'valid' ? $startRes['status'] : $endRes['status'];
                if ($missingPolicy === 'skip' && $reason === 'missing_dst_time') {
                    $skipped[] = ['window_id' => $windowId, 'anchor_date' => $anchorDate, 'reason' => 'missing_dst_time'];
                    continue;
                }
                return [
                    'status' => 'unresolved',
                    'reason_code' => strtoupper((string) $reason),
                    'occurrences' => [],
                    'skipped' => $skipped,
                ];
            }

            $startTs = (int) $startRes['utc_timestamp_seconds'];
            $endTs = (int) $endRes['utc_timestamp_seconds'];

            if ($effStartTs !== null) {
                $startTs = max($startTs, $effStartTs);
            }
            if ($effEndTs !== null) {
                $endTs = min($endTs, $effEndTs);
            }

            if ($endTs > $startTs) {
                $occurrences[] = [
                    'window_id' => $windowId,
                    'anchor_date' => $anchorDate,
                    'start_ts' => $startTs,
                    'end_ts' => $endTs,
                    'start_utc' => gmdate('Y-m-d\TH:i:s\Z', $startTs),
                    'end_utc' => gmdate('Y-m-d\TH:i:s\Z', $endTs),
                    'elapsed_duration_seconds' => $endTs - $startTs,
                    'overridden' => $hasOverride,
                ];
            }
        }

        return [
            'status' => 'resolved',
            'occurrences' => $occurrences,
            'skipped' => $skipped,
        ];
    }
}
