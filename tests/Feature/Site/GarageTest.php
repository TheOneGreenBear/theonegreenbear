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
    $files = ['body', 'mechanics', 'details', 'trim', 'cabin', 'fittings', 'running', 'modules'];
    $code = implode(PHP_EOL, array_map(fn ($file) => file_get_contents(resource_path("js/garage/{$file}.js")), $files));
    preg_match_all("/^    '?([a-z-]+)'?: (?:\(\) =>|both\(|pads\(|eachDamper\()/m", $code, $shapes);

    expect($shapes[1])->toEqualCanonicalizing(array_keys(CarManual::parts()));
});

test('fuses belong to a fuse box and feed parts that exist', function () {
    $parts = CarManual::parts();

    foreach (CarManual::fuses() as $box => $fuses) {
        expect($parts)->toHaveKey($box)
            ->and(array_unique(array_column($fuses, 'fuse')))->toHaveCount(count($fuses));

        foreach (array_merge(...array_column($fuses, 'parts')) as $part) {
            expect($parts)->toHaveKey($part);
        }
    }
});

test('parts show their handbook figures and fuses', function () {
    $this->get(route('garage'))
        ->assertSee('125 Nm (92 lb ft)')
        ->assertSeeInOrder(['id="part-glow-plugs"', 'F18, 60 A (aqua)', 'Engine bay fuse box'], escape: false);
});

test('part numbers belong to parts that exist and name the sellers that list them', function () {
    $sellers = ['Rimmer Bros', 'British Parts', 'Jaguar Spares North East', 'Jaguar'];

    foreach (CarManual::numbers() as $part => $numbers) {
        expect(CarManual::parts())->toHaveKey($part)
            ->and(array_unique(array_column($numbers, 'number')))->toHaveCount(count($numbers));

        foreach ($numbers as $number) {
            expect($number['name'])->not->toBeEmpty()
                ->and($number['number'])->toMatch('/^[A-Z0-9]{7,8}$/')
                ->and($number['sellers'])->not->toBeEmpty()
                ->and(array_diff($number['sellers'], $sellers))->toBeEmpty();
        }
    }
});

test('parts show their Jaguar numbers and can be found by them', function () {
    $this->get(route('garage'))
        ->assertSeeInOrder(['data-numbers="C2S43999', 'id="part-oil-filter"', 'Jaguar part numbers', 'C2S43999', 'give the seller your VIN'], escape: false);
});

test('parts show the work done on this car and the numbers read off it', function () {
    $this->get(route('garage'))
        ->assertSeeInOrder(['id="part-timing-belt"', 'Done on this car', 'Replaced in June 2021.'], escape: false)
        ->assertSeeInOrder(['id="part-pas-pump"', 'Number on this car', '9X23-3A696-AA'], escape: false);
});

test('parts checked on this car are ticked and counted', function () {
    $checked = collect(CarManual::parts())->whereNotNull('checked');

    expect($checked)->not->toBeEmpty()
        ->and($checked->pluck('checked')->unique()->diff(['photo', 'owner']))->toBeEmpty();

    $this->get('/garage')
        ->assertSee("{$checked->count()} parts are ticked.")
        ->assertSeeInOrder(['id="part-fuel-filter"', 'Checked on this car', 'Yes, in a photo.', 'id="part-shift-paddles"', 'Yes, by the owner.'], escape: false);
});

test('parts say when their place was checked in the workshop manual', function () {
    $manual = collect(CarManual::parts())->whereNotNull('manual');

    expect($manual)->not->toBeEmpty()
        ->and($manual->pluck('manual')->unique()->diff(['car', 'engine']))->toBeEmpty();

    $this->get(route('garage'))
        ->assertSee("Another {$manual->whereNull('checked')->count()} have their place checked")
        ->assertSeeInOrder(['id="part-crank-sensor"', 'The manual shows it fitted in a different car.', 'id="part-audio-amplifier"', 'its place matches the XF pages.'], escape: false);
});

test('a shake at idle leads to the engine mounts and the vacuum that softens them', function () {
    expect(array_column(CarManual::faults()['rough-idle']['checks'], 'part'))->toContain('engine-mounts', 'mount-valve');

    $this->get(route('garage'))->assertSeeInOrder(['id="part-mount-valve"', 'C2Z13434'], escape: false);
});

test('stop/start trouble leads to both batteries', function () {
    expect(array_column(CarManual::faults()['stop-start']['checks'], 'part'))->toContain('battery', 'secondary-battery')
        ->and(CarManual::codes()['B13C5']['fault'])->toBe('stop-start');
});

test('a drone from the back checks the diff oil first, then the tyres and bearings', function () {
    expect(array_column(CarManual::faults()['rear-drone']['checks'], 'part'))
        ->toBe(['diff', 'diff-seals', 'wheels', 'rear-toe-links', 'diff', 'wheel-hubs', 'prop-coupling']);

    $this->get(route('garage'))->assertSee('id="fault-rear-drone"', escape: false);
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
