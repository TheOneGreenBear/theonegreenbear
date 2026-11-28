<?php

use App\Models\ContactMessage;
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
