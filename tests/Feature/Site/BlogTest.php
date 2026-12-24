<?php

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;

test('the blog lists published posts newest first', function () {
    Post::factory()->create(['title' => 'Older post', 'published_at' => now()->subWeek()]);
    Post::factory()->create(['title' => 'Newer post', 'published_at' => now()->subDay()]);

    $this->get(route('blog.index'))->assertOk()->assertSeeInOrder(['Newer post', 'Older post']);
});

test('drafts and scheduled posts are not listed', function () {
    Post::factory()->draft()->create(['title' => 'Secret draft']);
    Post::factory()->scheduled()->create(['title' => 'Future post']);
    Post::factory()->create(['title' => 'Live post']);

    $this->get(route('blog.index'))->assertSee('Live post')->assertDontSee('Secret draft')->assertDontSee('Future post');
});

test('drafts are not found by visitors but the owner can preview them', function () {
    $draft = Post::factory()->draft()->create();

    $this->get(route('blog.show', $draft))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('blog.show', $draft))->assertNotFound();

    $this->actingAs(siteOwner())->get(route('blog.show', $draft))->assertOk()->assertSee('Preview: draft');
});

test('a post renders markdown and escapes raw html', function () {
    $post = Post::factory()->create(['body' => "## Section\n\n**Bold** <script>alert(1)</script>"]);

    $this->get(route('blog.show', $post))
        ->assertOk()
        ->assertSee('<h2 id="section">Section <a href="#section"', escape: false)
        ->assertSee('<strong>Bold</strong>', escape: false)
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});

test('a longer post lists its sections, each with its own link', function () {
    $post = Post::factory()->create(['body' => "## Setup\n\nOne\n\n### Setup\n\nTwo\n\n## R&D <i>notes</i>\n\nThree\n\n## 第一章\n\nFour"]);

    $this->get(route('blog.show', $post))
        ->assertSee('Contents')
        ->assertSeeInOrder(['href="#setup"', 'href="#setup-2"', 'href="#rd-inotesi"', 'href="#section"', '<h2 id="setup">'], false)
        ->assertSee('<h3 id="setup-2">', false)
        ->assertDontSee('<i>notes</i>', false);
});

test('a short post has no contents box', function () {
    $post = Post::factory()->create(['body' => "## One\n\nText\n\n## Two\n\nText"]);

    $this->get(route('blog.show', $post))->assertDontSee('contents-heading', false);
});

test('the feed and summaries leave out the heading links', function () {
    $post = Post::factory()->create(['excerpt' => null, 'body' => "## Section\n\nHello"]);

    expect($post->summary())->toBe("Section\nHello")
        ->and($this->get(route('feed'))->getContent())->toContain('<h2>Section</h2>')->not->toContain('heading-link');
});

test('related posts are the live ones sharing the most tags', function () {
    [$laravel, $pi, $gym] = collect(['laravel', 'pi', 'gym'])->map(fn (string $name) => Tag::create(['name' => $name, 'slug' => $name]))->all();
    $make = function (string $title, array $tags, ?DateTimeInterface $date = null) {
        $post = Post::factory()->create(['title' => $title, 'published_at' => $date ?? now()->subDay()]);
        $post->tags()->attach(collect($tags)->pluck('id'));

        return $post;
    };

    $post = $make('This one', [$laravel, $pi]);
    $make('One tag, recent', [$laravel], now()->subHour());
    $make('Both tags', [$laravel, $pi], now()->subMonth());
    $make('One tag, old', [$pi], now()->subYear());
    $make('Other topic', [$gym]);
    $make('Not out yet', [$laravel, $pi], now()->addDay());

    expect($post->related()->pluck('title')->all())->toBe(['Both tags', 'One tag, recent']);
    $this->get(route('blog.show', $post))->assertSeeInOrder(['Related files', 'Both tags', 'One tag, recent']);
    expect(Post::factory()->create()->related())->toBeEmpty();
});

test('reading a post counts a view', function () {
    $post = Post::factory()->create();

    $this->get(route('blog.show', $post));
    $this->get(route('blog.show', $post));

    expect($post->fresh())
        ->views->toBe(2)
        ->updated_at->toEqual($post->updated_at);
});

test('posts can be filtered by tag', function () {
    $tagged = Post::factory()->create(['title' => 'Tagged post']);
    Post::factory()->create(['title' => 'Untagged post']);
    $tagged->tags()->attach(Tag::create(['name' => 'Laravel', 'slug' => 'laravel']));

    $this->get(route('blog.tag', 'laravel'))->assertSee('Tagged post')->assertDontSee('Untagged post');
});

test('posts can be searched', function () {
    Post::factory()->create(['title' => 'Deadlift diary']);
    Post::factory()->create(['title' => 'Something else']);

    $this->get(route('blog.index', ['q' => 'deadlift']))->assertSee('Deadlift diary')->assertDontSee('Something else');
});

test('the rss feed lists published posts', function () {
    Post::factory()->create(['title' => 'Feed post']);
    Post::factory()->draft()->create(['title' => 'Feed draft']);

    $response = $this->get(route('feed'))->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');

    expect($response->getContent())
        ->toContain('<title>Feed post</title>')
        ->not->toContain('Feed draft');

    // It must be well-formed XML.
    expect(simplexml_load_string($response->getContent()))->not->toBeFalse();
});

test('slugs are generated from the title', function () {
    $post = Post::create(['title' => 'Hello World Again', 'body' => 'Body']);

    expect($post->slug)->toBe('hello-world-again');
});

test('deleting a post removes its comments, favourites and reactions', function () {
    $post = Post::factory()->create();
    $user = User::factory()->create();
    $post->comments()->create(['user_id' => $user->id, 'body' => 'Hi']);
    $post->favourites()->create(['user_id' => $user->id]);
    $post->reactions()->create(['user_id' => $user->id, 'type' => 'like']);

    $post->delete();

    expect($user->comments()->count())->toBe(0)
        ->and($user->favourites()->count())->toBe(0)
        ->and($user->reactions()->count())->toBe(0);
});
