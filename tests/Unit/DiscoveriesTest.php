<?php

use App\Services\Clearance;

/** The names of the jokes that the scripts report as found. */
function reportedJokes(): array
{
    $folder = dirname(__DIR__, 2).'/resources/js/';
    preg_match_all("/joke: '(\w+)'/", file_get_contents($folder.'QuickSearch.js'), $words);
    preg_match_all("/found\('(\w+)'\)/", file_get_contents($folder.'Garage.js'), $garage);

    return array_values(array_unique([...$words[1], ...$garage[1]]));
}

test('everything that can be found has a place on file, and the other way round', function () {
    expect(reportedJokes())->toEqualCanonicalizing(Clearance::DISCOVERIES);
});

test('every hidden word can be found', function () {
    $script = file_get_contents(dirname(__DIR__, 2).'/resources/js/QuickSearch.js');

    expect(substr_count($script, ' run: '))->toBe(substr_count($script, " joke: '"))
        ->and($script)->toContain('found(joke);');
});

test('nothing is sent before the visitor presses the button', function () {
    $script = file_get_contents(dirname(__DIR__, 2).'/resources/js/Discoveries.js');

    // Sending happens in putOnFile(), and only the button's form calls that.
    expect(substr_count($script, 'fetch('))->toBe(1)
        ->and(substr_count($script, 'putOnFile('))->toBe(2)
        ->and($script)->toMatch("/addEventListener\('submit'.*?putOnFile\(.*?\n}\);/s")
        ->and($script)->not->toContain('localStorage')->not->toContain('sendBeacon')->not->toContain('innerHTML');
});
