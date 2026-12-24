<?php

use App\Actions\Sync\SyncSpotify;
use App\Models\AnimeEntry;
use App\Models\DayLog;
use App\Models\GithubRepo;
use App\Models\ProviderSnapshot;
use App\Models\ServiceToken;
use App\Models\SteamGame;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();

    config([
        'services.steam.key' => 'test-key',
        'services.steam.steam_id' => '76561190000000000',
        'services.myanimelist.client_id' => 'test-client-id',
        'services.myanimelist.username' => 'example_user',
        'services.github.username' => 'example-user',
    ]);
});

/** Run the Steam sync as if the profile now shows this playtime. */
function steamSays(int $minutes, string $lastPlayed): void
{
    // Each call replaces the previous answer.
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake([
        'api.steampowered.com/IPlayerService/GetOwnedGames/*' => Http::response(['response' => ['games' => [
            ['appid' => 10, 'name' => 'Test Quest', 'playtime_forever' => $minutes, 'rtime_last_played' => strtotime($lastPlayed.' UTC')],
        ]]]),
        'api.steampowered.com/IPlayerService/GetRecentlyPlayedGames/*' => Http::response(['response' => []]),
    ]);

    test()->artisan('site:sync steam')->assertSuccessful();
}

function malSays(array $listStatus): void
{
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['api.myanimelist.net/*' => Http::response([
        'data' => [['node' => ['id' => 1, 'title' => 'Test Saga', 'num_episodes' => 12], 'list_status' => $listStatus]],
        'paging' => [],
    ])]);

    test()->artisan('site:sync mal')->assertSuccessful();
}

/** What's on file, as [day, amount] pairs in order. */
function dayLogs(): array
{
    return DayLog::orderBy('day')->get()->map(fn (DayLog $log) => [$log->day, $log->amount])->all();
}

test('time played is put on file under the day it was played', function () {
    steamSays(600, '2026-03-01 20:00');
    expect(dayLogs())->toBe([]); // First seen: 600 minutes is the game's whole history, not that day.

    steamSays(645, '2026-03-02 19:00');
    steamSays(645, '2026-03-02 19:00');
    steamSays(675, '2026-03-02 23:30');
    steamSays(700, '2026-03-05 21:00');

    expect(dayLogs())->toBe([['2026-03-02', 75], ['2026-03-05', 25]])
        ->and(DayLog::first()->subject->is(SteamGame::sole()))->toBeTrue();
});

test('episodes watched are put on file, and starting a rewatch takes nothing away', function () {
    malSays(['status' => 'watching', 'num_episodes_watched' => 3, 'updated_at' => '2026-03-01T20:00:00+00:00']);
    malSays(['status' => 'watching', 'num_episodes_watched' => 5, 'updated_at' => '2026-03-02T20:00:00+00:00']);
    malSays(['status' => 'watching', 'num_episodes_watched' => 0, 'updated_at' => '2026-03-03T20:00:00+00:00']);

    expect(dayLogs())->toBe([['2026-03-02', 2]]);
});

test('new code in a project is put on file', function () {
    $repo = fn (string $pushedAt) => Http::response([['id' => 1, 'name' => 'test-site', 'full_name' => 'example-user/test-site', 'html_url' => 'https://github.com/example-user/test-site', 'pushed_at' => $pushedAt]]);
    Http::fake(['api.github.com/*' => Http::sequence([$repo('2026-03-01T10:00:00Z'), $repo('2026-03-01T10:00:00Z'), $repo('2026-03-04T10:00:00Z')])]);

    foreach (range(1, 3) as $run) {
        $this->artisan('site:sync github')->assertSuccessful();
    }

    expect(dayLogs())->toBe([['2026-03-04', 1]])->and(DayLog::sole()->subject->is(GithubRepo::sole()))->toBeTrue();
});

test('a failed sync puts nothing on file', function () {
    SteamGame::create(['appid' => 10, 'name' => 'Test Quest', 'playtime_forever' => 600]);
    Http::fake(['api.steampowered.com/*' => Http::response('Service unavailable', 503)]);

    $this->artisan('site:sync steam')->assertFailed();

    expect(dayLogs())->toBe([]);
});

test('hidden and removed items are left out of what may be shown', function () {
    $shown = SteamGame::create(['appid' => 10, 'name' => 'Shown', 'playtime_forever' => 1]);
    $hidden = SteamGame::create(['appid' => 20, 'name' => 'Hidden', 'playtime_forever' => 1]);
    $hidden->update(['is_hidden' => true]);

    foreach ([[$shown->id, 'game'], [$hidden->id, 'game'], [999, 'project']] as [$id, $type]) {
        DayLog::create(['day' => '2026-03-01', 'subject_type' => $type, 'subject_id' => $id, 'amount' => 30]);
    }

    expect(DayLog::visible()->get()->map(fn (DayLog $log) => $log->subject->name)->all())->toBe(['Shown']);
});

test('the day a show was finished comes from the list and does not move later', function (array $first, array $later, ?string $expected) {
    malSays($first + ['status' => 'completed', 'updated_at' => '2026-03-01T20:00:00+00:00']);
    malSays($later + ['status' => 'completed', 'updated_at' => '2026-06-09T20:00:00+00:00']);

    expect(AnimeEntry::sole()->finished_on?->toDateString())->toBe($expected);
})->with([
    'a date on the list' => [['finish_date' => '2026-02-27'], ['finish_date' => '2026-02-27'], '2026-02-27'],
    'no date: the day it was first seen as completed' => [[], ['score' => 9], '2026-03-01'],
    'only a month: treated as no date' => [['finish_date' => '2026-02'], [], '2026-03-01'],
    'a date added afterwards wins' => [[], ['finish_date' => '2025-12-30'], '2025-12-30'],
    'no longer completed' => [[], ['status' => 'watching'], null],
]);

test('the music of each year is kept on its own', function () {
    config(['services.spotify.client_id' => 'test-id', 'services.spotify.client_secret' => 'test-secret']);
    ServiceToken::create(['provider' => 'spotify', 'access_token' => 'token', 'refresh_token' => 'refresh', 'expires_at' => now()->addYears(9)]);
    $artist = fn (string $name) => Http::response(['items' => [['id' => 'a', 'name' => $name]]]);
    Http::fake([
        'api.spotify.com/v1/me/player/currently-playing*' => Http::response(null, 204),
        'api.spotify.com/v1/me/top/artists*long_term*' => Http::sequence([$artist('Sound of 2026'), $artist('Sound of 2027')]),
        'api.spotify.com/v1/me' => Http::response(['id' => 'example_user']),
        'api.spotify.com/*' => Http::response(['items' => []]),
    ]);

    $this->travelTo('2026-12-31 22:00:00');
    $this->artisan('site:sync spotify')->assertSuccessful();
    $this->travelTo('2027-01-01 09:00:00');
    $this->artisan('site:sync spotify')->assertSuccessful();

    $topArtist = fn (int $year) => ProviderSnapshot::for(SyncSpotify::yearKey($year))->payload['top_artists'][0]['name'];
    expect($topArtist(2026))->toBe('Sound of 2026')->and($topArtist(2027))->toBe('Sound of 2027');
});
