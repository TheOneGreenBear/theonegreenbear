<?php

use App\Http\Controllers\DataExportController;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;

function sessionOf(User $user, string $id, string $browser = 'Mozilla/5.0 (iPhone) Safari/604.1', int $minutesAgo = 5): void
{
    DB::table('sessions')->insert([
        'id' => $id, 'user_id' => $user->id, 'ip_address' => '192.0.2.7', 'user_agent' => $browser, 'payload' => '', 'last_activity' => now()->subMinutes($minutesAgo)->timestamp,
    ]);
}

test('the devices page lists where the account is in use, and nobody else', function () {
    [$user, $other] = User::factory()->count(2)->create();
    sessionOf($user, 'phone');
    sessionOf($user, 'long-gone', 'Mozilla/5.0 (Windows NT 10.0) Firefox/143.0', minutesAgo: 60 * 24);
    sessionOf($other, 'theirs', 'Mozilla/5.0 (X11; Linux x86_64) Chrome/141.0 Safari/537.36');

    $this->actingAs($user)->get(route('devices.edit'))->assertOk()
        ->assertSee('Safari on iPhone')->assertSee('192.0.2.7')->assertSee('5 minutes ago')
        ->assertDontSee('Firefox on Windows')->assertDontSee('Chrome on Linux');
});

test('signing out everywhere else needs the password and leaves this device alone', function () {
    [$user, $other] = User::factory()->count(2)->create();
    $page = Volt::actingAs($user)->test('settings.devices');
    sessionOf($user, session()->getId());
    sessionOf($user, 'phone');
    sessionOf($other, 'theirs');
    $oldHash = $user->password;

    $page->set('password', 'wrong')->call('signOutOthers')->assertHasErrors('password');
    expect($user->sessions()->count())->toBe(2);

    $page->set('password', 'password')->call('signOutOthers')->assertHasNoErrors()->assertSet('password', '');
    expect($user->sessions()->pluck('id')->all())->toBe([session()->getId()])
        ->and($other->sessions()->count())->toBe(1)
        // Stored anew: "remember me" cookies and sessions are tied to the old one.
        ->and($user->fresh()->password)->not->toBe($oldHash);
});

test('sessions are part of the data download and go when the account does', function () {
    $user = User::factory()->create();
    sessionOf($user, 'phone');

    expect(DataExportController::for($user)['devices']->all())->toHaveCount(1)
        ->sequence(fn ($device) => $device->toMatchArray(['ip_address' => '192.0.2.7'])->toHaveKeys(['browser', 'last_active_at']));

    $user->delete();
    expect(DB::table('sessions')->count())->toBe(0);
});
