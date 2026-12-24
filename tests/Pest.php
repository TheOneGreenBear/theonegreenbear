<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Keys of the tab panels (data-tab-panel="…") that are not hidden in the given HTML.
 *
 * @return list<string>
 */
function visibleTabPanels(string $html): array
{
    preg_match_all('/data-tab-panel="([^"]*)"(\s+hidden)?/', $html, $matches, PREG_SET_ORDER);

    return array_values(array_map(
        fn (array $match) => $match[1],
        array_filter($matches, fn (array $match) => empty($match[2])),
    ));
}

/**
 * The site owner's account. Tests that use it set config('site.owner_email') to owner@example.com.
 */
function siteOwner(array $attributes = []): User
{
    config(['site.owner_email' => 'owner@example.com']);

    return User::factory()->create(['email' => 'owner@example.com'] + $attributes);
}
