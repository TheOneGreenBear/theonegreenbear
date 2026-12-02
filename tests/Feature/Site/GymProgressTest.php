<?php

use App\Models\Workout;
use App\Models\WorkoutSet;

function logLift(string $date, string $exercise, float $kg, int $reps = 5): Workout
{
    $workout = Workout::firstOrCreate(['performed_on' => $date], ['title' => 'Session', 'focus' => 'push']);
    $workout->sets()->create(['exercise' => $exercise, 'sets' => 3, 'reps' => $reps, 'weight_kg' => $kg]);

    return $workout;
}

test('progress keeps the heaviest set of each session, oldest first, and flags new records', function () {
    logLift('2026-01-05', 'Bench press', 60);
    logLift('2026-01-05', 'Bench press', 65, 3); // same session: only the heavier set counts
    logLift('2026-01-12', 'Bench press', 62.5); // below the best: not a record
    logLift('2026-01-19', 'bench press ', 70); // same lift, different case and spacing
    logLift('2026-01-19', 'Squat', 100);

    $bench = WorkoutSet::progress()->get('bench press');

    expect($bench['exercise'])->toBe('bench press')
        ->and($bench['points']->pluck('kg')->all())->toBe([65.0, 62.5, 70.0])
        ->and($bench['points']->pluck('record')->all())->toBe([false, false, true])
        ->and($bench['points']->first()['date']->toDateString())->toBe('2026-01-05');
});

test('bodyweight exercises are left out of progress', function () {
    logLift('2026-01-05', 'Pull-up', 0);
    logLift('2026-01-12', 'Pull-up', 0);

    expect(WorkoutSet::progress())->toBeEmpty();
});

test('the gym page charts lifts with at least two sessions', function () {
    logLift('2026-01-05', 'Bench press', 60);
    logLift('2026-01-12', 'Bench press', 70);
    logLift('2026-01-12', 'Deadlift', 140); // only one session: no chart yet

    $this->get(route('gym'))
        ->assertOk()
        ->assertSee('Progress')
        ->assertSee('+10 kg since Jan 2026')
        ->assertSee('1 record')
        ->assertSee('Bench press best lift rose from 60 kg to 70 kg', escape: false)
        ->assertDontSee('lift-deadlift-title');
});

test('the gym page has no progress section until a lift is repeated', function () {
    logLift('2026-01-05', 'Bench press', 60);

    $this->get(route('gym'))->assertOk()->assertDontSee('progress-heading');
});
