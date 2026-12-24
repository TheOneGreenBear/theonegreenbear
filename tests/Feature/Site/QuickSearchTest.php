<?php

use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\Post;
use App\Models\SteamGame;
use App\Models\Tag;
use App\Models\User;
use App\Models\UsesItem;

/** Something of every kind that quick search can find. */
function makeSearchableThings(): void
{
    Post::factory()->create(['title' => 'Deadlift diary'])->tags()->attach(Tag::create(['name' => 'gym', 'slug' => 'gym']));
    GithubRepo::create(['github_id' => 1, 'name' => 'side-project', 'full_name' => 'someone/side-project', 'html_url' => 'https://github.com/someone/side-project', 'language' => 'PHP', 'description' => 'A small tool', 'topics' => ['featured']]);
    SteamGame::create(['appid' => 10, 'name' => 'Pinned and played', 'playtime_forever' => 900, 'playtime_2weeks' => 60])->update(['is_pinned' => true]);
    SteamGame::create(['appid' => 20, 'name' => 'Only in the top ten', 'playtime_forever' => 600]);
    AnimeEntry::create(['mal_id' => 1, 'title' => 'Finished show', 'status' => 'completed', 'score' => 9]);
    AnimeEntry::create(['mal_id' => 2, 'title' => 'Current show', 'status' => 'watching']);
    UsesItem::create(['category' => 'Desk kit', 'name' => 'Test keyboard', 'description' => 'Clicky']);
}

/** The items of each group, by the group's name. */
function searchGroups(mixed $response): array
{
    return collect($response->assertOk()->json())->pluck('items', 'name')->all();
}

test('quick search finds the pages and what the public lists show', function () {
    makeSearchableThings();

    $groups = searchGroups($this->get(route('search')));

    expect(array_keys($groups))->toBe(['Pages', 'Posts', 'Projects', 'Games', 'Anime', 'Uses'])
        ->and($groups['Posts'][0])->toMatchArray(['title' => 'Deadlift diary', 'detail' => now()->subDay()->format('j M Y').' · gym'])
        ->and($groups['Projects'][0])->toMatchArray(['detail' => 'PHP · A small tool'])
        ->and(array_column($groups['Games'], 'title'))->toBe(['Pinned and played', 'Only in the top ten'])
        ->and(array_column($groups['Anime'], 'detail'))->toBe(['Completed · ★ 9', 'Watching'])
        ->and($groups['Uses'][0])->toMatchArray(['title' => 'Test keyboard', 'url' => '/uses#uses-desk-kit']);
});

test('drafts, hidden items and games that are not on the games page are left out', function () {
    Post::factory()->draft()->create(['title' => 'Secret draft']);
    Post::factory()->scheduled()->create(['title' => 'Future post']);
    GithubRepo::create(['github_id' => 1, 'name' => 'secret-tool', 'full_name' => 'someone/secret-tool', 'html_url' => 'https://github.com/someone/secret-tool', 'topics' => []])->update(['is_hidden' => true]);
    AnimeEntry::create(['mal_id' => 1, 'title' => 'Secret show', 'status' => 'watching'])->update(['is_hidden' => true]);
    SteamGame::create(['appid' => 10, 'name' => 'Secret game', 'playtime_forever' => 900])->update(['is_hidden' => true]);
    SteamGame::create(['appid' => 20, 'name' => 'Never played', 'playtime_forever' => 0]);

    // The owner sees the same list of content as everyone else.
    foreach ([null, siteOwner()] as $visitor) {
        $visitor && $this->actingAs($visitor);

        expect(array_diff(array_keys(searchGroups($this->get(route('search')))), ['Pages', 'Admin']))->toBeEmpty();
    }
});

test('every result leads to a place that exists', function () {
    makeSearchableThings();
    $this->actingAs(siteOwner());

    foreach (searchGroups($this->get(route('search'))) as $items) {
        foreach ($items as $item) {
            [$address, $id] = explode('#', $item['url']) + [1 => null];
            $html = $this->followingRedirects()->get($address)->assertOk()->getContent();

            // Exactly once, or the browser would jump to the wrong copy.
            if ($id) {
                expect(substr_count($html, "id=\"{$id}\""))->toBe(1, "{$item['title']} should be on {$address} once");
            }
        }
    }
});

test('quick search knows every page in the sitemap', function () {
    $sitemap = simplexml_load_string($this->get(route('sitemap'))->getContent());
    $pages = array_map(fn ($url) => parse_url((string) $url->loc, PHP_URL_PATH) ?? '/', iterator_to_array($sitemap->url, false));

    expect(array_column(searchGroups($this->get(route('search')))['Pages'], 'url'))->toEqualCanonicalizing($pages);
});

test('account and admin pages are only offered to those who can open them', function () {
    $names = fn () => collect(searchGroups($this->get(route('search'))))->map(fn (array $items) => array_column($items, 'title'));

    $this->actingAs(siteOwner());
    expect($names())->toHaveKey('Admin')->and($names()['Pages'])->toContain('Your file');

    $this->actingAs(User::factory()->create());
    expect($names())->not->toHaveKey('Admin')->and($names()['Pages'])->toContain('Your file');

    // Guests get the stored copy, which must be the guest version.
    auth()->logout();
    expect($names())->not->toHaveKey('Admin')->and($names()['Pages'])->not->toContain('Your file');
});

test('the stored copy is still served as data, not as a page', function () {
    $this->get(route('search'))->assertHeader('X-Page-Cache', 'MISS')->assertHeader('Content-Type', 'application/json');
    $this->get(route('search'))->assertHeader('X-Page-Cache', 'HIT')->assertHeader('Content-Type', 'application/json');
});

test('the search box is on the home page and on the inner pages', function (string $route) {
    $this->get(route($route))->assertSee('data-search="/search.json"', false)->assertSee('data-search-open', false);
})->with(['home', 'about', 'contact', 'login']);
