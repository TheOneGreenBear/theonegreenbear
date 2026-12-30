<?php

use App\Models\GithubRepo;
use App\Models\Post;
use App\Models\Recommendation;
use App\Models\SyncRun;
use App\Models\User;
use App\Models\UsesItem;
use App\Models\Workout;
use App\Support\PageCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/** Keep the cache in the database, as the live site does (tests normally use memory). */
function useDatabaseCache(): void
{
    config(['cache.default' => 'database']);
}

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

test('a new release does not serve pages built by the one before', function () {
    PageCache::put('a-page', PageCache::version(), 'Links to the old stylesheet', 'text/html');
    expect(PageCache::get('a-page'))->not->toBeNull();

    // Every release lives in a folder of its own.
    $this->app->setBasePath('/srv/example/releases/next');

    expect(PageCache::get('a-page'))->toBeNull();
});

test('deleting content clears the cache', function () {
    $item = UsesItem::create(['category' => 'Desk', 'name' => 'Test Keyboard']);
    $this->get(route('uses'))->assertSee('Test Keyboard');

    $item->delete();

    $this->get(route('uses'))->assertDontSee('Test Keyboard');
});

test('saving, reacting and sending a tip leave the cache alone', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create();
    $this->get(route('blog.index'));
    $version = PageCache::version();

    $post->favourites()->create(['user_id' => $user->id])->delete();
    $post->reactions()->create(['user_id' => $user->id, 'type' => 'like'])->delete();
    Recommendation::create(['user_id' => $user->id, 'category' => 'music', 'title' => 'Test Album', 'status' => 'pending']);
    $user->discoveries()->create(['name' => 'cable']);
    expect(PageCache::version())->toBe($version);

    $post->comments()->create(['user_id' => $user->id, 'body' => 'Hello']);
    expect(PageCache::version())->not->toBe($version);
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

test('pages with unexpected query strings are not stored', function (string $query) {
    $this->get(route('uses').$query)->assertOk()->assertHeaderMissing('X-Page-Cache');
})->with(['?utm_source=example', '?page=2', '?page=2&page2=3']);

test('each numbered page of a list is stored on its own', function () {
    Post::factory()->count(10)->create();

    $this->get(route('blog.index', ['page' => 2]))->assertOk()->assertHeader('X-Page-Cache', 'MISS');
    $second = $this->get(route('blog.index', ['page' => 2]))->assertHeader('X-Page-Cache', 'HIT')->getContent();

    expect($this->get(route('blog.index'))->assertHeader('X-Page-Cache', 'MISS')->getContent())->not->toBe($second);
});

test('odd page numbers are answered but not stored', function (string $query) {
    Post::factory()->create();

    $this->get(route('blog.index').$query)->assertOk()->assertHeaderMissing('X-Page-Cache');
})->with(['?page=01', '?page=0', '?page=-1', '?page=abc', '?page[]=1', '?page=1&q=hello']);

test('a page number past the end is not found', function (string $route, array $parameters) {
    $post = Post::factory()->create();
    $post->tags()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    Workout::create(['performed_on' => now(), 'title' => 'Push day', 'focus' => 'push']);

    $this->get(route($route, $parameters + ['page' => 1]))->assertOk();
    $this->get(route($route, $parameters + ['page' => 2]))->assertNotFound()->assertHeaderMissing('X-Page-Cache');
})->with([
    'blog' => ['blog.index', []],
    'tag' => ['blog.tag', ['tag' => 'laravel']],
    'gym' => ['gym', []],
]);

test('made-up addresses for a page never add copies of it', function () {
    useDatabaseCache();

    foreach (['/about', '/about?page=1', '/about?page=77', '/about?x=1', '/%61bout', '/abou%74'] as $address) {
        $this->get($address)->assertOk();
    }

    expect(DB::table('cache')->where('key', 'like', '%page-cache:%')->where('key', 'not like', '%:version')->count())->toBe(1);
});

test('rebuilding a page after a change replaces the old copy', function () {
    useDatabaseCache();

    foreach (range(1, 3) as $i) {
        $this->get(route('uses'))->assertHeader('X-Page-Cache', 'MISS');
        PageCache::flush();
    }

    expect(DB::table('cache')->where('key', 'like', '%page-cache:%')->where('key', 'not like', '%:version')->count())->toBe(1);
});

test('expired cache entries are deleted on a schedule', function () {
    useDatabaseCache();
    Cache::put('register:192.0.2.10', 1, 60);
    Cache::put('still-needed', 1, 7200);

    $this->travel(2)->minutes();
    $this->artisan('site:prune-cache')->expectsOutputToContain('1 expired cache entries removed')->assertSuccessful();

    expect(DB::table('cache')->pluck('key')->implode(' '))->toContain('still-needed')->not->toContain('192.0.2.10');
});

test('pruning does nothing when the cache is not in the database', function () {
    $this->artisan('site:prune-cache')->expectsOutputToContain('nothing to remove')->assertSuccessful();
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
    GithubRepo::create(['github_id' => 1, 'name' => 'demo', 'full_name' => 'example/demo', 'html_url' => 'https://example.com/demo', 'topics' => []]);

    expect($this->get(route($route))->getContent())->not->toContain('wire:snapshot');
})->with(['home', 'about', 'projects', 'games', 'anime', 'spotify', 'gym', 'uses', 'privacy', 'blog.index']);

test('pages with forms or live components are never cached', function (string $route) {
    $this->get(route($route))->assertOk()->assertHeaderMissing('X-Page-Cache');
})->with(['contact', 'guestbook']);

test('the cache can be switched off', function () {
    config(['site.page_cache.enabled' => false]);

    $this->get(route('uses'))->assertHeaderMissing('X-Page-Cache');
});
