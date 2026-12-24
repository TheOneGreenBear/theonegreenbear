<?php

use App\Models\AnimeEntry;
use App\Models\DayLog;
use App\Models\GithubRepo;
use App\Models\Post;
use App\Models\ProviderSnapshot;
use App\Models\SteamGame;
use App\Models\Workout;
use App\Services\Debrief;

beforeEach(fn () => $this->travelTo('2026-12-24 12:00:00'));

/** A gym session with one exercise. */
function workoutOn(string $date, float $kg = 100, string $exercise = 'Squat'): void
{
    Workout::create(['performed_on' => $date, 'title' => 'Leg day', 'focus' => 'legs', 'duration_minutes' => 60])
        ->sets()->create(['exercise' => $exercise, 'sets' => 3, 'reps' => 10, 'weight_kg' => $kg]);
}

function debriefOf(int $year = 2026): array
{
    return app(Debrief::class)->of($year);
}

test('the debrief adds up one year and leaves the others out', function () {
    workoutOn('2025-12-31', 80);
    workoutOn('2026-01-01', 90);
    workoutOn('2026-12-23', 100);
    Post::factory()->create(['title' => 'This year', 'body' => 'one two three four', 'published_at' => '2026-05-01 10:00:00']);
    Post::factory()->create(['title' => 'Last year', 'published_at' => '2025-05-01 10:00:00']);
    AnimeEntry::create(['mal_id' => 1, 'title' => 'New Saga', 'status' => 'completed', 'score' => 9, 'num_episodes' => 12, 'finished_on' => '2026-12-31']);
    AnimeEntry::create(['mal_id' => 2, 'title' => 'Old Saga', 'status' => 'completed', 'score' => 10, 'finished_on' => '2025-12-31']);

    $debrief = debriefOf();

    // Two sessions of 3 x 10: 2,700 kg and 3,000 kg.
    expect($debrief['gym'])->toMatchArray(['sessions' => 2, 'hours' => 2, 'tonnes' => 6, 'bears' => 21])
        ->and($debrief['blog'])->toMatchArray(['posts' => 1, 'words' => 4])
        ->and($debrief['anime'])->toMatchArray(['finished' => 1, 'episodes' => 12])
        ->and($debrief['games'])->toBeNull();

    $this->get(route('debrief'))->assertOk()
        ->assertSee('2026 debrief')->assertSee('New Saga')->assertSee('This year')
        ->assertDontSee('Old Saga')->assertDontSee('Last year')
        ->assertSee('2026 on file: 2 training sessions, 1 show finished and 1 post published.');
});

test('gains compare with the best before the year, or else with its first session', function () {
    workoutOn('2025-06-01', 100, 'Squat');
    workoutOn('2025-07-01', 90, 'Squat');
    workoutOn('2026-02-01', 95, 'Squat');
    workoutOn('2026-03-01', 120, 'Squat');
    workoutOn('2026-02-02', 60, 'Bench press');
    workoutOn('2026-03-02', 70, 'Bench press');
    workoutOn('2026-02-03', 40, 'Barbell row');

    expect(debriefOf()['gym']['gains']->all())->toBe([
        ['exercise' => 'Squat', 'from' => 100.0, 'to' => 120.0],
        ['exercise' => 'Bench press', 'from' => 60.0, 'to' => 70.0],
    ]);
});

test('the calendar counts what happened on each day', function () {
    workoutOn('2026-03-01', 100);
    workoutOn('2026-03-02', 110);
    Post::factory()->create(['title' => 'Test Post', 'published_at' => '2026-03-02 23:59:59']);
    workoutOn('2026-03-03', 90);
    workoutOn('2026-03-09', 90);

    $debrief = debriefOf();

    expect($debrief['days']->map->count()->all())->toBe(['2026-03-01' => 1, '2026-03-02' => 3, '2026-03-03' => 1, '2026-03-09' => 1])
        ->and($debrief['busiest']->toDateString())->toBe('2026-03-02')
        ->and($debrief['streak'])->toBe(3);

    // The 365 squares of the year, one of them in the shade for three entries.
    $html = $this->get(route('debrief', 2026))->getContent();
    expect(preg_match_all('/<span class="aspect-square /', $html))->toBe(365)
        ->and(substr_count($html, 'aspect-square bg-heat-3'))->toBe(1)
        ->and($html)->toContain('New PB Squat 110 kg (10 reps) · Trained Leg day (Legs · 60 min) · Published Test Post');
});

test('both halves of the calendar start on the right day of the week', function () {
    workoutOn('2026-03-01');

    // 1 January 2026 is a Thursday, 1 July a Wednesday.
    preg_match_all('/<span class="aspect-square [^"]*"\s+style="grid-row: (\d)"/', $this->get(route('debrief', 2026))->getContent(), $rows);
    expect($rows[1])->toBe(['4', '3']);
});

