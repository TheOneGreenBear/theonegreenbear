<?php

use App\Models\GymGoal;
use App\Models\User;
use App\Models\Workout;
use App\Services\ActivityFeed;
use Livewire\Volt\Volt;

beforeEach(fn () => $this->travelTo('2026-12-31 12:00:00'));

/** @param  array<string, float>  $best  date => the heaviest set of that day */
function lifted(string $exercise, array $best): void
{
    foreach ($best as $date => $kg) {
        Workout::firstOrCreate(['performed_on' => $date], ['title' => 'Session', 'focus' => 'full'])
            ->sets()->create(['exercise' => $exercise, 'sets' => 3, 'reps' => 5, 'weight_kg' => $kg]);
    }
}

function goal(string $exercise, float $kg): array
{
    GymGoal::create(['exercise' => $exercise, 'target_kg' => $kg]);

    return GymGoal::board()->last();
}

test('a goal shows how close the best set is and when it will be reached at this pace', function () {
    // 10 kg in 100 days, so the last 5 kg take 50 more.
    lifted('Deadlift', ['2026-09-22' => 125, '2026-11-01' => 135, '2026-12-28' => 130]);
    goal('Deadlift', 140);

    $this->get(route('gym'))->assertOk()
        ->assertSeeInOrder(['Goals', 'Deadlift', '140', '135 kg now', '5 kg to go', 'Around February 2027, going by +10 kg since 22 Sep 2026.'])
        ->assertSee('aria-valuenow="96"', escape: false);
});

test('the pace is that of the last half year only', function () {
    // The fast start was long ago: 26 weeks back, on 2 July, the best was 120 already.
    lifted('Squat', ['2026-01-01' => 60, '2026-06-01' => 120, '2026-10-01' => 130]);

    expect(goal('Squat', 140)['outlook'])->toBe('Around July 2027, going by +10 kg since 2 Jul 2026.');
});

test('there is no date when the log does not tell', function (array $best, float $kg, string $outlook) {
    lifted('Bench press', $best);

    expect(goal('Bench press', $kg)['outlook'])->toBe($outlook);
})->with([
    'nothing logged' => [[], 100, 'Nothing logged for this lift yet.'],
    'three weeks of training' => [['2026-12-10' => 60, '2026-12-30' => 70], 100, 'Too early to say when.'],
    'stuck' => [['2026-03-01' => 80, '2026-04-01' => 90, '2026-12-01' => 85], 100, 'No new best since 1 Apr 2026, so no date yet.'],
    'at a snail\'s pace' => [['2026-07-10' => 60, '2026-12-01' => 62.5], 100, 'More than two years away, going by +2.5 kg since 10 Jul 2026.'],
]);

test('a goal is reached on the first day the weight went up', function () {
    lifted('deadlift ', ['2026-11-01' => 135, '2026-12-05' => 142.5, '2026-12-28' => 150]);

    expect(goal('Deadlift', 140))->toMatchArray(['share' => 100, 'outlook' => 'Reached on 5 Dec 2026']);
    $this->get(route('gym'))->assertSee('Reached on 5 Dec 2026')->assertDontSee('to go');
});

test('almost there is never shown as there', function () {
    lifted('Deadlift', ['2026-12-01' => 199.5]);

    expect(goal('Deadlift', 200))->toMatchArray(['share' => 99, 'reached_on' => null]);
});

test('the closest goal comes first and reached ones come last', function () {
    lifted('Deadlift', ['2026-12-01' => 100, '2026-12-20' => 120]);
    lifted('Squat', ['2026-12-01' => 100]);
    foreach ([['Deadlift', 100], ['Deadlift', 120], ['Squat', 200], ['Deadlift', 130]] as [$exercise, $kg]) {
        goal($exercise, $kg);
    }

    expect(GymGoal::board()->map(fn (array $standing) => $standing['goal']->exercise.' '.$standing['goal']->target_kg)->all())
        ->toBe(['Deadlift 130', 'Squat 200', 'Deadlift 120', 'Deadlift 100']);
});

