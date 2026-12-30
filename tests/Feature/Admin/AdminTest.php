<?php

use App\Models\AnimeEntry;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\GithubRepo;
use App\Models\GuestbookEntry;
use App\Models\Post;
use App\Models\Recommendation;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Models\UsesItem;
use App\Models\Workout;
use Livewire\Volt\Volt;

dataset('admin pages', [
    'admin.overview', 'admin.posts.index', 'admin.posts.create', 'admin.moderation', 'admin.recommendations',
    'admin.messages', 'admin.users', 'admin.curation', 'admin.gym', 'admin.garage', 'admin.uses', 'admin.settings', 'admin.integrations',
]);

test('guests are sent to log in from admin pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with('admin pages');

test('other users cannot open admin pages', function (string $route) {
    $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
})->with('admin pages');

test('the owner can open every admin page', function (string $route) {
    $this->actingAs(siteOwner())->get(route($route))->assertOk();
})->with('admin pages');

test('signing up with the owner\'s address gives no access until it is verified', function () {
    $impostor = siteOwner(['email_verified_at' => null]);
    $draft = Post::factory()->create(['published_at' => null]);

    expect($impostor->isOwner())->toBeFalse();

    $this->actingAs($impostor);
    $this->get(route('admin.overview'))->assertRedirect(route('verification.notice'));
    $this->get(route('spotify.connect'))->assertRedirect(route('verification.notice'));
    $this->post(route('spotify.disconnect'))->assertRedirect(route('verification.notice'));
    $this->get(route('blog.show', $draft))->assertNotFound();
    Volt::test('admin.settings')->assertForbidden();

    Setting::put('maintenance.enabled', true);
    $this->get(route('about'))->assertStatus(503);
});

test('the overview lists what needs attention', function () {
    $post = Post::factory()->create();
    $post->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'Waiting']);
    ContactMessage::create(['name' => 'Test', 'email' => 'test@example.com', 'subject' => 'Hi', 'body' => 'Hello there']);

    $this->actingAs(siteOwner())->get(route('admin.overview'))
        ->assertSee('comments to review')
        ->assertSee('unread messages');
});

/*
| Posts
*/
test('the owner can write, tag and publish a post', function () {
    Volt::actingAs(siteOwner())->test('admin.posts.edit')
        ->set('title', 'My First Post')
        ->assertSet('slug', 'my-first-post')
        ->set('body', '# Hello')
        ->set('tags', 'Laravel, gym, laravel')
        ->call('publishNow')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.posts.edit', 'my-first-post'));

    $post = Post::sole();
    expect($post->isPublished())->toBeTrue()
        ->and($post->tags->pluck('slug')->sort()->values()->all())->toBe(['gym', 'laravel']);
});

test('a post with no publish date stays a draft', function () {
    Volt::actingAs(siteOwner())->test('admin.posts.edit')
        ->set('title', 'Draft')
        ->set('body', 'Words')
        ->call('save');

    expect(Post::sole()->status())->toBe('draft');
});

test('slugs must be unique', function () {
    Post::factory()->create(['slug' => 'taken']);

    Volt::actingAs(siteOwner())->test('admin.posts.edit')
        ->set('title', 'Another')
        ->set('slug', 'taken')
        ->set('body', 'Words')
        ->call('save')
        ->assertHasErrors('slug');
});

test('unused tags are tidied away when a post drops them', function () {
    $owner = siteOwner();
    $post = Post::factory()->create();

    Volt::actingAs($owner)->test('admin.posts.edit', ['post' => $post])->set('tags', 'one')->call('save');
    Volt::actingAs($owner)->test('admin.posts.edit', ['post' => $post->fresh()])->set('tags', 'two')->call('save');

    expect(Tag::pluck('slug')->all())->toBe(['two']);
});

test('posts can be deleted from the list', function () {
    $post = Post::factory()->create();

    Volt::actingAs(siteOwner())->test('admin.posts.index')->call('delete', $post->id);

    expect(Post::count())->toBe(0);
});

test('only the owner can use the admin components', function () {
    $post = Post::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('admin.posts.edit', $post))
        ->assertForbidden();
});

test('admin components refuse anyone but the owner even outside their routes', function (string $component) {
    Volt::actingAs(User::factory()->create())->test($component)->assertForbidden();
})->with([
    'admin.overview', 'admin.posts.index', 'admin.posts.edit', 'admin.moderation', 'admin.recommendations',
    'admin.messages', 'admin.users', 'admin.curation', 'admin.gym', 'admin.garage', 'admin.uses', 'admin.settings',
]);

