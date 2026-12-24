<?php

use App\Models\User;
use App\Notifications\AccountNotice;
use App\Support\KnownBrowser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Passkeys\Events\PasskeyRegistered;
use Laravel\Passkeys\Passkey;
use Livewire\Volt\Volt;

beforeEach(function () {
    Notification::fake();
    $this->withoutDefer();
});

/** Log in as a new visit, with the cookies the browser still has, and return the ones it has afterwards. */
function logInWith(User $user, array $cookies = [], bool $remember = false): array
{
    test()->flushSession();
    Auth::forgetGuards();

    $response = test()->withCookies($cookies)->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Gecko/20100101 Firefox/143.0')
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'] + ($remember ? ['remember' => 'on'] : []))
        ->assertRedirect(route('dashboard'));

    return collect($response->headers->getCookies())
        ->reject->isCleared()
        ->mapWithKeys(fn ($cookie) => [$cookie->getName() => $response->getCookie($cookie->getName())->getValue()])
        ->only(["known_browser_{$user->id}", Auth::guard('web')->getRecallerName()])
        ->all();
}

test('someone is told when their account is used in a new browser, and only then', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    logInWith($user);
    Notification::assertSentToTimes($user, AccountNotice::class, 1);

    // Another one: it has no cookies yet.
    $cookies = logInWith($user);
    Notification::assertSentToTimes($user, AccountNotice::class, 2);

    logInWith($user, $cookies);
    Notification::assertSentToTimes($user, AccountNotice::class, 2);
});

test('the email says when, from which browser and address, and links to the real site', function () {
    config(['app.url' => 'https://example.com']);
    $this->travelTo('2026-12-24 20:15:00');
    $user = User::factory()->withoutTwoFactor()->create();
    logInWith($user);

    Notification::assertSentTo($user, function (AccountNotice $notice) {
        $mail = $notice->toMail();

        expect($mail->subject)->toContain('was used in a new browser')
            ->and($mail->actionUrl)->toBe('https://example.com/settings/password')
            ->and((string) $mail->render())->toContain('When: 24 December 2026, 20:15 UTC', 'Browser: Firefox on Windows', 'IP address: 127.0.0.1');

        return true;
    });
});

test('a browser that is known to one account is still new to another', function () {
    [$first, $second] = User::factory()->withoutTwoFactor()->count(2)->create();

    logInWith($second, logInWith($first));

    Notification::assertSentToTimes($second, AccountNotice::class, 1);
});

test('a browser counts as new again after the password changed somewhere else', function () {
    $user = User::factory()->withoutTwoFactor()->create();
    $cookies = logInWith($user);

    $user->update(['password' => 'password']); // The same one, but stored anew.
    logInWith($user, $cookies);

    Notification::assertSentToTimes($user, AccountNotice::class, 2);
});

test('nobody is told about signing up or coming back with "remember me"', function () {
    $this->post(route('register.store'), ['name' => 'New Person', 'email' => 'new@example.com', 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password']);
    $user = User::firstWhere('email', 'new@example.com');
    $user->markEmailAsVerified();
    Notification::assertNotSentTo($user, AccountNotice::class);

    $remembered = User::factory()->withoutTwoFactor()->create();
    $cookies = logInWith($remembered, remember: true);
    unset($cookies["known_browser_{$remembered->id}"]);
    $this->flushSession();
    Auth::forgetGuards();
    $this->withCookies($cookies)->get(route('profile.edit'))->assertOk();

    Notification::assertSentToTimes($remembered, AccountNotice::class, 1);
});

test('an unconfirmed address gets no notices, and a made-up mark is worth nothing', function () {
    logInWith($unconfirmed = User::factory()->withoutTwoFactor()->unverified()->create());
    Notification::assertNothingSentTo($unconfirmed);

    $user = User::factory()->withoutTwoFactor()->create();
    logInWith($user, ["known_browser_{$user->id}" => 'made-up']);
    Notification::assertSentToTimes($user, AccountNotice::class, 1);

    request()->cookies->set("known_browser_{$user->id}", ['a' => 'b']);
    expect(KnownBrowser::recognises($user))->toBeFalse();
});

test('a changed or reset password is reported, and this browser stays known', function () {
    $user = User::factory()->withoutTwoFactor()->create();
    Volt::actingAs($user)->test('settings.password')->set('current_password', 'password')
        ->set('password', 'new-password')->set('password_confirmation', 'new-password')->call('updatePassword')->assertHasNoErrors();
    Notification::assertSentToTimes($user, AccountNotice::class, 1);

    auth()->logout();
    $reset = $this->post(route('password.update'), ['token' => Password::createToken($user), 'email' => $user->email, 'password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasNoErrors();
    Notification::assertSentToTimes($user, AccountNotice::class, 2);

    logInWith($user, ["known_browser_{$user->id}" => $reset->getCookie("known_browser_{$user->id}")->getValue()]);
    Notification::assertSentToTimes($user, AccountNotice::class, 2);
});

test('a new passkey and switching off two-factor are reported, but not an unfinished two-factor setup', function () {
    $user = User::factory()->create();

    PasskeyRegistered::dispatch($user, new Passkey(['name' => 'Test key']));
    Notification::assertSentTo($user, fn (AccountNotice $notice) => str_contains($notice->what, 'passkey was added'));

    app(DisableTwoFactorAuthentication::class)($user);
    Notification::assertSentTo($user, fn (AccountNotice $notice) => str_contains($notice->what, 'turned off'));

    $unfinished = User::factory()->create(['two_factor_confirmed_at' => null]);
    app(DisableTwoFactorAuthentication::class)($unfinished);
    Notification::assertNothingSentTo($unfinished);
});
