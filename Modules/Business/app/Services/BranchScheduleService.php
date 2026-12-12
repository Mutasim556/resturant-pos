<?php

namespace Modules\Business\Services;

use Carbon\CarbonImmutable;
use Modules\Business\Models\Branch;

class BranchScheduleService
{
    public function evaluateStatus(Branch $branch, ?CarbonImmutable $now = null): string
    {
        if ($branch->status === 'archived' || $branch->status === 'inactive') {
            return 'TEMPORARILY_CLOSED';
        }

        $tz = $branch->timezone ?: 'Europe/London';
        $localNow = ($now ?? CarbonImmutable::now('UTC'))->setTimezone($tz);
        $todayDate = $localNow->toDateString();

        $special = $branch->specialHours->first(
            fn ($s) => $s->is_active && $s->date?->toDateString() === $todayDate
        );

        if ($special) {
            if ($special->is_closed) {
                return 'CLOSED';
            }
            if ($this->isWithinInterval($localNow, $todayDate, $special->open_time, $special->close_time, $special->crosses_midnight)) {
                return 'OPEN';
            }
            return 'CLOSED';
        }

        if ($branch->operatingHours->isEmpty()) {
            return 'SCHEDULE_UNCONFIGURED';
        }

        $todayDow = $localNow->dayOfWeek;
        $yesterdayDow = ($todayDow + 6) % 7;

        // Check yesterday's overnight sessions spilling into today
        foreach ($branch->operatingHours->where('day_of_week', $yesterdayDow) as $session) {
            if ($session->crosses_midnight && ! $session->is_closed) {
                $yesterdayDate = $localNow->subDay()->toDateString();
                if ($this->isWithinInterval($localNow, $yesterdayDate, $session->open_time, $session->close_time, true)) {
                    return 'OPEN';
                }
            }
        }

        $todaySessions = $branch->operatingHours->where('day_of_week', $todayDow);
        if ($todaySessions->isEmpty() || $todaySessions->every(fn ($s) => $s->is_closed)) {
            return 'CLOSED';
        }

        foreach ($todaySessions as $session) {
            if ($session->is_24_hours) {
                return 'OPEN';
            }
            if ($this->isWithinInterval($localNow, $todayDate, $session->open_time, $session->close_time, $session->crosses_midnight)) {
                return 'OPEN';
            }
        }

        return 'CLOSED';
    }

    protected function isWithinInterval(
        CarbonImmutable $localNow,
        string $baseDate,
        ?string $openTime,
        ?string $closeTime,
        bool $crossesMidnight,
    ): bool {
        if (! $openTime || ! $closeTime) {
            return false;
        }

        $tz = $localNow->timezoneName;
        $start = CarbonImmutable::parse("{$baseDate} {$openTime}", $tz);
        $end = CarbonImmutable::parse("{$baseDate} {$closeTime}", $tz);
        if ($crossesMidnight || $end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return $localNow->greaterThanOrEqualTo($start) && $localNow->lessThan($end);
    }
}
