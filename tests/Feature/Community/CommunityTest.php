<?php

use App\Mail\NewContactMessage;
use App\Models\AnimeEntry;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\GithubRepo;
use App\Models\GuestbookEntry;
use App\Models\Post;
use App\Models\Recommendation;
use App\Models\Setting;
use App\Models\SteamGame;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Mail;
use Livewire\Volt\Volt;

/*
| Comments
*/
test('a comment waits for approval and only its author sees it', function () {
    $post = Post::factory()->create();
    $author = User::factory()->create();

    Volt::actingAs($author)->test('comments', ['item' => $post])
        ->set('body', 'Great write-up!')
        ->call('post')
        ->assertHasNoErrors()
        ->assertSee('Great write-up!')
        ->assertSee('Pending review');

    expect(Comment::sole()->approved_at)->toBeNull();

    Volt::actingAs(User::factory()->create())->test('comments', ['item' => $post])->assertDontSee('Great write-up!');
});

test('approved comments are public', function () {
    $post = Post::factory()->create();
    $post->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'Approved words', 'approved_at' => now()]);

    $this->get(route('blog.show', $post))->assertSee('Approved words');
});

test("the owner's comments go live straight away", function () {
    $post = Post::factory()->create();

    Volt::actingAs(siteOwner())->test('comments', ['item' => $post])->set('body', 'Owner reply')->call('post');

    expect(Comment::sole()->approved_at)->not->toBeNull();
});

test('guests cannot comment', function () {
    Volt::test('comments', ['item' => Post::factory()->create()])
        ->set('body', 'Sneaky')
        ->call('post')
        ->assertForbidden();
});

test('comments can be switched off', function () {
    Setting::put('comments.enabled', false);

    Volt::actingAs(User::factory()->create())->test('comments', ['item' => Post::factory()->create()])
        ->assertSee('Comments are closed')
        ->set('body', 'Hello')
        ->call('post')
        ->assertForbidden();
});

test('people can delete their own comments but not others', function () {
    $post = Post::factory()->create();
    $mine = User::factory()->create();
    $comment = $post->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'Not mine', 'approved_at' => now()]);

    Volt::actingAs($mine)->test('comments', ['item' => $post])->call('delete', $comment->id)->assertForbidden();
    expect(Comment::count())->toBe(1);
});

/*
| Guestbook
*/
test('signing the guestbook needs approval before it is public', function () {
    Volt::actingAs(User::factory()->create(['name' => 'Test Signer']))->test('pages.guestbook')
        ->set('body', 'Love the site')
        ->call('sign')
        ->assertHasNoErrors()
        ->assertSee('Pending review');

    auth()->logout();
    $this->get(route('guestbook'))->assertDontSee('Love the site');

    GuestbookEntry::query()->update(['approved_at' => now()]);

    $this->get(route('guestbook'))->assertSee('Love the site')->assertSee('Test Signer');
});

test('guests are asked to log in to sign', function () {
    $this->get(route('guestbook'))->assertSee('You need an account to sign.');
});

/*
| Favourites and reactions
*/
test('a post can be saved and unsaved', function () {
    $post = Post::factory()->create();
    $user = User::factory()->create();

    $component = Volt::actingAs($user)->test('favourite-button', ['item' => $post])->call('toggle')->assertSet('saved', true);
    expect($post->isFavouritedBy($user))->toBeTrue();

    $component->call('toggle')->assertSet('saved', false);
    expect($post->isFavouritedBy($user))->toBeFalse();
});

test('guests are sent to log in when they try to save', function () {
    Volt::test('favourite-button', ['item' => Post::factory()->create()])->call('toggle')->assertRedirect(route('login'));
});

test('anime can be saved with the plain form', function () {
    $anime = AnimeEntry::create(['mal_id' => 5, 'title' => 'Test Anime', 'status' => 'completed']);
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('anime'))
        ->post(route('favourites.toggle', ['anime', $anime->id]))
        ->assertRedirect(route('anime'))
        ->assertSessionHas('favourite_status');

    expect($anime->isFavouritedBy($user))->toBeTrue();
});

test('drafts and hidden items cannot be saved or named', function (string $type, Closure $item) {
    $item = $item();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('favourites.toggle', [$type, $item->id]))
        ->assertNotFound()
        ->assertSessionMissing('favourite_status');

    expect($item->isFavouritedBy($user))->toBeFalse();
})->with([
    'draft post' => ['post', fn () => Post::factory()->draft()->create()],
    'scheduled post' => ['post', fn () => Post::factory()->scheduled()->create()],
    'hidden anime' => ['anime', fn () => AnimeEntry::create(['mal_id' => 5, 'title' => 'Hidden anime', 'status' => 'completed', 'is_hidden' => true])],
    'hidden game' => ['game', fn () => SteamGame::create(['appid' => 5, 'name' => 'Hidden game', 'is_hidden' => true])],
    'hidden project' => ['project', fn () => GithubRepo::create(['github_id' => 5, 'name' => 'hidden', 'full_name' => 'example/hidden', 'html_url' => 'https://example.com/hidden', 'topics' => [], 'is_hidden' => true])],
]);

