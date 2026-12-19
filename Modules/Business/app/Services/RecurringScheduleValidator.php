<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * R055: Validates recurring promotion schedule definitions.
 */
class RecurringScheduleValidator
{
    public const MODE_DAILY = 'daily';
    public const MODE_SELECTED_WEEKDAYS = 'selected_weekdays';
    public const MODE_HOLIDAY_ONLY = 'holiday_only';

    /**
     * @param  array<string, mixed>  $schedule
     * @return array<string, mixed>
     */
    public function validate(array $schedule): array
    {
        $mode = (string) ($schedule['schedule_mode'] ?? '');
        if (!in_array($mode, [self::MODE_DAILY, self::MODE_SELECTED_WEEKDAYS, self::MODE_HOLIDAY_ONLY], true)) {
            return [
                'valid' => false,
                'reason_code' => 'INVALID_SCHEDULE',
                'errors' => ['schedule_mode' => "Invalid recurring schedule_mode: {$mode}"],
            ];
        }

        $timezone = (string) ($schedule['timezone'] ?? 'Europe/London');
        if (!in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            return [
                'valid' => false,
                'reason_code' => 'INVALID_TIMEZONE',
                'errors' => ['timezone' => "Invalid IANA timezone: {$timezone}"],
            ];
        }

        if ($mode === self::MODE_SELECTED_WEEKDAYS) {
            $weekdays = $schedule['weekdays'] ?? [];
            if (!is_array($weekdays) || $weekdays === []) {
                return [
                    'valid' => false,
                    'reason_code' => 'INVALID_SCHEDULE',
                    'errors' => ['weekdays' => 'Selected weekdays cannot be empty.'],
                ];
            }
            foreach ($weekdays as $day) {
                if (!is_int($day) || $day < 1 || $day > 7) {
                    return [
                        'valid' => false,
                        'reason_code' => 'INVALID_SCHEDULE',
                        'errors' => ['weekdays' => 'Weekdays must be ISO integers 1 (Mon) through 7 (Sun).'],
                    ];
                }
            }
        }

        $allDay = (bool) ($schedule['all_day'] ?? false);
        $windows = $schedule['windows'] ?? [];

        if (!$allDay) {
            if (!is_array($windows) || $windows === []) {
                return [
                    'valid' => false,
                    'reason_code' => 'INVALID_SCHEDULE',
                    'errors' => ['windows' => 'At least one time window is required when all_day is false.'],
                ];
            }

            foreach ($windows as $idx => $w) {
                $startTime = (string) ($w['start_time'] ?? '');
                $endTime = (string) ($w['end_time'] ?? '');
                $endsNextDay = (bool) ($w['ends_following_day'] ?? false);

                if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $startTime) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $endTime)) {
                    return [
                        'valid' => false,
                        'reason_code' => 'INVALID_SCHEDULE',
                        'errors' => ["windows.{$idx}" => 'Invalid start_time or end_time format.'],
                    ];
                }

                if ($startTime === $endTime) {
                    return [
                        'valid' => false,
                        'reason_code' => 'INVALID_SCHEDULE',
                        'errors' => ["windows.{$idx}" => 'Start and end time cannot be equal unless all_day is enabled.'],
                    ];
                }

                if (!$endsNextDay && strcmp($endTime, $startTime) <= 0) {
                    return [
                        'valid' => false,
                        'reason_code' => 'INVALID_SCHEDULE',
                        'errors' => ["windows.{$idx}" => 'End time must be after start time unless ends_following_day is true.'],
                    ];
                }
            }
        }

        $effStart = $schedule['effective_start_date'] ?? null;
        $effEnd = $schedule['effective_end_date'] ?? null;
        if ($effStart !== null && $effEnd !== null) {
            $s = DateTimeImmutable::createFromFormat('Y-m-d', (string) $effStart);
            $e = DateTimeImmutable::createFromFormat('Y-m-d', (string) $effEnd);
            if ($s === false || $e === false || $e < $s) {
                return [
                    'valid' => false,
                    'reason_code' => 'INVALID_SCHEDULE',
                    'errors' => ['effective_date_range' => 'Contradictory effective_start_date / effective_end_date.'],
                ];
            }
        }

        return [
            'valid' => true,
            'reason_code' => 'VALID',
            'errors' => [],
        ];
    }
}
