<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * R054: Resolves temporal eligibility (Start <= evaluation_instant < End)
 * using an authoritative UTC evaluation instant and trusted-time flag.
 */
class PromotionScheduleStatusResolver
{
    public function __construct(
        private readonly PromotionScheduleValidator $validator
    ) {}

    /**
     * @param  array<string, mixed>  $schedule
     * @return array<string, mixed>
     */
    public function resolve(
        array $schedule,
        ?string $evaluationInstantUtc = null,
        bool $trustedTimeAvailable = true,
    ): array {
        if (!$trustedTimeAvailable || $evaluationInstantUtc === null || $evaluationInstantUtc === '') {
            return [
                'eligible' => false,
                'temporal_status' => 'trusted_time_unavailable',
                'reason_code' => 'TRUSTED_TIME_UNAVAILABLE',
                'evaluation_instant_utc' => $evaluationInstantUtc,
            ];
        }

        $validation = $this->validator->validate($schedule);
        if (!$validation['valid']) {
            return [
                'eligible' => false,
                'temporal_status' => $validation['reason_code'] === 'UNSUPPORTED_CAPABILITY'
                    ? 'unsupported_capability'
                    : 'invalid_schedule',
                'reason_code' => $validation['reason_code'],
                'errors' => $validation['errors'] ?? [],
                'evaluation_instant_utc' => $evaluationInstantUtc,
            ];
        }

        if ($validation['schedule_mode'] === PromotionScheduleValidator::MODE_NO_RESTRICTION) {
            return [
                'eligible' => true,
                'temporal_status' => 'unrestricted',
                'reason_code' => 'UNRESTRICTED',
                'evaluation_instant_utc' => $evaluationInstantUtc,
            ];
        }

        try {
            $evalDt = new DateTimeImmutable($evaluationInstantUtc, new DateTimeZone('UTC'));
        } catch (Throwable) {
            return [
                'eligible' => false,
                'temporal_status' => 'trusted_time_unavailable',
                'reason_code' => 'INVALID_EVALUATION_INSTANT',
                'evaluation_instant_utc' => $evaluationInstantUtc,
            ];
        }

        $evalTs = $evalDt->getTimestamp();
        $startTs = (int) $validation['start']['utc_timestamp_seconds'];
        $endTs = (int) $validation['end']['utc_timestamp_seconds'];

        if ($evalTs < $startTs) {
            return [
                'eligible' => false,
                'temporal_status' => 'upcoming',
                'reason_code' => 'UPCOMING',
                'evaluation_instant_utc' => $evalDt->format('Y-m-d\TH:i:s\Z'),
                'start_utc' => $validation['start']['utc_instant'],
                'end_utc' => $validation['end']['utc_instant'],
                'elapsed_duration_seconds' => $validation['elapsed_duration_seconds'],
            ];
        }

        if ($evalTs >= $endTs) {
            return [
                'eligible' => false,
                'temporal_status' => 'expired',
                'reason_code' => 'EXPIRED',
                'evaluation_instant_utc' => $evalDt->format('Y-m-d\TH:i:s\Z'),
                'start_utc' => $validation['start']['utc_instant'],
                'end_utc' => $validation['end']['utc_instant'],
                'elapsed_duration_seconds' => $validation['elapsed_duration_seconds'],
            ];
        }

        return [
            'eligible' => true,
            'temporal_status' => 'within_schedule',
            'reason_code' => 'WITHIN_SCHEDULE',
            'evaluation_instant_utc' => $evalDt->format('Y-m-d\TH:i:s\Z'),
            'start_utc' => $validation['start']['utc_instant'],
            'end_utc' => $validation['end']['utc_instant'],
            'elapsed_duration_seconds' => $validation['elapsed_duration_seconds'],
        ];
    }
}
