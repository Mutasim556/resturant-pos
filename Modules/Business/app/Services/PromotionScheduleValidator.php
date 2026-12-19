<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use DateTimeImmutable;

/**
 * R054: Validates one-time promotion schedule definitions.
 */
class PromotionScheduleValidator
{
    public const MODE_NO_RESTRICTION = 'no_time_restriction';
    public const MODE_FIXED_WINDOW = 'fixed_date_time_window';
    public const MODE_RECURRING = 'recurring';

    public function __construct(
        private readonly LocalScheduleTimeResolver $timeResolver
    ) {}

    /**
     * @param  array<string, mixed>  $schedule
     * @return array<string, mixed>
     */
    public function validate(array $schedule): array
    {
        $mode = (string) ($schedule['schedule_mode'] ?? '');

        if ($mode === self::MODE_RECURRING || !empty($schedule['recurrence'])) {
            return [
                'valid' => false,
                'reason_code' => 'UNSUPPORTED_CAPABILITY',
                'unsupported_capability' => 'recurrence',
                'errors' => ['schedule_mode' => 'Recurring schedules are not supported until R055.'],
            ];
        }

        if ($mode === self::MODE_NO_RESTRICTION) {
            return [
                'valid' => true,
                'reason_code' => 'UNRESTRICTED',
                'schedule_mode' => self::MODE_NO_RESTRICTION,
                'errors' => [],
            ];
        }

        if ($mode !== self::MODE_FIXED_WINDOW) {
            return [
                'valid' => false,
                'reason_code' => 'INVALID_SCHEDULE',
                'errors' => ['schedule_mode' => "Invalid or missing schedule_mode: {$mode}"],
            ];
        }

        $timezone = (string) ($schedule['timezone'] ?? 'Europe/London');
        $wholeDay = (bool) ($schedule['whole_day'] ?? false);

        $startDate = (string) ($schedule['start_date'] ?? '');
        $endDate = (string) ($schedule['end_date'] ?? '');
        $startTime = $wholeDay ? '00:00' : (string) ($schedule['start_time'] ?? '');
        $endTime = $wholeDay ? '00:00' : (string) ($schedule['end_time'] ?? '');

        if ($wholeDay && $endDate !== '') {
            $parsedEnd = DateTimeImmutable::createFromFormat('Y-m-d', $endDate);
            if ($parsedEnd !== false) {
                $endDate = $parsedEnd->modify('+1 day')->format('Y-m-d');
            }
        }

        $errors = [];
        if ($startDate === '') {
            $errors['start_date'] = 'Start date is required.';
        }
        if ($startTime === '') {
            $errors['start_time'] = 'Start time is required.';
        }
        if ($endDate === '') {
            $errors['end_date'] = 'End date is required.';
        }
        if ($endTime === '') {
            $errors['end_time'] = 'End time is required.';
        }

        if ($errors !== []) {
            return [
                'valid' => false,
                'reason_code' => 'INVALID_SCHEDULE',
                'errors' => $errors,
            ];
        }

        $startResolved = $this->timeResolver->resolve(
            $startDate,
            $startTime,
            $timezone,
            isset($schedule['start_occurrence']) ? (string) $schedule['start_occurrence'] : null
        );

        if ($startResolved['status'] !== 'valid') {
            return [
                'valid' => false,
                'reason_code' => strtoupper((string) $startResolved['status']),
                'errors' => ['start' => $startResolved['error']],
                'start_resolution' => $startResolved,
            ];
        }

        $endResolved = $this->timeResolver->resolve(
            $endDate,
            $endTime,
            $timezone,
            isset($schedule['end_occurrence']) ? (string) $schedule['end_occurrence'] : null
        );

        if ($endResolved['status'] !== 'valid') {
            return [
                'valid' => false,
                'reason_code' => strtoupper((string) $endResolved['status']),
                'errors' => ['end' => $endResolved['error']],
                'end_resolution' => $endResolved,
            ];
        }

        $startTs = (int) $startResolved['utc_timestamp_seconds'];
        $endTs = (int) $endResolved['utc_timestamp_seconds'];

        if ($endTs <= $startTs) {
            return [
                'valid' => false,
                'reason_code' => 'INVALID_INTERVAL',
                'errors' => ['end' => 'Resolved end instant must be strictly later than resolved start instant.'],
            ];
        }

        return [
            'valid' => true,
            'reason_code' => 'VALID',
            'schedule_mode' => self::MODE_FIXED_WINDOW,
            'timezone' => $timezone,
            'whole_day' => $wholeDay,
            'start' => $startResolved,
            'end' => $endResolved,
            'elapsed_duration_seconds' => $endTs - $startTs,
            'errors' => [],
        ];
    }
}