/*
| Moderation
*/
test('the owner can approve comments and guestbook notes', function () {
    $user = User::factory()->create();
    $comment = Post::factory()->create()->comments()->create(['user_id' => $user->id, 'body' => 'Pending comment']);
    $entry = GuestbookEntry::create(['user_id' => $user->id, 'body' => 'Pending note']);

    Volt::actingAs(siteOwner())->test('admin.moderation')
        ->assertSee('Pending comment')
        ->call('approve', $comment->id)
        ->set('tab', 'guestbook')
        ->assertSee('Pending note')
        ->call('approve', $entry->id)
        ->call('togglePin', $entry->id);

    expect($comment->fresh()->isApproved())->toBeTrue()
        ->and($entry->fresh()->isApproved())->toBeTrue()
        ->and($entry->fresh()->is_pinned)->toBeTrue();
});

test('approve all clears the queue', function () {
    $post = Post::factory()->create();
    $user = User::factory()->create();
    $post->comments()->createMany([['user_id' => $user->id, 'body' => 'a'], ['user_id' => $user->id, 'body' => 'b']]);

    Volt::actingAs(siteOwner())->test('admin.moderation')->call('approveAll');

    expect(Comment::pending()->count())->toBe(0);
});

/*
| Recommendations and messages
*/
test('the owner can reply to a recommendation', function () {
    $rec = Recommendation::create(['user_id' => User::factory()->create()->id, 'category' => 'anime', 'title' => 'Test Show', 'status' => 'pending']);

    Volt::actingAs(siteOwner())->test('admin.recommendations')
        ->call('edit', $rec->id)
        ->set('reply', 'Watching it this week')
        ->set('newStatus', 'considering')
        ->call('saveReply')
        ->assertHasNoErrors();

    expect($rec->fresh())->reply->toBe('Watching it this week')->status->toBe('considering');
});

test('opening a message marks it read', function () {
    $message = ContactMessage::create(['name' => 'Test', 'email' => 'test@example.com', 'subject' => 'Hello', 'body' => 'Body text here']);

    Volt::actingAs(siteOwner())->test('admin.messages')
        ->call('show', $message->id)
        ->assertSee('Body text here');

    expect($message->fresh()->read_at)->not->toBeNull();
});

/*
| Users
*/
test('the owner can suspend and restore a user', function () {
    $user = User::factory()->create();

    $component = Volt::actingAs(siteOwner())->test('admin.users')->call('suspend', $user->id);
    expect($user->fresh()->isBanned())->toBeTrue();

    $component->call('restore', $user->id);
    expect($user->fresh()->isBanned())->toBeFalse();
});

test("the owner can't suspend or delete themselves", function () {
    $owner = siteOwner();

    Volt::actingAs($owner)->test('admin.users')->call('suspend', $owner->id)->assertForbidden();
    Volt::actingAs($owner)->test('admin.users')->call('delete', $owner->id)->assertForbidden();

    expect($owner->fresh()->isBanned())->toBeFalse();
});

test('removing a user\'s content keeps their account', function () {
    $user = User::factory()->create();
    GuestbookEntry::create(['user_id' => $user->id, 'body' => 'Spam']);

    Volt::actingAs(siteOwner())->test('admin.users')->call('purge', $user->id);

    expect(GuestbookEntry::count())->toBe(0)->and($user->fresh())->not->toBeNull();
});

/*
| Curation, gym, uses, settings
*/
test('the owner can hide, pin and annotate synced items', function () {
    $repo = GithubRepo::create(['github_id' => 1, 'name' => 'Repo', 'full_name' => 'example/Repo', 'html_url' => 'https://github.com/example/repo', 'topics' => []]);
    $anime = AnimeEntry::create(['mal_id' => 9, 'title' => 'Show', 'status' => 'completed']);

    Volt::actingAs(siteOwner())->test('admin.curation')
        ->call('toggle', $repo->id, 'is_hidden')
        ->set('tab', 'anime')
        ->call('toggle', $anime->id, 'is_pinned')
        ->call('editNote', $anime->id)
        ->set('note', 'An all-timer')
        ->call('saveNote');

    expect($repo->fresh()->is_hidden)->toBeTrue()
        ->and($anime->fresh())->is_pinned->toBeTrue()->owner_note->toBe('An all-timer');
});

test('curation only toggles the hidden and pinned flags', function () {
    $repo = GithubRepo::create(['github_id' => 1, 'name' => 'Repo', 'full_name' => 'example/Repo', 'html_url' => 'https://github.com/example/repo', 'topics' => []]);

    Volt::actingAs(siteOwner())->test('admin.curation')->call('toggle', $repo->id, 'is_archived')->assertStatus(422);
});