test('a day in both the daily log and the latest state is counted once', function () {
    $game = SteamGame::create(['appid' => 10, 'name' => 'Test Quest', 'playtime_forever' => 900, 'last_played_at' => '2026-03-02 20:00:00']);
    $show = AnimeEntry::create(['mal_id' => 1, 'title' => 'Test Saga', 'status' => 'completed', 'finished_on' => '2026-03-02', 'list_updated_at' => '2026-03-02 21:00:00']);
    foreach (['2026-03-01' => 45, '2026-03-02' => 90] as $day => $minutes) {
        DayLog::create(['day' => $day, 'subject_type' => 'game', 'subject_id' => $game->id, 'amount' => $minutes]);
    }
    DayLog::create(['day' => '2026-03-02', 'subject_type' => 'anime', 'subject_id' => $show->id, 'amount' => 2]);

    $verbs = debriefOf()['days']->map(fn ($events) => $events->map(fn ($event) => "{$event['verb']} {$event['detail']}")->sort()->values()->all());

    expect($verbs->all())->toBe(['2026-03-01' => ['Played 0.8 h'], '2026-03-02' => ['Finished ', 'Played 1.5 h']]);
});

test('hours are only given for a year the daily log covers completely', function () {
    $game = SteamGame::create(['appid' => 10, 'name' => 'Test Quest', 'playtime_forever' => 6000, 'last_played_at' => '2026-12-20 20:00:00']);
    DayLog::create(['day' => '2026-12-20', 'subject_type' => 'game', 'subject_id' => $game->id, 'amount' => 120]);

    expect(debriefOf()['games'])->toMatchArray(['hours' => null, 'isWholeYear' => false])
        ->and(debriefOf()['games']['most'][0]['hours'])->toBe(100);
    $this->get(route('debrief'))->assertSee('all years together')->assertSee('began its own daily log on 20 December 2026');

    $this->travelTo('2027-03-01');
    DayLog::create(['day' => '2027-02-01', 'subject_type' => 'game', 'subject_id' => $game->id, 'amount' => 180]);

    expect(debriefOf(2027)['games'])->toMatchArray(['hours' => 3, 'isWholeYear' => true])
        ->and(debriefOf(2027)['games']['most'][0]['hours'])->toBe(3);
});

test('drafts and hidden items stay out of the debrief', function () {
    workoutOn('2026-03-01');
    Post::factory()->draft()->create(['title' => 'Secret draft']);
    Post::factory()->scheduled()->create(['title' => 'Future post']);
    $items = [
        SteamGame::create(['appid' => 10, 'name' => 'Secret Game', 'playtime_forever' => 900, 'last_played_at' => '2026-03-02']),
        AnimeEntry::create(['mal_id' => 1, 'title' => 'Secret Show', 'status' => 'completed', 'finished_on' => '2026-03-02']),
        GithubRepo::create(['github_id' => 1, 'name' => 'secret-tool', 'full_name' => 'example/secret-tool', 'html_url' => 'https://github.com/example/secret-tool', 'topics' => [], 'pushed_at' => '2026-03-02']),
    ];
    foreach ($items as $item) {
        $item->update(['is_hidden' => true]);
        DayLog::create(['day' => '2026-03-02', 'subject_type' => $item->getMorphClass(), 'subject_id' => $item->id, 'amount' => 1]);
    }

    expect(debriefOf())->games->toBeNull()->anime->toBeNull()->code->toBeNull()->blog->toBeNull()
        ->days->toHaveCount(1);
    $this->get(route('debrief'))->assertOk()->assertDontSee('ecret')->assertDontSee('Future post');
});

test('the music is the one kept for that year', function () {
    workoutOn('2025-03-01');
    ProviderSnapshot::store('spotify-2026', ['top_artists' => [['name' => 'First Artist'], ['name' => 'Second Artist']], 'top_tracks' => [['name' => 'A Song', 'artists' => 'First Artist']]]);

    workoutOn('2026-03-01');
    $this->get(route('debrief', 2026))->assertSee('First Artist')->assertSee('Followed by Second Artist.')->assertSee('A Song');
    $this->get(route('debrief', 2025))->assertOk()->assertDontSee('First Artist');
});

test('only years with something to look back on have a page', function () {
    workoutOn('2025-03-01');

    expect(Debrief::years()->all())->toBe([2026, 2025]);
    $this->get('/debrief/2025')->assertOk()->assertSee('2025 debrief');
    $this->get('/debrief/2024')->assertNotFound();
    $this->get('/debrief/2027')->assertNotFound();
    $this->get('/debrief/02026')->assertNotFound();
});

test('january still looks back on the year that just ended', function () {
    workoutOn('2026-03-01');

    $this->travelTo('2027-01-31 12:00:00');
    expect(Debrief::currentYear())->toBe(2026);
    $this->travelTo('2027-02-01 12:00:00');
    expect(Debrief::currentYear())->toBe(2027);
});

test('a brand new site has a debrief with nothing in it', function () {
    $this->travelTo('2027-01-10');

    $this->get(route('debrief'))->assertOk()->assertSee('Nothing on file for 2027 yet.');
});
