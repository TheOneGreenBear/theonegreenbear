<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;

test('password can be updated', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user);

    $response = Volt::test('settings.password')
        ->set('current_password', 'password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('updatePassword');

    $response->assertHasNoErrors();

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('changing the password signs out every other device', function () {
    $user = User::factory()->create();
    // Another device, signed in with the old password.
    $this->actingAs($user)->get(route('profile.edit'))->assertOk();

    $user->update(['password' => 'a-new-password']);

    $this->get(route('home'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('changing the password also cancels "remember me" on other devices', function () {
    $user = User::factory()->withoutTwoFactor()->create();
    $name = Auth::guard('web')->getRecallerName();
    $remembered = [$name => $this->post(route('login.store'), [
        'email' => $user->email, 'password' => 'password', 'remember' => 'on',
    ])->getCookie($name)->getValue()];
    $newVisit = function () use ($remembered) {
        $this->flushSession();
        Auth::forgetGuards();

        return $this->withCookies($remembered)->get(route('profile.edit'));
    };

    $newVisit()->assertOk();
    $user->update(['password' => 'a-new-password']);
    $newVisit()->assertRedirect(route('login'));
});

test('the device that changed the password stays signed in', function () {
    $user = User::factory()->withoutTwoFactor()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    // The real request, so the session middleware runs as it does in the browser.
    preg_match('/wire:snapshot="([^"]+settings\.password[^"]+)"/', $this->get(route('user-password.edit'))->getContent(), $snapshot);
    $this->withHeader('X-Livewire', 'true')->postJson(app('livewire')->getUpdateUri(), ['_token' => csrf_token(), 'components' => [[
        'snapshot' => html_entity_decode($snapshot[1]),
        'updates' => ['current_password' => 'password', 'password' => 'a-new-password', 'password_confirmation' => 'a-new-password'],
        'calls' => [['path' => '', 'method' => 'updatePassword', 'params' => []]],
    ]]])->assertOk();

    expect(Hash::check('a-new-password', $user->refresh()->password))->toBeTrue();
    Auth::forgetGuards();
    $this->get(route('profile.edit'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user);

    $response = Volt::test('settings.password')
        ->set('current_password', 'wrong-password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('updatePassword');

    $response->assertHasErrors(['current_password']);
});