test('the owner can log a workout with sets', function () {
    Volt::actingAs(siteOwner())->test('admin.gym')
        ->call('create')
        ->set('title', 'Leg day')
        ->set('focus', 'legs')
        ->set('rows', [
            ['exercise' => 'Squat', 'sets' => 5, 'reps' => 5, 'weight_kg' => 100],
            ['exercise' => '', 'sets' => 3, 'reps' => 8, 'weight_kg' => 0],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $workout = Workout::with('sets')->sole();
    expect($workout->title)->toBe('Leg day')
        ->and($workout->sets)->toHaveCount(1)
        ->and($workout->volumeKg())->toBe(2500.0);
});

test('the owner can pick exercises from the library, including cardio with no reps', function () {
    Volt::actingAs(siteOwner())->test('admin.gym')
        ->call('create')
        ->set('title', 'Push and run')
        ->call('addExercise', 'Bench press', 'strength')
        ->set('rows.0.weight_kg', 60)
        ->call('addExercise', 'Treadmill', 'cardio')
        ->set('rows.1.distance_km', 3.5)
        ->call('save')
        ->assertHasNoErrors();

    $sets = Workout::with('sets')->sole()->sets;
    expect($sets->pluck('kind')->all())->toBe(['strength', 'cardio'])
        ->and($sets[0]->summary())->toBe('Bench press 3×8 @ 60kg')
        ->and($sets[1]->sets)->toBeNull()
        ->and($sets[1]->reps)->toBeNull()
        ->and($sets[1]->summary())->toBe('Treadmill 20 min · 3.5 km');
});

test('a cardio entry needs its minutes or its distance', function () {
    Volt::actingAs(siteOwner())->test('admin.gym')
        ->call('create')
        ->set('title', 'Cardio')
        ->call('addExercise', 'Rowing machine', 'cardio')
        ->set('rows.0.duration_minutes', null)
        ->call('save')
        ->assertHasErrors('rows.0.duration_minutes');

    expect(Workout::count())->toBe(0);
});

test('an added exercise starts from the numbers it was last logged with', function () {
    $old = Workout::create(['performed_on' => '2026-01-05', 'title' => 'Old', 'focus' => 'push']);
    $old->sets()->create(['exercise' => 'Bench press', 'sets' => 5, 'reps' => 5, 'weight_kg' => 72.5]);

    Volt::actingAs(siteOwner())->test('admin.gym')
        ->call('create')
        ->call('addExercise', 'bench press', 'strength')
        ->assertSet('rows.0.sets', 5)
        ->assertSet('rows.0.weight_kg', 72.5)
        ->assertSet('rows.0.exercise', 'bench press');
});

test('the picker offers the library plus exercises logged before', function () {
    $old = Workout::create(['performed_on' => '2026-01-05', 'title' => 'Old', 'focus' => 'other']);
    $old->sets()->create(['exercise' => 'Sled push', 'sets' => 4, 'reps' => 1, 'weight_kg' => 100]);

    Volt::actingAs(siteOwner())->test('admin.gym')
        ->call('create')
        ->assertSee('Sled push')
        ->assertSee('Rowing machine')
        ->assertSee('Yours');
});

test('the owner can add and reorder uses items', function () {
    $component = Volt::actingAs(siteOwner())->test('admin.uses')
        ->set('category', 'Desk')->set('name', 'First')->call('save')
        ->set('name', 'Second')->call('save');

    $second = UsesItem::where('name', 'Second')->sole();
    $component->call('move', $second->id, -1);

    expect(UsesItem::orderBy('sort_order')->pluck('name')->all())->toBe(['Second', 'First']);
});

test('the owner can update site settings', function () {
    Volt::actingAs(siteOwner())->test('admin.settings')
        ->set('tagline', 'New tagline')
        ->call('saveProfile')
        ->set('socials.github', 'https://github.com/example')
        ->call('saveSocials')
        ->set('registration', false)
        ->call('saveSwitches')
        ->set('nowBody', 'Doing tests')
        ->call('saveNow')
        ->assertHasNoErrors();

    expect(Setting::get('about.tagline'))->toBe('New tagline')
        ->and(Setting::get('socials'))->toBe(['github' => 'https://github.com/example'])
        ->and(Setting::get('registration.enabled'))->toBeFalse()
        ->and(Setting::get('now.updated_on'))->toBe(now()->toDateString());
});

test('social links must be web addresses', function () {
    Volt::actingAs(siteOwner())->test('admin.settings')
        ->set('socials.github', 'javascript:alert(1)')
        ->call('saveSocials')
        ->assertHasErrors('socials.github');
});
