<?php

use App\Models\LogbookEntry;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityFeed;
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
test('the garage page shows the logbook, but not the cost or private notes', function () {
    $this->get(route('garage'))->assertOk()->assertDontSee('garage-logbook');

    $entry = logged();
    logged(['title' => 'First service', 'done_on' => '2025-02-01', 'kind' => 'service', 'parts' => []]);

    $this->get(route('garage'))
        ->assertSeeInOrder(['Last: Front discs and pads, 3 Nov 2026', 'id="garage-logbook"', '2026', '3 Nov', '98,412 miles', '2025', 'First service'], escape: false)
        ->assertSeeInOrder(['data-parts="turbo oil-filter" id="log-'.$entry->id.'"', '3 November 2026', 'Both sides.', 'href="#part-turbo"'], escape: false)
        ->assertSeeInOrder(['id="part-turbo"', 'In the logbook', 'href="#log-'.$entry->id.'"', 'November 2026'], escape: false)
        ->assertDontSee('249.99')
        ->assertDontSee('Invoice 4711')
        ->assertDontSee('Number plate: ');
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
]);

test('a mistake in the plate is pointed out', function () {
    Volt::actingAs(siteOwner())->test('admin.garage')
        ->set('plate', 'NOT A PLATE!')->call('savePublic')->assertHasErrors('plate');

    expect(Setting::get('garage.plate'))->toBeNull();
});

test('only the owner can use the logbook page', function () {
    Volt::actingAs(User::factory()->create())->test('admin.garage')->assertForbidden();
});
