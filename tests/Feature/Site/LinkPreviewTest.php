<?php

use App\Models\Post;
use App\Models\Tag;

test('every public page describes itself for link previews', function (string $route) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee('<meta property="og:title"', false)
        ->assertSee('<meta property="og:image" content="'.asset('img/social-card.jpg').'">', false)
        ->assertSee('<link rel="canonical" href="'.route($route).'">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
})->with(['about', 'projects', 'games', 'anime', 'spotify', 'gym', 'debrief', 'uses', 'station', 'blog.index', 'contact', 'guestbook', 'privacy']);

test('the home page has one title and one canonical address', function () {
    config(['app.url' => 'https://www.example.com']);

    $html = $this->get('http://192.0.2.10/')->assertOk()->getContent();

    expect(substr_count($html, '<title>'))->toBe(1)
        ->and($html)->toContain('<link rel="canonical" href="https://www.example.com/">');
});

test('a post is previewed with its own title, summary and cover', function () {
    $post = Post::factory()->create(['title' => 'A <b>bold</b> title', 'excerpt' => 'What it is about', 'cover_url' => 'https://example.com/cover.jpg']);

    $response = $this->get(route('blog.show', $post).'?utm_source=somewhere');

    $response->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<meta property="og:title" content="A &lt;b&gt;bold&lt;/b&gt; title">', false)
        ->assertSee('<meta property="og:description" content="What it is about">', false)
        ->assertSee('<meta property="og:image" content="https://example.com/cover.jpg">', false)
        ->assertSee('<link rel="canonical" href="'.route('blog.show', $post).'">', false);
});

test('search engines get the post details, and a title cannot break out of them', function () {
    $post = Post::factory()->create(['title' => '</script><script>alert(1)</script>']);

    $html = $this->get(route('blog.show', $post))->getContent();
    preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $data);

    expect($html)->not->toContain('<script>alert(1)')
        ->and(json_decode($data[1], true))
        ->toMatchArray(['@type' => 'BlogPosting', 'headline' => '</script><script>alert(1)</script>', 'mainEntityOfPage' => route('blog.show', $post)]);
});

test('drafts give search engines nothing', function () {
    $draft = Post::factory()->draft()->create();

    $this->actingAs(siteOwner())->get(route('blog.show', $draft))->assertOk()->assertDontSee('ld+json', false);
});

test('the second page of a list has its own canonical address', function () {
    $tag = Tag::create(['name' => 'Laravel', 'slug' => 'laravel']);
    Post::factory()->count(10)->create()->each(fn (Post $post) => $post->tags()->attach($tag));

    $this->get(route('blog.tag', $tag).'?page=2')->assertSee('<link rel="canonical" href="'.route('blog.tag', $tag).'?page=2">', false);
    $this->get(route('blog.tag', $tag).'?page=1')->assertSee('<link rel="canonical" href="'.route('blog.tag', $tag).'">', false);
});
