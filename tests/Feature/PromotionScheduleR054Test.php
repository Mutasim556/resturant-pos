<?php

declare(strict_types=1);

use Modules\Business\Services\LocalScheduleTimeResolver;
use Modules\Business\Services\PromotionScheduleEvaluator;
use Modules\Business\Services\PromotionScheduleValidator;

it('matches all shared R054 time resolution and schedule evaluation parity vectors', function () {
    $fixtures = json_decode(
        file_get_contents(base_path('tests/Fixtures/Pricing/promotion_schedule_vectors.json')),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $timeResolver = app(LocalScheduleTimeResolver::class);
    foreach ($fixtures['time_resolution_cases'] as $case) {
        $resolved = $timeResolver->resolve(
            $case['date'],
            $case['time'],
            $case['timezone'],
            $case['occurrence']
        );

        expect($resolved['status'])->toBe($case['expected_status'], "Time case [{$case['name']}] status mismatch");
        if (isset($case['expected_utc_instant'])) {
            expect($resolved['utc_instant'])->toBe($case['expected_utc_instant'], "Time case [{$case['name']}] UTC mismatch");
        }
        if (isset($case['expected_offset_iso'])) {
            expect($resolved['offset_iso'])->toBe($case['expected_offset_iso'], "Time case [{$case['name']}] offset mismatch");
        }
    }

    $evaluator = app(PromotionScheduleEvaluator::class);
    foreach ($fixtures['evaluation_cases'] as $case) {
        $result = $evaluator->evaluate($case['lines'], $case['rule'], $case['context']);
        foreach ($case['expected'] as $key => $expectedValue) {
            expect($result[$key])->toBe($expectedValue, "Eval case [{$case['name']}] mismatch on [{$key}]");
        }
    }
});

it('calculates exact spring (3h) and autumn (5h) DST elapsed durations and whole-day ranges', function () {
    $validator = app(PromotionScheduleValidator::class);

    // Case G: Spring transition 28 March 2027 00:00 -> 04:00 = 3 hours (10800s)
    $spring = $validator->validate([
        'schedule_mode' => 'fixed_date_time_window',
        'timezone' => 'Europe/London',
        'start_date' => '2027-03-28',
        'start_time' => '00:00',
        'end_date' => '2027-03-28',
        'end_time' => '04:00',
    ]);
    expect($spring['valid'])->toBeTrue();
    expect($spring['elapsed_duration_seconds'])->toBe(10800);

    // Case H: Autumn transition 31 October 2027 00:00 -> 04:00 = 5 hours (18000s)
    $autumn = $validator->validate([
        'schedule_mode' => 'fixed_date_time_window',
        'timezone' => 'Europe/London',
        'start_date' => '2027-10-31',
        'start_time' => '00:00',
        'end_date' => '2027-10-31',
        'end_time' => '04:00',
    ]);
    expect($autumn['valid'])->toBeTrue();
    expect($autumn['elapsed_duration_seconds'])->toBe(18000);

    // Whole-day 4 Oct through 5 Oct inclusive => 4 Oct 00:00 to 6 Oct 00:00 exclusive (48h)
    $wholeDay = $validator->validate([
        'schedule_mode' => 'fixed_date_time_window',
        'timezone' => 'Europe/London',
        'whole_day' => true,
        'start_date' => '2027-10-04',
        'end_date' => '2027-10-05',
    ]);
    expect($wholeDay['valid'])->toBeTrue();
    expect($wholeDay['start']['utc_instant'])->toBe('2027-10-03T23:00:00Z');
    expect($wholeDay['end']['utc_instant'])->toBe('2027-10-05T23:00:00Z');
    expect($wholeDay['elapsed_duration_seconds'])->toBe(172800);
});

it('separates draft and paused lifecycle from temporal schedule eligibility', function () {
    $evaluator = app(PromotionScheduleEvaluator::class);
    $lines = [['line_id' => 'feast', 'unit_price_pence' => 7500, 'quantity' => 1, 'eligible' => true]];
    $rule = [
        'reward_type' => 'percentage',
        'reward_value' => 2000,
        'max_discount_pence' => 1000,
        'lifecycle_status' => 'draft',
        'schedule' => [
            'schedule_mode' => 'fixed_date_time_window',
            'timezone' => 'Europe/London',
            'start_date' => '2027-10-04',
            'start_time' => '10:00',
            'end_date' => '2027-10-05',
            'end_time' => '00:00',
        ],
    ];
    $context = ['evaluation_instant_utc' => '2027-10-04T12:00:00Z', 'trusted_time_available' => true];

    // Operational evaluation blocks draft
    $operational = $evaluator->evaluate($lines, $rule, $context);
    expect($operational['eligible'])->toBeFalse();
    expect($operational['operational_eligible'])->toBeFalse();
    expect($operational['reason_code'])->toBe('LIFECYCLE_BLOCKED');

    // Authorised draft preview calculates reward but keeps operational_eligible = false
    $preview = $evaluator->evaluate($lines, $rule, array_merge($context, ['allow_draft_preview' => true]));
    expect($preview['eligible'])->toBeTrue();
    expect($preview['operational_eligible'])->toBeFalse();
    expect($preview['final_discount_pence'])->toBe(1000);
});
