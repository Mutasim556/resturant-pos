<?php

declare(strict_types=1);

use Modules\Business\Services\NextPromotionOccurrenceResolver;
use Modules\Business\Services\RecurringPromotionEvaluator;
use Modules\Business\Services\RecurringScheduleOccurrenceResolver;

it('matches all shared R055 recurring schedule parity vectors', function () {
    $vectors = json_decode(
        file_get_contents(base_path('tests/Fixtures/Pricing/recurring_schedule_vectors.json')),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $evaluator = app(RecurringPromotionEvaluator::class);
    foreach ($vectors as $vector) {
        $result = $evaluator->evaluate($vector['lines'], $vector['rule'], $vector['context']);
        foreach ($vector['expected'] as $key => $expectedValue) {
            expect($result[$key])->toBe($expectedValue, "Vector [{$vector['name']}] mismatch on [{$key}]");
        }
    }
});

it('handles DST all-day durations (23h spring, 25h autumn), overlapping windows without duplicate reward, and next occurrence', function () {
    $occResolver = app(RecurringScheduleOccurrenceResolver::class);

    // Case J: 28 March 2027 all-day = 23h (82800s)
    $spring = $occResolver->resolveForAnchorDate('2027-03-28', [
        'schedule_mode' => 'daily',
        'timezone' => 'Europe/London',
        'all_day' => true,
    ]);
    expect($spring['occurrences'][0]['elapsed_duration_seconds'])->toBe(82800);

    // Case J: 31 October 2027 all-day = 25h (90000s)
    $autumn = $occResolver->resolveForAnchorDate('2027-10-31', [
        'schedule_mode' => 'daily',
        'timezone' => 'Europe/London',
        'all_day' => true,
        'repeated_time_policy' => 'first',
    ]);
    expect($autumn['occurrences'][0]['elapsed_duration_seconds'])->toBe(90000);

    // Case D: Overlapping windows yield a single campaign reward
    $evaluator = app(RecurringPromotionEvaluator::class);
    $overlap = $evaluator->evaluate(
        [['line_id' => 'wings', 'unit_price_pence' => 1000, 'quantity' => 1, 'eligible' => true]],
        [
            'reward_type' => 'percentage',
            'reward_value' => 2000,
            'lifecycle_status' => 'published',
            'schedule' => [
                'schedule_mode' => 'daily',
                'timezone' => 'Europe/London',
                'windows' => [
                    ['window_id' => 'w1', 'start_time' => '15:00', 'end_time' => '18:00'],
                    ['window_id' => 'w2', 'start_time' => '17:00', 'end_time' => '20:00'],
                ],
            ],
        ],
        ['evaluation_instant_utc' => '2027-01-15T17:30:00Z', 'trusted_time_available' => true]
    );
    expect($overlap['eligible'])->toBeTrue();
    expect($overlap['final_discount_pence'])->toBe(200);
    expect(count($overlap['matching_occurrences']))->toBe(2);

    // Next occurrence resolver
    $nextResolver = app(NextPromotionOccurrenceResolver::class);
    $next = $nextResolver->resolveNext(
        [
            'schedule_mode' => 'selected_weekdays',
            'timezone' => 'Europe/London',
            'weekdays' => [5],
            'windows' => [['window_id' => 'fri', 'start_time' => '17:00', 'end_time' => '21:00']],
        ],
        '2027-01-14T12:00:00Z', // Thursday
        true
    );
    expect($next['status'])->toBe('found');
    expect($next['next_occurrence']['anchor_date'])->toBe('2027-01-15');
});
