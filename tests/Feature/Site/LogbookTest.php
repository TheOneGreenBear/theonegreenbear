<?php

use App\Mail\CarReminder;
use App\Models\CarDeadline;
use App\Models\LogbookEntry;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityFeed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Livewire\Volt\Volt;

function logged(array $attributes = []): LogbookEntry
{
    return LogbookEntry::create($attributes + [
        'done_on' => '2026-11-03', 'kind' => 'repair', 'title' => 'Front discs and pads', 'notes' => 'Both sides.',
        'parts' => ['turbo', 'oil-filter'], 'mileage' => 98412, 'cost_pence' => 24999, 'private_notes' => 'Invoice 4711, Test Garage',
    ]);
}

/*
| The garage page
*/
test('the garage page shows the logbook, but not the cost, private notes or dates', function () {
    $this->get(route('garage'))->assertOk()->assertDontSee('garage-logbook');

    $entry = logged();
    logged(['title' => 'First service', 'done_on' => '2025-02-01', 'kind' => 'service', 'parts' => []]);
    CarDeadline::create(['name' => 'insurance', 'due_on' => '2031-05-06']);

    $this->get(route('garage'))
        ->assertSeeInOrder(['Last: Front discs and pads, 3 Nov 2026', 'id="garage-logbook"', '2026', '3 Nov', '98,412 miles', '2025', 'First service'], escape: false)
        ->assertSeeInOrder(['data-parts="turbo oil-filter" id="log-'.$entry->id.'"', '3 November 2026', 'Both sides.', 'href="#part-turbo"'], escape: false)
        ->assertSeeInOrder(['id="part-turbo"', 'In the logbook', 'href="#log-'.$entry->id.'"', 'November 2026'], escape: false)
        ->assertDontSee('249.99')
        ->assertDontSee('Invoice 4711')
        ->assertDontSee('Number plate: ')
        ->assertDontSee('2031')
        ->assertDontSee('Insurance');
});

test('the plate and the costs show once the owner wants that', function () {
    logged();
    logged(['cost_pence' => 100_001]);
    Volt::actingAs(siteOwner())->test('admin.garage')
        ->set('plate', ' aa00  aaa ')->set('showCosts', true)
        ->call('savePublic')->assertHasNoErrors();
    auth()->logout();

    $this->get(route('garage'))->assertSeeInOrder(['Number plate: ', 'AA00 AAA'])->assertSee('£249.99')->assertSeeInOrder(['Spent', '£1,250']);

    Setting::putMany(['garage.plate' => null, 'garage.show_costs' => false]);
    $this->get(route('garage'))->assertDontSee('AA00 AAA')->assertDontSee('£');
});

test('an entry about a part that has left the car manual still works', function () {
    $entry = logged(['parts' => ['turbo', 'gone-part']]);

    expect($entry->partNames())->toHaveCount(1)->toHaveKey('turbo');
    $this->get(route('garage'))->assertOk()->assertDontSee('href="#part-gone-part"', escape: false);
});

test('work on the car is in the activity log, the debrief and quick search', function () {
    $this->travelTo('2026-11-20 12:00:00');
    $entry = logged();

    expect(app(ActivityFeed::class)->latest()->first())->toMatchArray(['type' => 'car', 'title' => 'Front discs and pads', 'url' => route('garage')."#log-{$entry->id}"])
        ->and(collect($this->get(route('search'))->json())->pluck('items', 'name')['Car logbook'][0])->toMatchArray(['title' => 'Front discs and pads', 'detail' => '3 Nov 2026 · Repair', 'url' => "/garage#log-{$entry->id}"]);
    $this->get(route('home'))->assertOk()->assertSeeInOrder(['Garage', 'Worked on the car', 'Front discs and pads']);
    $this->get(route('debrief', 2026))->assertOk()->assertSee('Front discs and pads');
});

/*
| Logging work
*/
test('the owner logs, changes and deletes work on the car', function () {
    $this->travelTo('2026-11-20 12:00:00');
    $page = Volt::actingAs(siteOwner())->test('admin.garage')
        ->call('create')
        ->set('kind', 'repair')->set('title', 'New turbo')->set('done_on', '2026-11-19')->set('mileage', 98500)
        ->set('cost', '1249.5')->set('parts', ['turbo'])->set('private_notes', 'Two years of warranty')
        ->call('save')->assertHasNoErrors()->assertSet('showForm', false)
        ->assertSee('£1,249.50')->assertSee('Two years of warranty');
    $entry = LogbookEntry::sole();

    expect($entry->cost_pence)->toBe(124950)->and($entry->parts)->toBe(['turbo'])->and($entry->done_on->toDateString())->toBe('2026-11-19');

    $page->call('edit', $entry->id)->assertSet('cost', '1249.50')->assertSet('parts', ['turbo'])
        ->set('cost', '')->set('mileage', null)->call('save')->assertHasNoErrors();
    expect($entry->refresh()->cost_pence)->toBeNull()->and($entry->mileage)->toBeNull();

    $page->call('delete', $entry->id);
    expect(LogbookEntry::count())->toBe(0);
});

test('mistakes in an entry are pointed out', function (string $field, mixed $value) {
    $this->travelTo('2026-11-20 12:00:00');
    $page = Volt::actingAs(siteOwner())->test('admin.garage')->call('create')->set('title', 'Something')->set($field, $value)->call('save');

    $page->assertHasErrors($field);
    expect(LogbookEntry::count())->toBe(0);
})->with([
    'no title' => ['title', ''],
    'a date to come' => ['done_on', '2062-11-20'],
    'no date' => ['done_on', ''],
    'an unknown kind' => ['kind', 'magic'],
    'a cost with letters' => ['cost', 'a lot'],
    'a cost below zero' => ['cost', '-5'],
    'an unknown part' => ['parts.0', 'flux-capacitor'],
    'the next one before this one' => ['next_due', '2026-01-01'],
]);

