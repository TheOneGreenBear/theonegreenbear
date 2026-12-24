<?php

use App\Mail\NewContactMessage;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\User;
use App\Rules\Turnstile;
use App\Support\VisitorNetwork;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;
use Livewire\Volt\Volt;

// Laravel makes every failed login take at least 0.2 seconds; there is no need to sit through that here.
beforeEach(fn () => Sleep::fake());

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

    $this->get(route('register'))->assertSee('challenges.cloudflare.com/turnstile');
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

/*
| Limits
*/
test('new accounts are capped per address', function () {
    config(['site.limits.registrations_per_ip_per_hour' => 1]);
    $register = fn (string $email) => $this->post(route('register.store'), [
        'name' => 'Test User', 'email' => $email, 'password' => 'password', 'password_confirmation' => 'password',
    ]);

    $register('first@example.com');
    auth()->logout();
    $register('second@example.com')->assertSessionHasErrors('email');

    expect(User::pluck('email')->all())->toBe(['first@example.com']);
});

test('a typo in the sign-up form does not use up the limit', function () {
    config(['site.limits.registrations_per_ip_per_hour' => 1]);

    $this->post(route('register.store'), ['name' => 'Test User', 'email' => 'not-an-email', 'password' => 'password', 'password_confirmation' => 'password']);
    $this->post(route('register.store'), ['name' => 'Test User', 'email' => 'fixed@example.com', 'password' => 'password', 'password_confirmation' => 'password']);

    expect(User::where('email', 'fixed@example.com')->exists())->toBeTrue();
});

test('trying many different accounts from one address is stopped', function (string $route, array $fields) {
    $try = fn (int $i, string $ip = '192.0.2.10') => $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route($route), ['email' => "person{$i}@example.com", ...$fields]);

    foreach (range(1, 20) as $i) {
        $try($i)->assertRedirect();
    }

    $try(21)->assertTooManyRequests();
    // Nobody else is affected, and the forms can still be opened.
    $try(22, '192.0.2.11')->assertRedirect();
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->get(route('login'))->assertOk();
})->with([
    'log in' => ['login.store', ['password' => 'a-guess']],
    'forgotten password' => ['password.email', []],
]);

test('going slowly only helps until the hourly limit', function () {
    foreach (range(1, 100) as $i) {
        $this->post(route('login.store'), ['email' => "person{$i}@example.com", 'password' => 'a-guess'])->assertRedirect();
        $this->travel(5)->seconds();
    }

    $this->travel(2)->minutes();
    $this->post(route('login.store'), ['email' => 'person101@example.com', 'password' => 'a-guess'])->assertTooManyRequests();
});

test('logging out works even after too many attempts', function () {
    foreach (range(1, 21) as $i) {
        $this->post(route('login.store'), ['email' => "person{$i}@example.com", 'password' => 'a-guess']);
    }

    $this->actingAs(User::factory()->create())->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
});

test('two-factor codes can only be guessed a few times an hour', function () {
    $user = User::factory()->create(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP')]);
    $guess = fn () => $this->withSession(['login.id' => $user->id])->post(route('two-factor.login.store'), ['code' => 'not-it']);

    foreach (range(1, 20) as $i) {
        $guess()->assertRedirect(route('two-factor.login'));
        $this->travel(20)->seconds();
    }

    $guess()->assertTooManyRequests();
});

test('every address of one ipv6 connection counts as the same visitor', function () {
    $key = fn (string $ip) => VisitorNetwork::key(Request::create('/', server: ['REMOTE_ADDR' => $ip]));

    expect($key('2001:db8:1:2::1'))->toBe('2001:db8:1:2::/64')
        ->and($key('2001:db8:1:2:aaaa:bbbb:cccc:dddd'))->toBe('2001:db8:1:2::/64')
        ->and($key('2001:db8:1:3::1'))->not->toBe('2001:db8:1:2::/64')
        ->and($key('192.0.2.10'))->toBe('192.0.2.10')
        ->and($key('::ffff:192.0.2.10'))->toBe('192.0.2.10');
});

test('contact messages are capped site-wide per day', function () {
    config(['site.limits.contact_messages_per_day' => 2]);

    sendContact(1)->assertHasNoErrors();
    sendContact(2)->assertHasNoErrors();
    sendContact(3)->assertHasErrors('body');

    expect(ContactMessage::count())->toBe(2);
});

test('only a few contact messages an hour are emailed, the rest still reach the inbox', function () {
    Mail::fake();
    config(['site.contact_email' => 'owner@example.com', 'site.limits.contact_emails_per_hour' => 1]);

    sendContact(1);
    sendContact(2);

    expect(ContactMessage::count())->toBe(2);
    Mail::assertSentCount(1);
    Mail::assertSent(NewContactMessage::class);
});

/*
| Email verification
*/
test('unverified accounts are asked to confirm their email before commenting', function () {
    $user = User::factory()->unverified()->create();
    $post = Post::factory()->create();

    $this->actingAs($user)->get(route('blog.show', $post))->assertSee('Confirm your email address first');

    Volt::actingAs($user)->test('comments', ['item' => $post])->set('body', 'Hello there')->call('post')->assertForbidden();
    expect($post->comments()->count())->toBe(0);
});

test('unverified accounts are sent to verify before reacting or saving', function () {
    $user = User::factory()->unverified()->create();
    $post = Post::factory()->create();

    Volt::actingAs($user)->test('reactions', ['item' => $post])->call('react', 'like')->assertRedirect(route('verification.notice'));
    Volt::actingAs($user)->test('favourite-button', ['item' => $post])->call('toggle')->assertRedirect(route('verification.notice'));

    expect($post->reactions()->count())->toBe(0)->and($post->favourites()->count())->toBe(0);
});

test('unverified accounts cannot sign the guestbook', function () {
    $user = User::factory()->unverified()->create();

    Volt::actingAs($user)->test('pages.guestbook')->set('body', 'Hi there')->call('sign')->assertForbidden();
});
