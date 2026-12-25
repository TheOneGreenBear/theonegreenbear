<?php

use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\Post;
use App\Models\Setting;
use App\Models\SteamGame;
use App\Models\UsesItem;
use App\Models\Workout;
use App\Support\SitePages;

test('every public page loads for guests', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['home', 'about', 'projects', 'games', 'anime', 'gym', 'garage', 'debrief', 'uses', 'station', 'blog.index', 'contact', 'guestbook']);

test('the menu leads to every page', function () {
    Setting::put('station.enabled', true);
    $menu = str($this->get(route('about'))->getContent())->betweenFirst('<nav', '</nav>')->value();

    foreach (array_keys(SitePages::all()) as $route) {
        expect($menu)->toContain('href="'.route($route).'"');
    }
});

test('now redirects to the now section of the about page', function () {
    $this->get('/now')->assertRedirect('/about#now');
});

test('the about page shows the saved copy', function () {
    Setting::putMany([
        'about.tagline' => 'Tagline for testing',
        'about.body' => 'A **bold** test bio.',
        'now.body' => '- Testing the now page',
        'about.skills' => 'PHP, Pest',
    ]);

    $this->get(route('about'))
        ->assertOk()
        ->assertSee('Tagline for testing')
        ->assertSee('<strong>bold</strong>', escape: false)
        ->assertSee('Testing the now page')
        ->assertSee('Pest');
});

test('about copy escapes raw html', function () {
    Setting::put('about.body', '<script>alert(1)</script>');

    $this->get(route('about'))->assertDontSee('<script>alert(1)</script>', escape: false);
});

test('social links from settings show on the home page', function () {
    Setting::put('socials', ['github' => 'https://github.com/example']);

    $this->get(route('home'))->assertSee('https://github.com/example');
});

test('the uses page groups items by category', function () {
    UsesItem::create(['category' => 'Desk', 'name' => 'Test Keyboard']);
    UsesItem::create(['category' => 'Software', 'name' => 'Test Editor', 'url' => 'https://example.com/editor']);

    $this->get(route('uses'))
        ->assertOk()
        ->assertSeeInOrder(['Desk', 'Test Keyboard', 'Software', 'Test Editor'])
        ->assertSee('https://example.com/editor');
});

test('the gym page shows sessions and personal bests', function () {
    $workout = Workout::create(['performed_on' => now()->subDay(), 'title' => 'Push day', 'focus' => 'push', 'duration_minutes' => 60]);
    $workout->sets()->create(['exercise' => 'Bench press', 'sets' => 3, 'reps' => 5, 'weight_kg' => 80]);
    $workout->sets()->create(['exercise' => 'Bench press', 'sets' => 1, 'reps' => 1, 'weight_kg' => 100, 'position' => 1]);

    $this->get(route('gym'))
        ->assertOk()
        ->assertSee('Push day')
        ->assertSee('Personal bests')
        ->assertSee('100');
});

test('hidden synced items stay off the public pages', function () {
    GithubRepo::create(['github_id' => 1, 'name' => 'Visible-Repo', 'full_name' => 'example/Visible-Repo', 'html_url' => 'https://github.com/example/a', 'topics' => []]);
    GithubRepo::create(['github_id' => 2, 'name' => 'Secret-Repo', 'full_name' => 'example/Secret-Repo', 'html_url' => 'https://github.com/example/b', 'topics' => [], 'is_hidden' => true]);
    SteamGame::create(['appid' => 1, 'name' => 'Hidden Game', 'playtime_forever' => 600, 'is_hidden' => true]);
    AnimeEntry::create(['mal_id' => 1, 'title' => 'Hidden Anime', 'status' => 'completed', 'is_hidden' => true]);

    $this->get(route('projects'))->assertSee('Visible Repo')->assertDontSee('Secret Repo');
    $this->get(route('games'))->assertDontSee('Hidden Game');
    $this->get(route('anime'))->assertDontSee('Hidden Anime');
});

test('pinned projects lead with the owner note', function () {
    GithubRepo::create(['github_id' => 1, 'name' => 'Pinned-Repo', 'full_name' => 'example/Pinned-Repo', 'html_url' => 'https://github.com/example/a', 'topics' => [], 'is_pinned' => true, 'owner_note' => 'My favourite build']);

    $this->get(route('projects'))->assertSee('Featured')->assertSee('My favourite build');
});

test('security.txt says where to report a problem and never goes out of date', function () {
    $this->travelTo('2031-03-10 15:30:00');

    $this->get('/.well-known/security.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Contact: '.route('contact'))
        ->assertSee('Expires: 2031-09-10T00:00:00Z');
});

test('password managers are sent to the change password page', function () {
    $this->get('/.well-known/change-password')->assertRedirect(route('user-password.edit'));
});

test('the sitemap lists pages and published posts only', function () {
    $live = Post::factory()->create(['slug' => 'live-post']);
    Post::factory()->draft()->create(['slug' => 'draft-post']);

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(route('blog.show', $live))
        ->assertSee(route('gym'))
        ->assertDontSee('draft-post');
});