test('the gym page has no goals section without goals', function () {
    lifted('Deadlift', ['2026-12-01' => 100]);

    $this->get(route('gym'))->assertOk()->assertDontSee('goals-heading');
});

test('reaching a goal is in the activity log instead of the personal best', function () {
    lifted('Deadlift', ['2026-12-01' => 120, '2026-12-10' => 130, '2026-12-20' => 140]);
    goal('Deadlift', 140);

    $records = app(ActivityFeed::class)->latest(10)->where('type', 'record');

    expect($records->map(fn (array $event) => $event['verb'].' '.$event['title'])->values()->all())
        ->toBe(['Goal reached Deadlift 140 kg', 'New PB Deadlift 130 kg']);
});

test('the owner sets a goal and it shows on the gym page at once', function () {
    lifted('Deadlift', ['2026-12-01' => 120]);
    $this->get(route('gym'))->assertDontSee('20 kg to go'); // The page is in the cache now.

    Volt::actingAs(siteOwner())->test('admin.gym')
        ->assertSee('best 120 kg')
        ->set('goal_exercise', 'Deadlift')->set('goal_kg', '140')->call('addGoal')
        ->assertHasNoErrors()->assertSee('Goal set.')->assertSet('goal_kg', '');

    auth()->logout();
    $this->get(route('gym'))->assertSee('20 kg to go');
});

test('a goal has to be a step up in a lift from the log', function (string $exercise, string $kg, string $field) {
    lifted('Deadlift', ['2026-12-01' => 120.5]);

    Volt::actingAs(siteOwner())->test('admin.gym')
        ->set('goal_exercise', $exercise)->set('goal_kg', $kg)->call('addGoal')->assertHasErrors($field);

    expect(GymGoal::count())->toBe(0);
})->with([
    'no exercise' => ['', '140', 'goal_exercise'],
    'never logged' => ['Yoke walk', '140', 'goal_exercise'],
    'no weight' => ['Deadlift', '', 'goal_kg'],
    'not a number' => ['Deadlift', 'heavy', 'goal_kg'],
    'lifted already' => ['Deadlift', '120.5', 'goal_kg'],
    'less than nothing' => ['Deadlift', '-5', 'goal_kg'],
    'heavier than a car' => ['Deadlift', '1500', 'goal_kg'],
]);

test('setting the same goal twice keeps one', function () {
    lifted('Deadlift', ['2026-12-01' => 120]);
    $page = Volt::actingAs(siteOwner())->test('admin.gym');

    foreach (['140', '140.00'] as $kg) {
        $page->set('goal_exercise', 'Deadlift')->set('goal_kg', $kg)->call('addGoal')->assertHasNoErrors();
    }

    expect(GymGoal::count())->toBe(1);
    $page->call('deleteGoal', GymGoal::sole()->id);
    expect(GymGoal::count())->toBe(0);
});

test('logging the workout that reaches a goal says so', function () {
    lifted('Deadlift', ['2026-12-01' => 120]);
    goal('Deadlift', 140);
    $page = Volt::actingAs(siteOwner())->test('admin.gym');
    $log = fn (float $kg) => $page->call('create')->set('title', 'Pull day')->call('addExercise', 'Deadlift')->set('rows.0.weight_kg', $kg)->call('save')->assertHasNoErrors();

    $log(130)->assertSee('Workout saved.')->assertDontSee('Goal reached');
    $log(140)->assertSee('Goal reached: Deadlift 140 kg.');
});

test('only the owner can change goals', function () {
    $goal = GymGoal::create(['exercise' => 'Deadlift', 'target_kg' => 140]);
    $this->actingAs(User::factory()->create());

    Volt::test('admin.gym')->assertForbidden();
    expect($goal->fresh())->not->toBeNull();
});