test('a mistake in the plate or the dates is pointed out', function () {
    Volt::actingAs(siteOwner())->test('admin.garage')
        ->set('plate', 'NOT A PLATE!')->call('savePublic')->assertHasErrors('plate')
        ->set('deadlines.mot', 'soon')->call('saveDeadlines')->assertHasErrors('deadlines.mot');

    expect(Setting::get('garage.plate'))->toBeNull()->and(CarDeadline::count())->toBe(0);
});

test('only the owner can use the logbook page', function () {
    Volt::actingAs(User::factory()->create())->test('admin.garage')->assertForbidden();
});

/*
| Dates
*/
test('logging an mot moves the date it runs out', function (string $current, string $doneOn, string $next) {
    $this->travelTo('2026-11-20 12:00:00');
    if ($current !== '') {
        CarDeadline::create(['name' => 'mot', 'due_on' => $current]);
    }

    Volt::actingAs(siteOwner())->test('admin.garage')
        ->call('create')->set('title', 'MOT passed')->set('kind', 'mot')->set('done_on', $doneOn)
        ->assertSet('next_due', $next)
        ->call('save')->assertHasNoErrors()
        ->assertSet('deadlines.mot', $next ?: $current);

    expect(CarDeadline::find('mot')?->due_on->toDateString() ?? '')->toBe($next ?: $current);
})->with([
    'the first one' => ['', '2026-11-20', '2027-11-19'],
    'in the last month: the date stays' => ['2026-12-19', '2026-11-20', '2027-12-19'],
    'a day too early for that' => ['2026-12-20', '2026-11-20', '2027-11-19'],
    'after it ran out' => ['2026-11-10', '2026-11-18', '2027-11-17'],
    'an old one, for the record' => ['2027-03-01', '2023-03-02', ''],
]);

test('dates can be set and taken away', function () {
    $page = Volt::actingAs(siteOwner())->test('admin.garage')
        ->set('deadlines.tax', '2030-04-01')->set('deadlines.insurance', '2030-06-01')->call('saveDeadlines')->assertHasNoErrors();
    expect(CarDeadline::pluck('name')->all())->toEqualCanonicalizing(['tax', 'insurance']);

    $page->set('deadlines.tax', '')->call('saveDeadlines');
    expect(CarDeadline::pluck('name')->all())->toBe(['insurance']);
});

test('the owner gets an email before a date and once it has gone by, each just once', function () {
    Mail::fake();
    siteOwner();
    CarDeadline::create(['name' => 'mot', 'due_on' => '2026-12-31']);
    $sentOn = [];

    foreach (range(0, 50) as $day) {
        $this->travelTo(Carbon::parse('2026-11-20 09:00:00')->addDays($day));
        $before = Mail::sent(CarReminder::class)->count();
        $this->artisan('site:car-reminders')->assertSuccessful();
        $this->artisan('site:car-reminders')->assertSuccessful();
        if (Mail::sent(CarReminder::class)->count() > $before) {
            $sentOn[] = now()->toDateString();
        }
    }

    expect($sentOn)->toBe(['2026-12-01', '2026-12-24', '2026-12-30', '2027-01-01'])
        ->and(Mail::sent(CarReminder::class))->toHaveCount(4);
    Mail::assertSent(CarReminder::class, fn (CarReminder $mail) => $mail->hasTo('owner@example.com'));

    // A new date starts over.
    CarDeadline::find('mot')->update(['due_on' => '2027-01-20']);
    $this->artisan('site:car-reminders');
    expect(Mail::sent(CarReminder::class))->toHaveCount(5);
});

test('a reminder that could not be sent is tried again', function () {
    $this->travelTo('2026-12-01 09:00:00');
    siteOwner();
    CarDeadline::create(['name' => 'tax', 'due_on' => '2026-12-05']);

    Mail::shouldReceive('to->send')->once()->andThrow(new RuntimeException('No connection'));
    expect(fn () => $this->artisan('site:car-reminders')->run())->toThrow(RuntimeException::class)
        ->and(CarDeadline::find('tax')->reminded_at)->toBeNull();
});

test('the reminder says what runs out when, in one email', function () {
    $this->travelTo('2026-12-01 09:00:00');
    $mail = new CarReminder(collect([
        CarDeadline::create(['name' => 'mot', 'due_on' => '2026-12-01']),
        CarDeadline::create(['name' => 'tax', 'due_on' => '2026-11-30']),
        CarDeadline::create(['name' => 'insurance', 'due_on' => '2026-12-31']),
    ]));

    $mail->assertHasSubject('[Garage] MOT: today, Road tax: 1 day ago, Insurance: in 30 days');
    $mail->assertSeeInHtml('31 December 2026');
    $mail->assertSeeInHtml(route('admin.garage'));
});

test('dates that are close are on the to-do list', function () {
    $this->travelTo('2026-12-01 09:00:00');
    CarDeadline::create(['name' => 'mot', 'due_on' => '2027-01-15']);
    $owner = siteOwner();
    $this->actingAs($owner)->get(route('admin.overview'))->assertDontSee('car dates coming up');

    CarDeadline::create(['name' => 'tax', 'due_on' => '2026-12-31']);
    $this->get(route('admin.overview'))->assertSeeInOrder(['1', 'car dates coming up or gone by']);
});

test('the reminders are on the schedule', function () {
    expect(collect(Schedule::events())->contains(fn ($event) => str_contains((string) $event->command, 'site:car-reminders')))->toBeTrue();
});
