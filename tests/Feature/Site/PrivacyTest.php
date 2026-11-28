<?php

use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Livewire\Volt\Volt;

function contactMessage(array $attributes = []): ContactMessage
{
    return ContactMessage::create($attributes + [
        'name' => 'Test Sender',
        'email' => 'sender@example.com',
        'subject' => 'Hello',
        'body' => 'Just saying hello.',
        'ip_address' => '192.0.2.10',
    ]);
}

/*
| Privacy notice
*/
test('the privacy notice quotes the retention periods and names the controller', function () {
    config(['site.retention.contact_messages_months' => 6, 'site.retention.ip_address_days' => 14]);
    Setting::putMany(['privacy.controller' => 'Example Person', 'privacy.notes' => 'Hosting: **Example Host**']);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertSee('Example Person')
        ->assertSee('deleted automatically after 6 months')
        ->assertSee('wiped after 14 days')
        ->assertSee('<strong>Example Host</strong>', escape: false)
        ->assertSee('ico.org.uk');
});

test('the privacy notice falls back to the site name before it is filled in', function () {
    $this->get(route('privacy'))->assertOk()->assertSee('the owner of '.config('app.name'));
});

test('the register and contact forms link to the privacy notice', function () {
    $this->get(route('register'))->assertSee(route('privacy'));
    $this->get(route('contact'))->assertSee(route('privacy'));
});

test('the owner can fill in the privacy notice', function () {
    Volt::actingAs(siteOwner())->test('admin.settings')
        ->set('privacyController', 'Example Person')
        ->set('privacyEmail', 'privacy@example.com')
        ->call('savePrivacy')
        ->assertHasNoErrors();

    expect(Setting::get('privacy.controller'))->toBe('Example Person')
        ->and(Setting::get('privacy.reviewed_on'))->toBe(now()->toDateString());
});

/*
| Access and erasure
*/
test('a user can download their own data and nobody else\'s', function () {
    $user = User::factory()->create(['email' => 'me@example.com']);
    $post = Post::factory()->create(['title' => 'Commented post']);
    $post->comments()->create(['user_id' => $user->id, 'body' => 'My comment']);
    $post->favourites()->create(['user_id' => $user->id]);
    contactMessage(['user_id' => $user->id, 'subject' => 'My message']);

    $other = User::factory()->create();
    $post->comments()->create(['user_id' => $other->id, 'body' => 'Not mine']);

    $response = $this->actingAs($user)->get(route('data.export'))->assertOk()->assertDownload();
    $data = json_decode($response->streamedContent(), true);

    expect($data['account']['email'])->toBe('me@example.com')
        ->and($data['comments'])->toHaveCount(1)
        ->and($data['comments'][0])->toMatchArray(['on' => 'Commented post', 'body' => 'My comment'])
        ->and($data['favourites'][0]['item'])->toBe('Commented post')
        ->and($data['contact_messages'][0]['subject'])->toBe('My message')
        ->and(json_encode($data))->not->toContain('Not mine');
});

test('guests cannot download data', function () {
    $this->get(route('data.export'))->assertRedirect(route('login'));
});

test('the your data page shows what is held', function () {
    $user = User::factory()->create();
    contactMessage(['user_id' => $user->id]);

    $this->actingAs($user)->get(route('data.edit'))->assertOk()->assertSee('Download my data')->assertSee('Contact messages');
});

test('deleting an account erases its contact messages too', function () {
    $user = User::factory()->create();
    contactMessage(['user_id' => $user->id]);
    contactMessage(['subject' => 'From a guest']);

    $user->delete();

    expect(ContactMessage::pluck('subject')->all())->toBe(['From a guest']);
});

/*
| Retention
*/
test('old contact messages are pruned', function () {
    config(['site.retention.contact_messages_months' => 12]);
    $old = contactMessage(['subject' => 'Old']);
    $old->forceFill(['created_at' => now()->subMonths(13)])->save();
    contactMessage(['subject' => 'Recent']);

    Artisan::call('model:prune', ['--model' => [ContactMessage::class]]);

    expect(ContactMessage::pluck('subject')->all())->toBe(['Recent']);
});

test('ip addresses are wiped after the retention period', function () {
    config(['site.retention.ip_address_days' => 30]);
    $old = contactMessage();
    $old->forceFill(['created_at' => now()->subDays(31)])->save();
    $recent = contactMessage();

    $this->artisan('site:forget-ip-addresses')->assertSuccessful();

    expect($old->fresh()->ip_address)->toBeNull()
        ->and($recent->fresh()->ip_address)->toBe('192.0.2.10');
});

/*
| Security
*/
test('pages send security headers', function () {
    $this->get(route('home'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('Strict-Transport-Security');
});

test('the live site asks browsers to stay on https', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.url' => 'https://example.com']);

    $this->get(route('home'))->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

test('the admin overview flags missing two-factor and privacy details', function () {
    $owner = siteOwner(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null]);

    $this->actingAs($owner)->get(route('admin.overview'))
        ->assertSee('Turn on two-factor authentication')
        ->assertSee('Fill in the privacy notice');

    Setting::put('privacy.controller', 'Example Person');
    $owner->forceFill(['two_factor_secret' => encrypt('secret'), 'two_factor_confirmed_at' => now()])->save();

    $this->actingAs($owner)->get(route('admin.overview'))->assertDontSee('Security &amp; privacy', escape: false);
});
