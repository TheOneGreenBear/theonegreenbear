<?php

use App\Models\ContactMessage;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Support\Facades\Http;
use Livewire\Volt\Volt;

function sendContact(int $i = 1)
{
    return Volt::test('pages.contact')
        ->set('name', 'Test Sender')
        ->set('email', 'sender@example.com')
        ->set('subject', "Message $i")
        ->set('body', 'Just wanted to say hello.')
        ->set('turnstileToken', 'test-token')
        ->call('send');
}

function enableTurnstile(bool $passes = true): void
{
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);
    Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => $passes])]);
}

/*
| Turnstile
*/
test('turnstile is off without keys, so forms work in development', function () {
    expect(Turnstile::enabled())->toBeFalse();

    $this->get(route('contact'))->assertDontSee('challenges.cloudflare.com');
    sendContact()->assertHasNoErrors()->assertSet('sent', true);
});

test('the contact form shows and checks turnstile when it is configured', function () {
    enableTurnstile();

    $this->get(route('contact'))->assertSee('challenges.cloudflare.com/turnstile');
    sendContact()->assertHasNoErrors()->assertSet('sent', true);

    Http::assertSent(fn ($request) => $request->url() === Turnstile::VERIFY_URL
        && $request['secret'] === 'secret-key'
        && $request['response'] === 'test-token');
});

test('a failed or missing turnstile check stops the contact form', function () {
    enableTurnstile(passes: false);

    sendContact()->assertHasErrors('turnstileToken')->assertSet('sent', false);

    Volt::test('pages.contact')
        ->set('name', 'Test Sender')
        ->set('email', 'sender@example.com')
        ->set('subject', 'No token')
        ->set('body', 'Just wanted to say hello.')
        ->call('send')
        ->assertHasErrors('turnstileToken');

    expect(ContactMessage::count())->toBe(0);
});

test('registration needs a passing turnstile check when it is configured', function () {
    enableTurnstile(passes: false);

    $this->get(route('register'))->assertSee('cf-turnstile', escape: false);
    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'cf-turnstile-response' => 'bad-token',
    ])->assertSessionHasErrors('cf-turnstile-response');

    // Leaving the token out entirely must not skip the check.
    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('cf-turnstile-response');

    expect(User::count())->toBe(0);
});
