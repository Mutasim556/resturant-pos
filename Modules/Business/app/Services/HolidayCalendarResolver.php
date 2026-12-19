<?php

declare(strict_types=1);

namespace Modules\Business\Services;

/**
 * R055: Resolves holiday status for a restaurant-local date against a versioned holiday calendar.
 */
class HolidayCalendarResolver
{
    /**
     * @param  array<string, mixed>|null  $calendar
     * @return array<string, mixed>
     */
    public function isHoliday(string $localDate, ?array $calendar): array
    {
        if ($calendar === null || empty($calendar['coverage_start']) || empty($calendar['coverage_end'])) {
            return [
                'status' => 'coverage_unavailable',
                'is_holiday' => false,
                'reason_code' => 'CALENDAR_COVERAGE_UNAVAILABLE',
            ];
        }

        $covStart = (string) $calendar['coverage_start'];
        $covEnd = (string) $calendar['coverage_end'];

        if ($localDate < $covStart || $localDate > $covEnd) {
            return [
                'status' => 'coverage_unavailable',
                'is_holiday' => false,
                'reason_code' => 'CALENDAR_COVERAGE_UNAVAILABLE',
            ];
        }

        $dates = (array) ($calendar['dates'] ?? []);
        if (in_array($localDate, $dates, true)) {
            return [
                'status' => 'resolved',
                'is_holiday' => true,
                'reason_code' => 'HOLIDAY_MATCH',
                'calendar_version' => $calendar['calendar_version'] ?? null,
            ];
        }

        foreach ((array) ($calendar['ranges'] ?? []) as $range) {
            $start = (string) ($range['start'] ?? '');
            $end = (string) ($range['end'] ?? '');
            if ($start !== '' && $end !== '' && $localDate >= $start && $localDate <= $end) {
                return [
                    'status' => 'resolved',
                    'is_holiday' => true,
                    'reason_code' => 'HOLIDAY_RANGE_MATCH',
                    'calendar_version' => $calendar['calendar_version'] ?? null,
                ];
            }
        }

        return [
            'status' => 'resolved',
            'is_holiday' => false,
            'reason_code' => 'NOT_HOLIDAY',
            'calendar_version' => $calendar['calendar_version'] ?? null,
        ];
    }
}