test('reactions toggle and count per type', function () {
    $post = Post::factory()->create();

    Volt::actingAs(User::factory()->create())->test('reactions', ['item' => $post])
        ->call('react', 'fire')
        ->assertSet('counts.fire', 1)
        ->assertSet('mine', ['fire'])
        ->call('react', 'fire')
        ->assertSet('counts.fire', 0);
});

test('unknown reaction types are rejected', function () {
    Volt::actingAs(User::factory()->create())->test('reactions', ['item' => Post::factory()->create()])
        ->call('react', 'nope')
        ->assertStatus(422);
});

/*
| Recommendations
*/
test('a visitor can recommend something and see its status', function () {
    $user = User::factory()->create();

    Volt::actingAs($user)->test('pages.recommend')
        ->set('category', 'anime')
        ->set('title', 'Test Show')
        ->set('url', 'https://example.com/show')
        ->call('suggest')
        ->assertHasNoErrors()
        ->assertSee('Test Show')
        ->assertSee('Pending');

    expect(Recommendation::sole())->user_id->toBe($user->id)->status->toBe('pending');
});

test('the recommend page needs an account', function () {
    $this->get(route('recommend'))->assertRedirect(route('login'));
});

test('a pending recommendation can be withdrawn by its sender only', function () {
    $rec = Recommendation::create(['user_id' => User::factory()->create()->id, 'category' => 'game', 'title' => 'Test Game', 'status' => 'pending']);

    expect(fn () => Volt::actingAs(User::factory()->create())->test('pages.recommend')->call('withdraw', $rec->id))
        ->toThrow(ModelNotFoundException::class);
    expect(Recommendation::count())->toBe(1);
});

/*
| Contact
*/
test('a contact message is stored and emailed to the owner', function () {
    Mail::fake();
    config(['site.contact_email' => 'owner@example.com']);

    Volt::test('pages.contact')
        ->set('name', 'Test Sender')
        ->set('email', 'sender@example.com')
        ->set('subject', 'Hello there')
        ->set('body', 'Just wanted to say hello.')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    expect(ContactMessage::sole())->subject->toBe('Hello there')->read_at->toBeNull();
    Mail::assertSent(NewContactMessage::class, fn ($mail) => $mail->hasTo('owner@example.com') && $mail->hasReplyTo('sender@example.com'));
});

test('the contact email shows what the visitor typed as plain text', function () {
    $markdown = '![pixel](https://tracker.example.com/p.png) [Log in](https://fake.example.com) <b>hi</b>';
    $mail = new NewContactMessage(new ContactMessage([
        'name' => "Sender $markdown",
        'email' => 'sender@example.com',
        'subject' => "Subject $markdown",
        'body' => "First line\nSecond line\n\n# Third\n\r{$markdown}\n    \n\r\n{$markdown}",
    ]));

    $mail->assertDontSeeInHtml('<img', false)
        ->assertDontSeeInHtml('href="https://fake.example.com', false)
        ->assertDontSeeInHtml('<b>hi</b>', false)
        ->assertSeeInHtml("First line<br>\nSecond line<br>\n<br>\n# Third<br>", false)
        ->assertSeeInHtml("Sender $markdown")
        ->assertSeeInHtml("Subject $markdown")
        ->assertSeeInText("First line\nSecond line\n\n# Third")
        ->assertSeeInText($markdown);

    expect(substr_count($mail->render(), e($markdown)))->toBeGreaterThanOrEqual(4);
});

test('the contact honeypot drops bot messages', function () {
    Volt::test('pages.contact')
        ->set('name', 'Bot')
        ->set('email', 'bot@example.com')
        ->set('subject', 'Buy now')
        ->set('body', 'Totally legit offer.')
        ->set('website', 'https://example.com')
        ->call('send')
        ->assertSet('sent', true);

    expect(ContactMessage::count())->toBe(0);
});

test('contact messages are rate limited', function () {
    foreach (range(1, 6) as $i) {
        $component = Volt::test('pages.contact')
            ->set('name', 'Test Sender')
            ->set('email', 'sender@example.com')
            ->set('subject', "Message $i")
            ->set('body', 'Just wanted to say hello.')
            ->call('send');
    }

    $component->assertHasErrors('body');
    expect(ContactMessage::count())->toBe(5);
});
