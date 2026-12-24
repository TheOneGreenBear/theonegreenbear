<?php

use App\Support\CarManual;

test('the garage page lists faults, their checks and the parts', function () {
    $this->get(route('garage'))
        ->assertOk()
        ->assertSee('id="fault-dpf-full"', escape: false)
        ->assertSee('id="part-turbo"', escape: false)
        ->assertSeeInOrder(['Timing belt due, or age unknown', 'Check in this order', 'Look for proof'])
        ->assertSee('P0299');
});

test('the garage is linked from the menu and the sitemap', function () {
    $this->get(route('about'))->assertSee('href="'.route('garage').'"', escape: false);
    $this->get(route('sitemap'))->assertSee(route('garage'));
});

test('every part belongs to a system and is complete', function () {
    foreach (CarManual::parts() as $key => $part) {
        expect(CarManual::systems())->toHaveKey($part['system'])
            ->and(array_filter([$part['name'], $part['where'], $part['does'], $part['signs']]))->toHaveCount(4, $key);
    }
});

test('every part has a shape in the 3d model, and the other way round', function () {
    $code = file_get_contents(resource_path('js/garage/body.js')).file_get_contents(resource_path('js/garage/mechanics.js'))
        .file_get_contents(resource_path('js/garage/details.js'));
    preg_match_all("/^    '?([a-z-]+)'?: (?:\(\) =>|both\(|pads\()/m", $code, $shapes);

    expect($shapes[1])->toEqualCanonicalizing(array_keys(CarManual::parts()));
});

test('every fault points at parts and faults that exist', function () {
    $parts = CarManual::parts();
    $faults = CarManual::faults();

    foreach ($faults as $key => $fault) {
        expect($fault['urgency'])->toBeIn(['stop', 'soon', 'plan'])
            ->and($fault['checks'])->not->toBeEmpty($key);

        foreach ($fault['checks'] as $check) {
            expect($parts)->toHaveKey($check['part']);

            if (isset($check['goto'])) {
                expect($faults)->toHaveKey($check['goto'])->and($check['goto'])->not->toBe($key);
            }
        }
    }
});

test('every fault code is well formed and opens a fault', function () {
    foreach (CarManual::codes() as $code => $entry) {
        expect($code)->toMatch('/^[PCBU][0-9A-F]{4}$/')
            ->and($entry['meaning'])->not->toBeEmpty()
            ->and(CarManual::faults())->toHaveKey($entry['fault']);
    }
});
