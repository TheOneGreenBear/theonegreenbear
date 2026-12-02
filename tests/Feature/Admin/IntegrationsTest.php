<?php

use App\Actions\Sync\SyncSpotify;
use App\Models\ServiceToken;
use App\Models\SyncRun;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();

    config([
        'site.owner_email' => 'owner@example.com',
        'services.steam.key' => 'test-key',
        'services.steam.steam_id' => '76561190000000000',
        'services.myanimelist.client_id' => null,
        'services.spotify.client_id' => 'test-client-id',
        'services.spotify.client_secret' => 'test-client-secret',
        'services.spotify.redirect' => 'https://example.com/spotify/callback',
        'services.github.username' => null,
    ]);
});

test('guests are redirected to the login page', function () {
    $this->get(route('admin.integrations'))->assertRedirect(route('login'));
});

test('other users are forbidden', function () {
    $this->actingAs(User::factory()->create(['email' => 'visitor@example.com']))
        ->get(route('admin.integrations'))
        ->assertForbidden();
});

test('the owner sees a card for each provider', function () {
    $this->actingAs(siteOwner())
        ->get(route('admin.integrations'))
        ->assertOk()
        ->assertSee(['data-provider="steam"', 'data-provider="mal"', 'data-provider="spotify"', 'data-provider="github"'], escape: false)
        ->assertSee(['Never synced', 'Not set up', 'Not connected', 'Connect Spotify']);
});

test('the admin sidebar shows the site name and logo, not the starter kit', function () {
    config(['app.name' => 'TheOneGreenBear']);

    $this->actingAs(siteOwner())
        ->get(route('admin.integrations'))
        ->assertSee(['TheOneGreenBear', 'img/TheOneGreenBearLogo.png'])
        ->assertDontSee('Laravel Starter Kit');
});
test('the owner sees the last run status, item count and error', function () {
    SyncRun::create(['provider' => 'steam', 'status' => SyncRun::SUCCEEDED, 'items' => 1234, 'duration_ms' => 10]);
    SyncRun::create(['provider' => 'steam', 'status' => SyncRun::FAILED, 'error' => 'HTTP request returned status code 500', 'duration_ms' => 10]);

    $this->actingAs(siteOwner())
        ->get(route('admin.integrations'))
        ->assertOk()
        ->assertSee(['Failed', '1,234', 'HTTP request returned status code 500']);
});

test('a connected spotify account is not asked to connect again', function () {
    ServiceToken::create([
        'provider' => 'spotify',
        'access_token' => 'test-access-token',
        'refresh_token' => 'test-refresh-token',
        'expires_at' => now()->addHour(),
    ]);

    $this->actingAs(siteOwner())
        ->get(route('admin.integrations'))
        ->assertDontSee('Not connected')
        ->assertDontSee('Connect Spotify');
});

test('the owner can run a sync straight away', function () {
    Http::fake([
        'api.steampowered.com/IPlayerService/GetOwnedGames/*' => Http::response(['response' => ['games' => [
            ['appid' => 10, 'name' => 'Test Quest', 'playtime_forever' => 600],
        ]]]),
        'api.steampowered.com/IPlayerService/GetRecentlyPlayedGames/*' => Http::response(['response' => ['games' => []]]),
    ]);

    $this->actingAs(siteOwner())
        ->post(route('admin.integrations.sync', 'steam'))
        ->assertRedirect(route('admin.integrations'))
        ->assertSessionHas('sync_status', 'Steam synced 1 item.');

    expect(SyncRun::sole())
        ->provider->toBe('steam')
        ->status->toBe(SyncRun::SUCCEEDED);
});

test('a failed sync shows the error', function () {
    Http::fake(['api.steampowered.com/*' => Http::response('Server error', 500)]);

    $this->actingAs(siteOwner())
        ->post(route('admin.integrations.sync', 'steam'))
        ->assertRedirect(route('admin.integrations'))
        ->assertSessionHas('sync_error', fn (string $message) => str_starts_with($message, 'Steam sync failed:'));

    expect(SyncRun::sole()->status)->toBe(SyncRun::FAILED);
});

test('a paused spotify sync says why it was skipped', function () {
    ServiceToken::create([
        'provider' => 'spotify',
        'access_token' => 'test-access-token',
        'refresh_token' => 'test-refresh-token',
        'expires_at' => now()->addHour(),
    ]);
    $this->travelTo(now()->setTime(18, 0));
    Cache::put(SyncSpotify::PAUSE_KEY, now()->addMinutes(70)->toIso8601String(), 4200);
    Http::fake();

    $this->actingAs(siteOwner())
        ->post(route('admin.integrations.sync', 'spotify'))
        ->assertSessionHas('sync_error', 'Spotify was skipped. Spotify asked us to slow down, so syncing is paused until 19:10 UTC.');

    Http::assertNothingSent();
    expect(SyncRun::sole())->status->toBe(SyncRun::SKIPPED);

    $this->get(route('admin.integrations'))
        ->assertSee(['Skipped', 'paused until 19:10 UTC']);
});

test('only the owner can run a sync', function () {
    $this->actingAs(User::factory()->create(['email' => 'visitor@example.com']))
        ->post(route('admin.integrations.sync', 'steam'))
        ->assertForbidden();

    expect(SyncRun::count())->toBe(0);
});

test('unknown providers are not routed', function () {
    $this->actingAs(siteOwner())
        ->post('/admin/integrations/sync/nope')
        ->assertNotFound();
});
