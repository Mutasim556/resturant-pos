<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * R054: Resolves restaurant-local date/time in an IANA timezone into exact UTC instants,
 * explicitly detecting nonexistent (spring-forward) and repeated (autumn-back) DST times.
 */
class LocalScheduleTimeResolver
{
    /**
     * @return array<string, mixed>
     */
    public function resolve(
        string $date,
        string $time,
        string $timezone,
        ?string $occurrence = null,
    ): array {
        if (!in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            return [
                'status' => 'invalid_timezone',
                'error' => "Unsupported or invalid IANA timezone: {$timezone}",
            ];
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [
                'status' => 'invalid_date',
                'error' => "Invalid local date format: {$date}",
            ];
        }

        $normalizedTime = $this->normalizeTime($time);
        if ($normalizedTime === null) {
            return [
                'status' => 'invalid_date',
                'error' => "Invalid local time format: {$time}",
            ];
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));
        if (!checkdate($month, $day, $year)) {
            return [
                'status' => 'invalid_date',
                'error' => "Calendar date does not exist: {$date}",
            ];
        }

        try {
            $tz = new DateTimeZone($timezone);
            $localStr = "{$date} {$normalizedTime}";
            $dt = new DateTimeImmutable($localStr, $tz);
        } catch (Throwable $e) {
            return [
                'status' => 'invalid_date',
                'error' => $e->getMessage(),
            ];
        }

        // 1. Detect nonexistent local time (spring clock-forward gap):
        // PHP DateTimeImmutable silently shifts e.g. 01:30 -> 02:30.
        if ($dt->format('Y-m-d H:i:s') !== $localStr) {
            return [
                'status' => 'missing_dst_time',
                'error' => "Local time {$localStr} does not exist in {$timezone} due to daylight saving transition.",
                'local_datetime' => $localStr,
                'timezone' => $timezone,
            ];
        }

        // 2. Detect repeated local time (autumn clock-back overlap):
        // Check 1 hour earlier and 1 hour later in UTC to see if either formats to the same local wall clock.
        $baseTs = $dt->getTimestamp();
        $utcTz = new DateTimeZone('UTC');
        $candidates = [];

        foreach ([$baseTs - 3600, $baseTs, $baseTs + 3600] as $probeTs) {
            $probeDt = (new DateTimeImmutable('@' . $probeTs))->setTimezone($tz);
            if ($probeDt->format('Y-m-d H:i:s') === $localStr) {
                $candidates[$probeTs] = $probeDt;
            }
        }

        ksort($candidates);
        $candidateList = array_values($candidates);

        if (count($candidateList) > 1) {
            $firstDt = $candidateList[0];
            $secondDt = $candidateList[1];

            $options = [
                'first' => $this->formatResolved($firstDt, $utcTz, $timezone),
                'second' => $this->formatResolved($secondDt, $utcTz, $timezone),
            ];

            if ($occurrence !== 'first' && $occurrence !== 'second') {
                return [
                    'status' => 'ambiguous_dst_time',
                    'error' => "Local time {$localStr} occurs twice in {$timezone}. Explicit occurrence ('first' or 'second') is required.",
                    'local_datetime' => $localStr,
                    'timezone' => $timezone,
                    'occurrences' => $options,
                ];
            }

            $chosen = $occurrence === 'first' ? $firstDt : $secondDt;

            return array_merge(
                ['status' => 'valid', 'occurrence' => $occurrence, 'is_ambiguous' => true],
                $this->formatResolved($chosen, $utcTz, $timezone)
            );
        }

        return array_merge(
            ['status' => 'valid', 'occurrence' => null, 'is_ambiguous' => false],
            $this->formatResolved($dt, $utcTz, $timezone)
        );
    }

    private function normalizeTime(string $time): ?string
    {
        if (preg_match('/^(\d{2}):(\d{2})$/', $time, $m)) {
            $h = (int) $m[1];
            $i = (int) $m[2];
            if ($h >= 0 && $h <= 23 && $i >= 0 && $i <= 59) {
                return sprintf('%02d:%02d:00', $h, $i);
            }

            return null;
        }

        if (preg_match('/^(\d{2}):(\d{2}):(\d{2})$/', $time, $m)) {
            $h = (int) $m[1];
            $i = (int) $m[2];
            $s = (int) $m[3];
            if ($h >= 0 && $h <= 23 && $i >= 0 && $i <= 59 && $s >= 0 && $s <= 59) {
                return sprintf('%02d:%02d:%02d', $h, $i, $s);
            }

            return null;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatResolved(DateTimeImmutable $dt, DateTimeZone $utcTz, string $timezone): array
    {
        $utcDt = $dt->setTimezone($utcTz);
        $offsetSeconds = $dt->getOffset();
        $sign = $offsetSeconds >= 0 ? '+' : '-';
        $absOffset = abs($offsetSeconds);
        $hours = intdiv($absOffset, 3600);
        $mins = intdiv($absOffset % 3600, 60);
        $offsetIso = sprintf('%s%02d:%02d', $sign, $hours, $mins);
        $abbr = $dt->format('T');

        return [
            'local_datetime' => $dt->format('Y-m-d H:i:s'),
            'timezone' => $timezone,
            'utc_instant' => $utcDt->format('Y-m-d\TH:i:s\Z'),
            'utc_timestamp_seconds' => $utcDt->getTimestamp(),
            'offset_seconds' => $offsetSeconds,
            'offset_iso' => $offsetIso,
            'offset_label' => "{$abbr} (UTC{$offsetIso})",
        ];
    }
}
