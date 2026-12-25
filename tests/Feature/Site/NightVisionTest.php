<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;

// The switch itself lives in the browser (resources/js/NightSwitch.js); these check what it needs from the pages.

/** The tag that puts the night look on, exactly like this: with "defer" or as a module it would run too late. */
function nightVisionScript(): string
{
    return '<script src="'.Vite::asset('resources/js/NightVision.js').'"></script>';
}

test('public pages have the night vision switch and choose their look before they are drawn', function (string $route) {
    $html = $this->get(route($route))->assertOk()->getContent();

    expect($html)->toContain('data-night-switch')
        ->and(str($html)->before('</head>')->value())->toContain(nightVisionScript(), 'name="theme-color"');
})->with(['home', 'about', 'garage', 'debrief', 'blog.index', 'login']);

test('the settings pages have night vision too', function () {
    $this->actingAs(siteOwner())->get(route('profile.edit'))->assertOk()
        ->assertSee('data-night-switch', escape: false)
        ->assertSee(nightVisionScript(), escape: false);
});

test('error pages stay dark for someone who chose the dark', function () {
    config(['app.debug' => false]);
    Route::get('/broken-for-testing', fn () => throw new RuntimeException('Broken on purpose'));

    $this->get('/broken-for-testing')->assertStatus(500)->assertSee(nightVisionScript(), escape: false);
    $this->get('/no-such-page')->assertNotFound()->assertSee(nightVisionScript(), escape: false);
});

test('the admin area keeps its own light and dark setting', function () {
    $this->actingAs(siteOwner())->get(route('admin.overview'))->assertOk()
        ->assertDontSee('data-night-switch', escape: false)
        ->assertDontSee(nightVisionScript(), escape: false)
        ->assertSee('flux.appearance');
});
