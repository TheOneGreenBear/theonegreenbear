<?php

use App\Models\Setting;
use App\Models\User;

test('a suspended user is logged out on their next request', function () {
    $user = User::factory()->create(['banned_at' => now()]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('maintenance mode shows the holding page to visitors', function () {
    Setting::putMany(['maintenance.enabled' => true, 'maintenance.message' => 'Polishing the bear.']);

    $this->get(route('home'))->assertStatus(503)->assertSee('Polishing the bear.');
    $this->actingAs(User::factory()->create())->get(route('blog.index'))->assertStatus(503);
});

test('the owner and the login page still work in maintenance mode', function () {
    Setting::put('maintenance.enabled', true);

    $this->get(route('login'))->assertOk();
    $this->actingAs(siteOwner())->get(route('home'))->assertOk();
});

test('registration can be closed', function () {
    Setting::put('registration.enabled', false);

    $this->get(route('register'))->assertRedirect(route('login'));
    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('login'));

    expect(User::where('email', 'new@example.com')->exists())->toBeFalse();
    $this->get(route('home'))->assertDontSee('>Register<', escape: false);
});
