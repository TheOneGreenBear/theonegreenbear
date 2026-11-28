<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\UsesItem;
use App\Models\Workout;

test('every public page loads for guests', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['home', 'about', 'projects', 'games', 'anime', 'gym', 'uses', 'blog.index']);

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
