<?php

use App\Models\CarDeadline;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Setting;
use App\Models\StationReading;
use App\Models\SyncRun;
use App\Models\User;
use App\Models\Workout;
use App\Services\ControlRoom;

beforeEach(function () {
    $this->travelTo('2026-12-30 12:00:00'); // A Wednesday.
    $this->owner = siteOwner(['name' => 'Test Owner']);
    $this->room = new ControlRoom($this->owner);
});

/** A comment on a post, waiting for approval unless told otherwise. */
function commentBy(User $user, string $body, string $at, bool $approved = false): Comment
{
    return Post::factory()->create()->comments()->forceCreate([
        'user_id' => $user->id, 'body' => $body, 'created_at' => $at, 'approved_at' => $approved ? $at : null,
    ]);
}

function workoutsOn(string ...$days): void
{
    foreach ($days as $day) {
        Workout::create(['performed_on' => $day, 'title' => 'Session', 'focus' => 'full']);
    }
}

test('the greeting goes by the clock where the owner is', function (string $utc, string $greeting) {
    $this->travelTo($utc);

    expect($this->room->greeting())->toBe($greeting);
})->with([
    ['2026-12-30 02:00', 'Still up'],
    ['2026-12-30 08:00', 'Good morning'],
    ['2026-12-30 12:00', 'Good afternoon'],
    ['2026-12-30 21:00', 'Good evening'],
    'an hour ahead in summer' => ['2026-07-01 11:30', 'Good afternoon'],
]);

test('it says so when nothing needs the owner', function () {
    Setting::put('privacy.controller', 'Example Person');
    $this->owner->forceFill(['two_factor_secret' => encrypt('secret'), 'two_factor_confirmed_at' => now()])->save();

    $this->actingAs($this->owner)->get(route('admin.overview'))->assertOk()
        ->assertSeeInOrder(['Good afternoon, Test', 'Nothing needs you', 'All clear.', 'Nobody yet']);
});

test('what waits is counted, with how long the oldest has been waiting', function () {
    $visitor = User::factory()->create();
    commentBy($visitor, 'First', '2026-12-27 12:00:00');
    commentBy($visitor, 'Second', '2026-12-30 11:00:00');
    commentBy($visitor, 'Seen already', '2026-12-01 12:00:00', approved: true);
    SyncRun::create(['provider' => 'steam', 'status' => SyncRun::FAILED, 'duration_ms' => 10]);

    expect($this->room->waiting()->map(fn (array $row) => [$row['count'], $row['label'], $row['since']?->toDateString()])->all())
        ->toBe([[2, 'comments to review', '2026-12-27'], [1, 'failing sync', null]]);

    $this->actingAs($this->owner)->get(route('admin.overview'))->assertSeeInOrder(['comments to review', 'waiting for 3 days', 'failing sync']);
});

test('planned posts and car dates are listed together, soonest first', function () {
    Post::factory()->create(['title' => 'Goes live later', 'published_at' => '2027-01-03 13:00:00']);
    Post::factory()->create(['title' => 'Already live', 'published_at' => '2026-12-01 09:00:00']);
    CarDeadline::create(['name' => 'mot', 'due_on' => '2027-01-11']);
    CarDeadline::create(['name' => 'tax', 'due_on' => '2026-12-28']);

    expect($this->room->ahead()->map(fn (array $row) => [$row['title'], $row['when'], $row['late']])->all())->toBe([
        ['Road tax', '2 days ago', true],
        ['Goes live later', 'in 4 days', false],
        ['MOT', 'in 12 days', false],
    ]);
});

test('workouts are compared with the same days of last month', function (array $days, string $context) {
    workoutsOn('2026-11-02', '2026-11-30', ...$days); // The 30th had come by this day last month too.

    expect($this->room->numbers()[0])->toMatchArray(['value' => count($days), 'context' => $context]);
})->with([
    [['2026-12-02'], '1 fewer than by this day last month'],
    [['2026-12-02', '2026-12-05'], 'As many as by this day last month'],
    [['2026-12-02', '2026-12-05', '2026-12-29'], '1 more than by this day last month'],
]);

