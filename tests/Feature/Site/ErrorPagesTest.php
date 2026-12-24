<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('an unknown address says so in the style of the site, without starting a session', function () {
    $response = $this->get('/no-such-page')->assertNotFound()
        ->assertSee('Nothing on file')
        ->assertSee('data-search-open', escape: false)
        ->assertDontSee(route('login'));

    expect($response->headers->getCookies())->toBe([]);
});

test('a missing post on a known address still knows who is looking', function () {
    $this->get('/blog/no-such-post')->assertNotFound()->assertSee('Nothing on file')->assertSee(route('login'));
    $this->actingAs(User::factory()->create())->get('/blog/no-such-post')->assertNotFound()->assertDontSee(route('login'));
});

test('someone without access gets the no clearance page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.overview'))
        ->assertForbidden()
        ->assertSee('No clearance');
});

test('an expired form leads back to that form, but never to another site', function () {
    Route::get('/_test/expired', fn () => abort(419))->middleware('web');

    $this->get('/_test/expired', ['Referer' => route('contact')])->assertStatus(419)
        ->assertSee('Out of time')
        ->assertSee('href="'.route('contact').'" class="notice-button"', escape: false);

    $this->get('/_test/expired', ['Referer' => 'https://example.com/trap'])->assertStatus(419)
        ->assertDontSee('example.com/trap')
        ->assertSee('href="'.route('home').'" class="notice-button"', escape: false);
});

test('someone who goes too fast is told how long to wait', function (?int $seconds, string $wait) {
    Route::get('/_test/fast', fn () => abort(429, headers: $seconds ? ['Retry-After' => $seconds] : []))->middleware('web');

    $this->get('/_test/fast')->assertTooManyRequests()->assertSee("Wait {$wait} and try again.");
})->with([[null, 'a moment'], [20, 'a minute'], [61, '2 minutes'], [3600, '60 minutes']]);

test('an address that only takes forms explains itself', function () {
    $this->get('/logout')->assertStatus(405)->assertSee('Not like that');
});

test('the page for a broken site shows no details and needs no database', function () {
    config(['app.debug' => false]);
    Route::get('/_test/broken', fn () => throw new RuntimeException('Secret detail'));
    $this->expectsDatabaseQueryCount(0);

    $this->get('/_test/broken')->assertInternalServerError()
        ->assertSee('Something broke')
        ->assertDontSee('Secret detail');
});
