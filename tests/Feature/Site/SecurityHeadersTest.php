<?php

use App\Models\Post;
use App\Models\Setting;

/** @return array<string, list<string>> The policy's sources per rule, e.g. ['script-src' => ["'self'", …]]. */
function contentSecurityPolicy(string $header): array
{
    return collect(explode('; ', $header))->mapWithKeys(function (string $rule) {
        $parts = explode(' ', $rule);

        return [array_shift($parts) => $parts];
    })->all();
}

test('scripts only run when they come from the site itself', function () {
    $policy = contentSecurityPolicy($this->get(route('home'))->headers->get('Content-Security-Policy'));

    expect($policy['script-src'])->toContain("'self'")->not->toContain("'unsafe-inline'", 'https:', '*')
        ->and($policy['default-src'])->toBe(["'self'"])
        ->and($policy['object-src'])->toBe(["'none'"])
        ->and($policy['frame-src'])->toBe(["'none'"])
        ->and($policy['base-uri'])->toBe(["'self'"])
        ->and($policy['form-action'])->toBe(["'self'"]);
});

test('the policy allows every inline script our pages contain', function (string $route) {
    Post::factory()->create();
    $response = $this->actingAs(siteOwner())->withSession(['auth.password_confirmed_at' => time()])->get(route($route))->assertOk();
    $allowed = contentSecurityPolicy($response->headers->get('Content-Security-Policy'))['script-src'];

    preg_match_all('/<script(?![^>]*\ssrc=)[^>]*>(.*?)<\/script>/s', $response->getContent(), $scripts);
    foreach ($scripts[1] as $script) {
        expect($allowed)->toContain("'sha256-".base64_encode(hash('sha256', $script, binary: true))."'");
    }

    expect($response->getContent())->not->toMatch('/<[^>]+\son[a-z]+\s*=/');
})->with(['home', 'about', 'projects', 'games', 'anime', 'spotify', 'gym', 'debrief', 'uses', 'station', 'privacy', 'contact', 'guestbook', 'recommend', 'blog.index', 'admin.overview', 'admin.integrations', 'admin.settings', 'admin.posts.create', 'profile.edit', 'two-factor.show']);

test('the nonce for scripts added by cloudflare is new for every page, cached or not', function () {
    $nonce = fn () => str($this->get(route('about'))->headers->get('Content-Security-Policy'))->match("/'nonce-(\w{32})'/")->value();

    [$built, $cached] = [$nonce(), $nonce()];

    $this->get(route('about'))->assertHeader('X-Page-Cache', 'HIT');
    expect($built)->toHaveLength(32)->and($cached)->toHaveLength(32)->not->toBe($built);
});

test('error pages and unknown addresses get the same headers', function () {
    config(['app.debug' => false]);
    Setting::put('maintenance.enabled', true);

    foreach (['/no-such-page' => 404, '/about' => 503] as $path => $status) {
        $response = $this->get($path)->assertStatus($status)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        expect($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self'");
    }
});

test('cloudflare\'s robot check is only allowed while it is in use', function () {
    $policy = fn () => contentSecurityPolicy($this->get(route('contact'))->headers->get('Content-Security-Policy'));

    expect($policy()['script-src'])->not->toContain('https://challenges.cloudflare.com');

    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);

    expect($policy()['script-src'])->toContain('https://challenges.cloudflare.com')
        ->and($policy()['frame-src'])->toBe(['https://challenges.cloudflare.com']);
});

test('the policy can be tried out without blocking anything', function () {
    config(['site.csp_report_only' => true]);

    $headers = $this->get(route('home'))->headers;

    expect($headers->get('Content-Security-Policy'))->not->toContain('script-src')
        ->and($headers->get('Content-Security-Policy-Report-Only'))->toContain("script-src 'self'");
});