test('the weeks run from monday to sunday and end with this one', function () {
    workoutsOn('2026-12-28', '2026-12-30', '2026-12-27', '2026-10-12', '2026-10-11');

    $weeks = $this->room->numbers()[0]['weeks'];

    expect($weeks)->toHaveCount(ControlRoom::WEEKS)
        ->and($weeks->filter()->all())->toBe(['2026-10-12' => 1, '2026-12-21' => 1, '2026-12-28' => 2]);
});

test('the owner is not counted among the visitors', function () {
    $visitor = User::factory()->create(['name' => 'Robin Example', 'created_at' => '2026-11-15 12:00:00']);
    commentBy($visitor, 'From a visitor', '2026-12-29 12:00:00');
    commentBy($this->owner, 'From the owner', '2026-12-29 13:00:00');

    [, $accounts, $words] = $this->room->numbers();

    expect($accounts)->toMatchArray(['value' => 1, 'context' => '0 new this month'])
        ->and($words)->toMatchArray(['value' => 1, 'context' => '1 this month'])
        ->and($words['weeks']->last())->toBe(1)
        ->and($this->room->visitors()->pluck('who')->unique()->all())->toBe(['Robin Example']);
});

test('the latest from visitors is newest first and marks what still waits', function () {
    $visitor = User::factory()->create(['name' => 'Robin Example', 'created_at' => '2026-12-01 12:00:00']);
    commentBy($visitor, 'Seen already', '2026-12-10 12:00:00', approved: true);
    commentBy($visitor, "Two\n\nlines", '2026-12-20 12:00:00');
    ContactMessage::forceCreate(['name' => 'Pat Example', 'email' => 'pat@example.com', 'subject' => 'A question', 'body' => 'Not shown here', 'created_at' => '2026-12-30 11:00:00']);

    expect($this->room->visitors()->map(fn (array $row) => [$row['kind'], $row['who'], $row['text'], $row['waiting']])->all())->toBe([
        ['Message', 'Pat Example', 'A question', true],
        ['Comment', 'Robin Example', 'Two lines', true],
        ['Comment', 'Robin Example', 'Seen already', false],
        ['Account', 'Robin Example', null, false],
    ])->and($this->room->visitors(2))->toHaveCount(2);
});

test('what a visitor wrote is shown as plain text', function () {
    commentBy(User::factory()->create(['name' => '<b>Bold</b>']), '<img src=x>', '2026-12-29 12:00:00');

    $this->actingAs($this->owner)->get(route('admin.overview'))
        ->assertSee('&lt;b&gt;Bold&lt;/b&gt;', escape: false)->assertSee('&lt;img src=x&gt;', escape: false)
        ->assertDontSee('<img src=x>', escape: false);
});

test('the cave shows the gauges, unless the field station is off', function () {
    StationReading::forceCreate(['temperature' => 78.4, 'processor' => 12, 'memory' => 91, 'disk' => 31, 'created_at' => now()]);

    Setting::put('station.enabled', true);
    $this->actingAs($this->owner)->get(route('admin.overview'))->assertSeeInOrder(['The bear is overheating', '78.4 °C', 'hot', 'Memory', '91%', 'nearly full']);

    Setting::put('station.enabled', false);
    $this->get(route('admin.overview'))->assertDontSee('78.4');
});

test('each sync shows how it went last time', function () {
    SyncRun::create(['provider' => 'steam', 'status' => SyncRun::SUCCEEDED, 'items' => 3, 'duration_ms' => 10]);
    SyncRun::create(['provider' => 'mal', 'status' => SyncRun::FAILED, 'duration_ms' => 10]);
    SyncRun::create(['provider' => 'github', 'status' => SyncRun::SKIPPED, 'duration_ms' => 0]);

    expect($this->room->syncs()->map(fn (array $sync) => $sync['ok'])->all())
        ->toBe(['Steam' => true, 'MyAnimeList' => false, 'Spotify' => null, 'GitHub' => null]);
});
