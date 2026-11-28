<?php

use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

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
