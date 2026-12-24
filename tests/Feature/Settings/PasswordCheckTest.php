<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('the current password can only be guessed a few times, over all the forms that ask for it', function () {
    $this->actingAs($user = User::factory()->create());

    foreach (range(1, 3) as $try) {
        Volt::test('settings.password')->set('current_password', "wrong-{$try}")->call('updatePassword')->assertHasErrors(['current_password' => 'current_password']);
    }
    foreach (range(4, 5) as $try) {
        Volt::test('settings.delete-user-form')->set('password', "wrong-{$try}")->call('deleteUser')->assertHasErrors(['password' => 'current_password']);
    }

    // By now even the right one has to wait.
    Volt::test('settings.delete-user-form')->set('password', 'password')->call('deleteUser')->assertHasErrors('password')->assertSee('Too many tries.');
    expect($user->fresh())->not->toBeNull();

    $this->travel(61)->seconds();
    Volt::test('settings.delete-user-form')->set('password', 'password')->call('deleteUser')->assertHasNoErrors();
    expect($user->fresh())->toBeNull();
});

test('getting the password right starts the count again', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 2) as $round) {
        foreach (range(1, 4) as $try) {
            Volt::test('settings.password')->set('current_password', 'wrong')->call('updatePassword')->assertHasErrors('current_password');
        }
        // Right, but without a new password to change it to.
        Volt::test('settings.password')->set('current_password', 'password')->call('updatePassword')->assertHasNoErrors('current_password')->assertHasErrors('password');
    }
});
