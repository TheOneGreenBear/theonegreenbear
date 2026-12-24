<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.request'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('the form answers the same whether or not the address has an account', function () {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);
    $answer = session('status');
    $unknown = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'nobody@example.com']);

    expect($answer)->toContain('If that address has an account');
    foreach ([$known, $unknown] as $response) {
        $response->assertRedirect(route('password.request'))->assertSessionHasNoErrors()->assertSessionHas('status', $answer);
    }

    // Asking again straight away sends nothing, and doesn't say so either.
    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors()->assertSessionHas('status', $answer);
    $this->postJson(route('password.email'), ['email' => 'nobody@example.com'])->assertOk()->assertExactJson(['message' => $answer]);
    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

test('the reset email is sent after the page, so the wait gives nothing away', function () {
    Notification::fake();
    $user = User::factory()->create();

    $user->sendPasswordResetNotification('token');
    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();
    Notification::assertSentTo($user, ResetPassword::class);
});

test('a wrong reset link gives the same error whether or not the address has an account', function () {
    $try = fn (string $email) => $this->post(route('password.update'), [
        'token' => 'made-up', 'email' => $email, 'password' => 'a-new-password', 'password_confirmation' => 'a-new-password',
    ])->assertSessionHasErrors(['email' => __('passwords.token')]);

    $try(User::factory()->create()->email);
    $try('nobody@example.com');
});

test('the reset link always points at the site itself', function () {
    config(['app.url' => 'https://site.example.com']);
    Notification::fake();
    $user = User::factory()->create();

    $this->post('http://somewhere-else.example.org/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, fn ($notification) => str_starts_with(
        $notification->toMail($user)->actionUrl,
        'https://site.example.com/reset-password/'.$notification->token.'?email=',
    ));
});

test('a deleted account leaves no reset link behind', function () {
    $user = User::factory()->create();
    Password::createToken($user);
    $this->assertDatabaseCount('password_reset_tokens', 1);

    $user->delete();

    $this->assertDatabaseCount('password_reset_tokens', 0);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.request'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get(route('password.reset', $notification->token));

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.request'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login', absolute: false));

        return true;
    });
});
