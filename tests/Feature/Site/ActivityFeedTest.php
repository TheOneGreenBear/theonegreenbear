<?php

use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\Post;
use App\Models\SteamGame;
use App\Models\Workout;
use App\Services\ActivityFeed;

test('the feed mixes every source, newest first', function () {
    $this->travelTo('2026-03-10 12:00:00');

    Post::factory()->create(['title' => 'Test Post', 'published_at' => now()->subHours(1)]);
    SteamGame::create(['appid' => 10, 'name' => 'Test Quest', 'last_played_at' => now()->subHours(2), 'playtime_2weeks' => 90]);
    AnimeEntry::create(['mal_id' => 1, 'title' => 'Test Saga', 'status' => 'completed', 'list_updated_at' => now()->subHours(3)]);
    GithubRepo::create(['github_id' => 1, 'name' => 'test-repo', 'full_name' => 'example/test-repo', 'html_url' => 'https://github.com/example/test-repo', 'topics' => [], 'pushed_at' => now()->subHours(4)]);
    Workout::create(['performed_on' => now()->subDays(2), 'title' => 'Leg day', 'focus' => 'legs']);

    $feed = app(ActivityFeed::class)->latest();

    expect($feed->pluck('type')->all())->toBe(['post', 'game', 'anime', 'code', 'gym'])
        ->and($feed->pluck('verb')->all())->toBe(['Published', 'Played', 'Finished', 'Pushed to', 'Trained'])
        ->and($feed[1]['detail'])->toBe('1.5 h in the last 2 weeks')
        ->and($feed[3]['external'])->toBeTrue();
});

test('the feed announces a new personal best but not the first time a lift is logged', function () {
    $first = Workout::create(['performed_on' => '2026-03-01', 'title' => 'Push A', 'focus' => 'push']);
    $first->sets()->create(['exercise' => 'Bench press', 'sets' => 3, 'reps' => 5, 'weight_kg' => 80]);
    $second = Workout::create(['performed_on' => '2026-03-08', 'title' => 'Push B', 'focus' => 'push']);
    $second->sets()->create(['exercise' => 'Bench press', 'sets' => 3, 'reps' => 3, 'weight_kg' => 85]);

    $records = app(ActivityFeed::class)->latest()->where('type', 'record');

    expect($records)->toHaveCount(1)
        ->and($records->first()['title'])->toBe('Bench press 85 kg')
        ->and($records->first()['detail'])->toBe('3 reps');
});

test('hidden items, drafts and scheduled posts stay out of the feed', function () {
    Post::factory()->create(['title' => 'Draft Post', 'published_at' => null]);
    Post::factory()->create(['title' => 'Scheduled Post', 'published_at' => now()->addDay()]);
    SteamGame::create(['appid' => 10, 'name' => 'Hidden Game', 'last_played_at' => now(), 'is_hidden' => true]);

    expect(app(ActivityFeed::class)->latest())->toBeEmpty();
});

test('the feed is limited to the newest entries', function () {
    foreach (range(1, 12) as $i) {
        SteamGame::create(['appid' => $i, 'name' => "Game {$i}", 'last_played_at' => now()->subHours($i)]);
    }

    $feed = app(ActivityFeed::class)->latest(8);

    expect($feed)->toHaveCount(8)->and($feed->first()['title'])->toBe('Game 1');
});

test('the home page shows the activity log', function () {
    SteamGame::create(['appid' => 10, 'name' => 'Test Quest', 'last_played_at' => now()->subHour()]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Activity log')
        ->assertSeeInOrder(['Steam', 'Played', 'Test Quest']);
});

test('the home page leaves out the activity log when there is nothing to show', function () {
    $this->get(route('home'))->assertOk()->assertDontSee('Activity log');
});
