<?php

use App\Http\Controllers\DataExportController;
use App\Models\Setting;
use App\Models\User;
use App\Support\DeviceName;
use App\Support\PageCache;
use Livewire\Volt\Volt;
use Tests\Support\SoftwareKey;

/** Add a new passkey to an account the way its settings page does, and log out again. */
function addPasskey(User $user, string $name = 'Test key'): SoftwareKey
{
    $key = new SoftwareKey(config('app.url'));

    test()->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    $options = test()->getJson(route('passkey.registration-options'))->assertOk()->json('options');
    test()->postJson(route('passkey.store'), ['name' => $name, 'credential' => $key->register($options)])->assertOk();

    auth()->logout();
    test()->flushSession();

    return $key;
}

/** A fresh challenge from the login page. */
function passkeyChallenge(string $route = 'passkey.login-options'): array
{
    return test()->getJson(route($route))->assertOk()->json('options');
}

test('someone can add a passkey and log in with it, without the code from their phone', function () {
    $user = User::factory()->create(); // Has two-factor switched on.
    $key = addPasskey($user);

    $challenge = passkeyChallenge();
    expect($challenge)->toMatchArray(['rpId' => parse_url(config('app.url'), PHP_URL_HOST), 'userVerification' => 'required']);

    $this->assertGuest();
    $this->postJson(route('passkey.login'), ['credential' => $key->sign($challenge)])
        ->assertOk()->assertJson(['redirect' => route('dashboard')]);

    $this->assertAuthenticatedAs($user);
    expect($user->passkeys()->sole())->name->toBe('Test key')->last_used_at->not->toBeNull();
});

test('an answer only works once', function () {
    $answer = addPasskey(User::factory()->create())->sign(passkeyChallenge());
    $this->postJson(route('passkey.login'), ['credential' => $answer])->assertOk();
    auth()->logout();

    $this->postJson(route('passkey.login'), ['credential' => $answer])->assertUnprocessable();
    passkeyChallenge();
    $this->postJson(route('passkey.login'), ['credential' => $answer])->assertUnprocessable();

    $this->assertGuest();
});

test('an answer that was given on another site is refused', function () {
    $key = addPasskey(User::factory()->create());

    $this->postJson(route('passkey.login'), ['credential' => $key->on('https://example.com')->sign(passkeyChallenge())])->assertUnprocessable();

    $this->assertGuest();
});

test('a passkey works with and without www, and nowhere else', function (string $url) {
    [$original, $_SERVER['APP_URL']] = [$_SERVER['APP_URL'] ?? null, $url]; // Read by the config file.
    config(['app.url' => $url, 'passkeys' => (require config_path('fortify.php'))['passkeys'] + config('passkeys')]);
    $_SERVER['APP_URL'] = $original;
    $key = addPasskey(User::factory()->create());

    expect(passkeyChallenge()['rpId'])->toBe('example.com');
    foreach (['https://www.example.com' => 200, 'https://example.com' => 200, 'https://other.example.com' => 422, 'http://example.com' => 422] as $origin => $status) {
        auth()->logout();
        $this->postJson(route('passkey.login'), ['credential' => $key->on($origin)->sign(passkeyChallenge())])->assertStatus($status);
    }
})->with(['https://www.example.com', 'https://example.com']);

test('a removed passkey no longer works', function () {
    $user = User::factory()->create();
    $key = addPasskey($user);

    Volt::actingAs($user)->test('settings.passkeys')->assertSee('Test key')->assertSee('not used yet')
        ->call('remove', $user->passkeys()->sole()->id)->assertSee('No passkeys yet.');
    auth()->logout();

    $this->postJson(route('passkey.login'), ['credential' => $key->sign(passkeyChallenge())])->assertUnprocessable();
    $this->assertGuest();
});

test('nobody can remove or use a passkey of someone else', function () {
    $owner = User::factory()->create();
    $key = addPasskey($owner);
    $id = $owner->passkeys()->sole()->id;

    $this->actingAs(User::factory()->create())->withSession(['auth.password_confirmed_at' => time()]);
    $this->deleteJson(route('passkey.destroy', $id))->assertForbidden();
    $this->postJson(route('passkey.confirm'), ['credential' => $key->sign(passkeyChallenge('passkey.confirm-options'))])->assertUnprocessable();
    expect(fn () => Volt::test('settings.passkeys')->assertDontSee('Test key')->call('remove', $id))->toThrow('No query results');

    expect($owner->passkeys()->count())->toBe(1);
});

test('passkeys can only be changed after a recent password check, which a passkey can stand in for', function () {
    $user = User::factory()->withoutTwoFactor()->create();
    $key = addPasskey($user);

    $this->actingAs($user)->get(route('passkeys.edit'))->assertRedirect(route('password.confirm'));
    $this->getJson(route('passkey.registration-options'))->assertStatus(423);
    $this->get(route('password.confirm'))->assertSee('Use a passkey');

    $this->postJson(route('passkey.confirm'), ['credential' => $key->sign(passkeyChallenge('passkey.confirm-options'))])
        ->assertOk()->assertJson(['redirect' => route('passkeys.edit')]);
    $this->get(route('passkeys.edit'))->assertOk();
});

test('the confirm page only offers a passkey to those who have one', function () {
    $this->actingAs(User::factory()->create())->get(route('password.confirm'))->assertOk()->assertDontSee('Use a passkey');
});

test('the owner can still log in with a passkey during maintenance', function () {
    $user = siteOwner();
    $key = addPasskey($user);
    Setting::put('maintenance.enabled', true);

    $this->postJson(route('passkey.login'), ['credential' => $key->sign(passkeyChallenge())])->assertOk();

    $this->assertAuthenticatedAs($user);
});

test('logging in with a passkey leaves the cached pages alone', function () {
    $key = addPasskey(User::factory()->create());
    $challenge = passkeyChallenge();
    $version = PageCache::version();

    $this->postJson(route('passkey.login'), ['credential' => $key->sign($challenge)])->assertOk();

    expect(PageCache::version())->toBe($version);
});

test('passkeys are part of the data download, without their technical details', function () {
    $user = User::factory()->create();
    addPasskey($user, 'My phone');

    expect(DataExportController::for($user->fresh())['passkeys'])->toHaveCount(1)
        ->sequence(fn ($passkey) => $passkey->toHaveKeys(['name', 'created_at', 'last_used_at'])->not->toHaveKey('credential'));
});

test('password managers can find the page for adding a passkey', function () {
    $this->get('/.well-known/passkey-endpoints')->assertOk()
        ->assertExactJson(['enroll' => route('passkeys.edit'), 'manage' => route('passkeys.edit')]);
});

test('browsers get a name people recognise', function (?string $userAgent, string $name) {
    expect(DeviceName::from($userAgent))->toBe($name);
})->with([
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'Chrome on Windows'],
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36 Edg/141.0.0.0', 'Edge on Windows'],
    ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.4 Safari/605.1.15', 'Safari on Mac'],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/141.0.0.0 Mobile/15E148 Safari/604.1', 'Chrome on iPhone'],
    ['Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/28.0 Chrome/130.0.0.0 Mobile Safari/537.36', 'Samsung Internet on Android'],
    ['Mozilla/5.0 (X11; Linux x86_64; rv:143.0) Gecko/20100101 Firefox/143.0', 'Firefox on Linux'],
    ['curl/8.5.0', 'Unknown browser'],
    [null, 'Unknown browser'],
]);
