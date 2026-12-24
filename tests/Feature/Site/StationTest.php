<?php

use App\Models\Setting;
use App\Models\StationReading;
use App\Models\SyncRun;
use App\Services\Machine;
use Illuminate\Support\Facades\File;
use Livewire\Volt\Volt;

beforeEach(fn () => $this->travelTo('2026-12-24 12:10:00'));

/** A folder with made-up versions of the files Linux keeps its gauges in. */
function machineWith(array $files): Machine
{
    $root = storage_path('framework/testing/machine');
    File::deleteDirectory($root);

    foreach ($files as $path => $contents) {
        File::ensureDirectoryExists(dirname($root.$path));
        File::put($root.$path, $contents);
    }

    return new Machine($root);
}

function readingAt(string $time, ?float $temperature = 50, array $more = []): StationReading
{
    return StationReading::forceCreate($more + ['temperature' => $temperature, 'processor' => 10, 'memory' => 40, 'disk' => 30, 'up_since' => '2026-12-20 12:00:00', 'created_at' => $time]);
}

afterEach(fn () => File::deleteDirectory(storage_path('framework/testing/machine')));

test('the gauges are read from the files linux keeps', function () {
    $gauges = machineWith([
        '/sys/class/thermal/thermal_zone0/temp' => "48312\n",
        '/proc/loadavg' => "3.10 1.00 0.50 2/300 4242\n",
        '/proc/cpuinfo' => "processor\t: 0\nmodel name\t: Test\nprocessor\t: 1\nprocessor\t: 2\nprocessor\t: 3\n",
        '/proc/meminfo' => "MemTotal:        8000000 kB\nMemFree:          100000 kB\nMemAvailable:    6000000 kB\n",
        '/proc/uptime' => "86400.52 300000.11\n",
    ])->measure();

    expect($gauges)->toMatchArray(['temperature' => 48.3, 'processor' => 25, 'memory' => 25])
        ->and($gauges['disk'])->toBeBetween(0, 100)
        ->and($gauges['up_since']->toDateTimeString())->toBe('2026-12-23 12:10:00');
});

test('a computer without those gauges leaves them empty', function () {
    expect(machineWith([])->measure())->toMatchArray(['temperature' => null, 'processor' => null, 'memory' => null, 'up_since' => null]);
});

test('a busy moment never shows as more than everything', function () {
    $gauges = machineWith(['/proc/loadavg' => '9.00 9.00 9.00 1/1 1', '/proc/cpuinfo' => "processor\t: 0\n"])->measure();

    expect($gauges['processor'])->toBe(100);
});

test('the command stores a reading and old ones are removed', function () {
    $this->app->instance(Machine::class, machineWith(['/sys/class/thermal/thermal_zone0/temp' => '51900']));
    readingAt('2026-12-17 12:09:00');
    readingAt('2026-12-17 12:11:00');

    $this->artisan('site:read-gauges')->assertSuccessful();
    $this->artisan('model:prune')->assertSuccessful();

    expect(StationReading::pluck('temperature')->all())->toBe([50.0, 51.9]);
});

test('the page shows the latest reading, the day behind it and when each source last answered', function () {
    readingAt('2026-12-24 11:01:00', 40);
    readingAt('2026-12-24 11:20:00', 44);
    readingAt('2026-12-24 12:06:00', 62.5, ['memory' => 91]);
    SyncRun::create(['provider' => 'steam', 'status' => SyncRun::SUCCEEDED, 'items' => 1, 'duration_ms' => 5]);
    SyncRun::create(['provider' => 'spotify', 'status' => SyncRun::FAILED, 'error' => 'Secret trouble', 'duration_ms' => 5]);

    $this->get(route('station'))->assertOk()
        ->assertSee('62.5 °C')->assertSee('4 days')->assertSee('The bear is working.')
        ->assertSee('42 to 62.5 °C') // Half-hour averages: 40 and 44 make 42.
        ->assertSee('aria-valuenow="91"', escape: false)->assertSee('nearly full')
        ->assertSee('Steam')
        ->assertDontSee('Secret trouble');
});

test('a stretch without readings is a gap in the line', function () {
    foreach (['08:01', '08:31', '10:01', '10:31'] as $time) {
        readingAt("2026-12-24 {$time}:00");
    }

    $html = $this->get(route('station'))->getContent();

    expect(substr_count($html, 'vector-effect'))->toBe(2)
        ->and(substr_count($html, 'no readings'))->toBe(44);
});

test('old readings are not passed off as how things are now', function () {
    readingAt('2026-12-24 11:30:00', 50);

    $this->get(route('station'))->assertSee('The bear is not answering.')->assertDontSee('comfortable');
});

test('the page works before the first reading and without a thermometer', function () {
    $this->get(route('station'))->assertOk()->assertSee('No readings yet.');

    readingAt('2026-12-24 12:06:00', null);
    $this->get(route('station').'?fresh')->assertOk()->assertDontSee('°C')->assertSee('Processor');
});

test('the page does not say which versions the computer runs', function () {
    readingAt('2026-12-24 12:06:00');

    $this->get(route('station'))
        ->assertDontSee(PHP_VERSION)->assertDontSee(app()->version())
        ->assertDontSee(php_uname('r'))->assertDontSee(base_path());
});

test('the owner can switch the station off', function () {
    Volt::actingAs(siteOwner())->test('admin.settings')->set('station', false)->call('saveSwitches')->assertHasNoErrors();
    auth()->logout();

    expect(Setting::get('station.enabled'))->toBeFalse();
    $this->get('/station')->assertNotFound();
    $this->get(route('home'))->assertDontSee(route('station'));
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('/station');
    $this->get('/search.json')->assertOk()->assertDontSee('Field station');
});
