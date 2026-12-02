<?php

use App\Models\SyncRun;
use App\Models\User;
use App\Models\UsesItem;
use Illuminate\Support\Facades\Http;

test('a public page is stored on the first visit and served from the cache after', function () {
    $this->get(route('uses'))->assertOk()->assertHeader('X-Page-Cache', 'MISS');
    $this->get(route('uses'))->assertOk()->assertHeader('X-Page-Cache', 'HIT');
});

test('cached pages still get the security headers', function () {
    $this->get(route('uses'));

    $this->get(route('uses'))->assertHeader('X-Page-Cache', 'HIT')->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('saving content clears the cache', function () {
    $this->get(route('uses'))->assertDontSee('Test Keyboard');

    UsesItem::create(['category' => 'Desk', 'name' => 'Test Keyboard']);

    $this->get(route('uses'))->assertHeader('X-Page-Cache', 'MISS')->assertSee('Test Keyboard');
});

test('deleting content clears the cache', function () {
    $item = UsesItem::create(['category' => 'Desk', 'name' => 'Test Keyboard']);
    $this->get(route('uses'))->assertSee('Test Keyboard');

    $item->delete();

    $this->get(route('uses'))->assertDontSee('Test Keyboard');
});

test('a successful sync clears the cache', function () {
    config(['services.steam.key' => 'test-key', 'services.steam.steam_id' => '76561190000000000']);
    Http::fake([
        'api.steampowered.com/IPlayerService/GetOwnedGames/*' => Http::response(['response' => ['games' => [
            ['appid' => 10, 'name' => 'Synced Game', 'playtime_forever' => 600],
        ]]]),
        'api.steampowered.com/IPlayerService/GetRecentlyPlayedGames/*' => Http::response(['response' => ['games' => []]]),
    ]);
    $this->get(route('games'))->assertDontSee('Synced Game');

    $this->artisan('site:sync steam')->assertSuccessful();

    $this->get(route('games'))->assertSee('Synced Game');
});

test('saving models that never show on a page leaves the cache alone', function () {
    $this->get(route('uses'));

    SyncRun::create(['provider' => 'steam', 'status' => SyncRun::FAILED, 'duration_ms' => 1]);
    User::factory()->create(['email' => 'someone@example.com']);

    $this->get(route('uses'))->assertHeader('X-Page-Cache', 'HIT');
});

test('logged-in visitors always get a fresh page', function () {
    $user = User::factory()->create(['email' => 'visitor@example.com']);
    $this->get(route('games'));

    $this->actingAs($user)->get(route('games'))->assertHeaderMissing('X-Page-Cache');
});

test('a logged-in page is never stored for guests', function () {
    $this->actingAs(User::factory()->create(['email' => 'visitor@example.com']))
        ->get(route('privacy'))
        ->assertSee(route('data.edit'));

    auth()->logout();

    $this->get(route('privacy'))->assertHeader('X-Page-Cache', 'MISS')->assertDontSee(route('data.edit'));
});

test('pages with unexpected query strings are not stored', function () {
    $this->get(route('uses', ['utm_source' => 'example']))->assertOk()->assertHeaderMissing('X-Page-Cache');
    $this->get(route('blog.index', ['page' => 2]))->assertHeader('X-Page-Cache', 'MISS');
});

test('a page showing a one-off message is not stored', function () {
    $this->withSession(['_flash' => ['old' => ['favourite_status'], 'new' => []], 'favourite_status' => 'Saved.'])
        ->get(route('uses'))
        ->assertSee('Saved.')
        ->assertHeaderMissing('X-Page-Cache');

    $this->get(route('uses'))->assertDontSee('Saved.');
});

test('each visitor gets their own security token, never the one the page was cached with', function (string $route) {
    $first = $this->get(route($route));
    $firstToken = session()->token();
    $first->assertHeader('X-Page-Cache', 'MISS');

    // A different visitor (a new token) gets the stored copy. Read the token the request
    // actually used once it has run.
    session()->regenerateToken();
    $second = $this->get(route($route))->assertHeader('X-Page-Cache', 'HIT');
    $secondToken = session()->token();

    expect($secondToken)->not->toBe($firstToken)
        ->and($second->getContent())->not->toContain($firstToken)->not->toContain('__PAGE_CACHE_CSRF_TOKEN__');

    if (str_contains($first->getContent(), $firstToken)) {
        expect($second->getContent())->toContain($secondToken);
    }
})->with(['home', 'about', 'projects', 'games', 'anime', 'spotify', 'gym', 'uses', 'privacy', 'blog.index']);

test('a cached page loads the same scripts as a fresh one', function (string $route) {
    $scripts = fn (string $html) => preg_match_all('/<script[^>]*src="([^"]+)"/', $html, $m) ? $m[1] : [];

    $fresh = $this->get(route($route))->assertHeader('X-Page-Cache', 'MISS')->getContent();
    $cached = $this->get(route($route))->assertHeader('X-Page-Cache', 'HIT')->getContent();

    expect($scripts($cached))->toBe($scripts($fresh));
})->with(['home', 'uses', 'gym']);

test('cached pages have no livewire components', function (string $route) {
    expect($this->get(route($route))->getContent())->not->toContain('wire:snapshot');
})->with(['home', 'about', 'projects', 'games', 'anime', 'spotify', 'gym', 'uses', 'privacy', 'blog.index']);

test('pages with forms or live components are never cached', function (string $route) {
    $this->get(route($route))->assertOk()->assertHeaderMissing('X-Page-Cache');
})->with(['contact', 'guestbook']);

test('the cache can be switched off', function () {
    config(['site.page_cache.enabled' => false]);

    $this->get(route('uses'))->assertHeaderMissing('X-Page-Cache');
});
