<?php

use App\Models\User;
use App\Notifications\AccountNotice;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Livewire\Volt\Volt;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Volt::test('settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('currentPassword', 'password')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Volt::test('settings.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('a new email address needs the current password', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'old@example.com']);
    $page = Volt::actingAs($user)->test('settings.profile')->set('name', 'New Name');

    $page->set('email', 'new@example.com')->call('updateProfileInformation')->assertHasErrors('currentPassword');
    $page->set('currentPassword', 'wrong')->call('updateProfileInformation')->assertHasErrors('currentPassword')->assertSee('old@example.com');
    expect($user->refresh())->email->toBe('old@example.com')->email_verified_at->not->toBeNull();
    Notification::assertNothingSent();

    // The rest of the profile doesn't.
    $page->set('email', 'old@example.com')->call('updateProfileInformation')->assertHasNoErrors();
    expect($user->refresh()->name)->toBe('New Name');
});

test('changing the email address tells the old one and asks the new one to confirm', function () {
    Notification::fake();
    $this->withoutDefer();
    $user = User::factory()->create(['email' => 'old@example.com']);

    Volt::actingAs($user)->test('settings.profile')->set('email', 'new@example.com')->set('currentPassword', 'password')
        ->call('updateProfileInformation')->assertHasNoErrors()->assertSet('currentPassword', '');

    Notification::assertSentOnDemand(AccountNotice::class, function (AccountNotice $notice, array $channels, object $to) {
        $mail = $notice->toMail();

        return $to->routes['mail'] === 'old@example.com'
            && str_contains($mail->render(), 'IP address: 127.0.0.1')
            && $mail->actionUrl === rtrim(config('app.url'), '/').'/contact'
            && ! str_contains($mail->render(), 'new@example.com');
    });
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('an address that was never confirmed is not told anything', function () {
    Notification::fake();
    $this->withoutDefer();
    $user = User::factory()->unverified()->create(['email' => 'old@example.com']);

    Volt::actingAs($user)->test('settings.profile')->set('email', 'new@example.com')->set('currentPassword', 'password')
        ->call('updateProfileInformation')->assertHasNoErrors();

    Notification::assertSentOnDemandTimes(AccountNotice::class, 0);
});

test('a mail server that is down does not get in the way of signing up or changing the address', function () {
    Exceptions::fake();
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.from.address' => 'site@example.com']);
    $this->post(route('register.store'), ['name' => 'New Person', 'email' => 'first@example.com', 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password'])
        ->assertRedirect(route('dashboard'));

    // The real request, so that what happens after the page has been returned happens here too.
    preg_match('/wire:snapshot="([^"]+settings\.profile[^"]+)"/', $this->get(route('profile.edit'))->getContent(), $snapshot);
    $this->withHeader('X-Livewire', 'true')->postJson(app('livewire')->getUpdateUri(), ['_token' => csrf_token(), 'components' => [[
        'snapshot' => html_entity_decode($snapshot[1]),
        'updates' => ['email' => 'second@example.com', 'currentPassword' => 'a-long-password'],
        'calls' => [['path' => '', 'method' => 'updateProfileInformation', 'params' => []]],
    ]]])->assertOk();

    expect(User::sole()->email)->toBe('second@example.com');
    Exceptions::assertReportedCount(2); // One email that could not be sent each time.
});

test('verification emails stop after a few an hour', function () {
    Notification::fake();
    $this->withoutDefer();
    $user = User::factory()->unverified()->create();

    foreach (range(1, 7) as $click) {
        Volt::actingAs($user)->test('settings.profile')->call('resendVerificationNotification');
    }
    $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
    Notification::assertSentToTimes($user, VerifyEmail::class, 5);

    $this->travel(61)->minutes();
    $user->sendEmailVerificationNotification();
    Notification::assertSentToTimes($user, VerifyEmail::class, 6);
});

test('the owner is warned that the address also opens the admin area', function () {
    Volt::actingAs(siteOwner())->test('settings.profile')->assertSee('SITE_OWNER_EMAIL');
    Volt::actingAs(User::factory()->create())->test('settings.profile')->assertDontSee('SITE_OWNER_EMAIL');
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Volt::test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Volt::test('settings.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});
