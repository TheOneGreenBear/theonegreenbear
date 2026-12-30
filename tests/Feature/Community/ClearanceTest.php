<?php

use App\Http\Controllers\DataExportController;
use App\Models\Comment;
use App\Models\GuestbookEntry;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Recommendation;
use App\Models\Setting;
use App\Models\User;
use App\Services\Clearance;
use Livewire\Volt\Volt;

/** Someone with nothing on file yet: the factory switches on two-factor log-in, which is an entry. */
function newcomer(array $attributes = []): User
{
    return User::factory()->withoutTwoFactor()->create($attributes);
}

/** The names of what a visitor has on file. */
function onFile(User $user): array
{
    return Clearance::of($user->fresh())->entries()->whereNotNull('since')->pluck('name')->sort()->values()->all();
}

function comment(User $user, ?Post $post = null, array $attributes = []): Comment
{
    return ($post ?? Post::factory()->create())->comments()->create($attributes + ['user_id' => $user->id, 'body' => 'Hello', 'approved_at' => now()]);
}

function note(User $user, array $attributes = []): GuestbookEntry
{
    return GuestbookEntry::create($attributes + ['user_id' => $user->id, 'body' => 'Hello', 'approved_at' => now()]);
}

/** Write something, dated in the past. */
function writtenOn(Comment|GuestbookEntry $written, string $date): void
{
    $written->forceFill(['created_at' => $date, 'approved_at' => $date])->save();
}

/*
| Entries
*/
test('a newcomer has nothing on file', function () {
    expect(onFile(newcomer()))->toBe([])
        ->and(Clearance::of(newcomer())->level)->toBe(1);
});

test('comments and notes count once they are approved', function () {
    $user = newcomer();
    $comment = comment($user, attributes: ['approved_at' => null]);
    $note = note($user, ['approved_at' => null]);
    expect(onFile($user))->toBe([]);

    $comment->update(['approved_at' => now()]);
    $note->update(['approved_at' => now()]);
    expect(onFile($user))->toBe(['For the record', 'Paw print']);
});

test('three posts count, not three comments', function () {
    $user = newcomer();
    $post = Post::factory()->create();
    foreach (range(1, 3) as $i) {
        comment($user, $post);
    }
    comment($user);
    expect(onFile($user))->toBe(['For the record']);

    comment($user);
    expect(onFile($user))->toBe(['Cross-referenced', 'For the record']);
});

test('a tip counts when it has been checked out, not when it is sent', function () {
    $user = newcomer();
    $tip = Recommendation::create(['user_id' => $user->id, 'category' => 'music', 'title' => 'Test Album', 'status' => 'pending']);

    foreach (['pending', 'considering', 'declined'] as $status) {
        $tip->update(['status' => $status]);
        expect(onFile($user))->toBe([]);
    }

    $tip->update(['status' => 'done']);
    expect(onFile($user))->toBe(['Credible source']);

    // Editing the reply later is not news.
    $since = Clearance::of($user)->entries()['tip']['since'];
    $this->travel(2)->months();
    $tip->update(['reply' => 'Still good.']);
    expect(Clearance::of($user)->entries()['tip']['since']->equalTo($since))->toBeTrue();
});

test('it takes all four reactions, on any posts', function () {
    $user = newcomer();
    $types = array_keys(Reaction::TYPES);
    foreach (array_slice($types, 0, -1) as $type) {
        Post::factory()->create()->reactions()->create(['user_id' => $user->id, 'type' => $type]);
    }
    expect(onFile($user))->toBe([]);

    Post::factory()->create()->reactions()->create(['user_id' => $user->id, 'type' => end($types)]);
    expect(onFile($user))->toBe(['Four faces']);
});

test('it takes favourites from three sections', function () {
    $user = newcomer();
    foreach ([['post', 1], ['post', 2], ['game', 1], ['anime', 1]] as $i => [$type, $id]) {
        expect(onFile($user))->toBe([]);
        $user->favourites()->make()->forceFill(['favouritable_type' => $type, 'favouritable_id' => $id])->save();
    }

    expect(onFile($user))->toBe(['Magpie']);
});

test('two-factor log-in or a passkey counts as a second lock', function () {
    $withTwoFactor = User::factory()->create(['two_factor_confirmed_at' => '2026-06-10 12:00:00']);
    $withPasskey = newcomer();
    $withPasskey->passkeys()->make()->forceFill(['name' => 'Test key', 'credential_id' => 'abc', 'credential' => ['id' => 'abc']])->save();

    expect(onFile($withTwoFactor))->toBe(['Double-locked'])
        ->and(Clearance::of($withTwoFactor->fresh())->entries()['locks']['since']->toDateTimeString())->toBe('2026-06-10 12:00:00')
        ->and(onFile($withPasskey))->toBe(['Double-locked']);
});

test('coming back after three months counts, writing every month does not', function () {
    [$regular, $sleeper] = [newcomer(), newcomer()];
    foreach (['2026-01-01', '2026-03-31', '2026-06-28'] as $date) {
        writtenOn(comment($regular), $date);
    }
    writtenOn(note($sleeper), '2026-01-01');
    writtenOn(comment($sleeper), '2026-04-01');

    expect(onFile($regular))->not->toContain('Hibernation')
        ->and(onFile($sleeper))->toContain('Hibernation')
        ->and(Clearance::of($sleeper)->entries()['hibernation']['since']->toDateString())->toBe('2026-04-01');
});

test('a pinned note counts for as long as it is pinned', function () {
    $user = newcomer();
    $note = note($user, ['is_pinned' => true]);
    expect(onFile($user))->toBe(['Paw print', 'Pinned to the wall']);

    $note->update(['is_pinned' => false]);
    expect(onFile($user))->toBe(['Paw print']);
});

test('an entry goes when its proof goes, also when the owner clears out a spammer', function () {
    $user = newcomer();
    comment($user)->delete();
    expect(onFile($user))->toBe([]);

    comment($user);
    note($user);
    Volt::actingAs(siteOwner())->test('admin.users')->call('purge', $user->id);
    expect(onFile($user))->toBe([]);
});

test('something counts as new for two weeks', function () {
    $user = newcomer();
    comment($user);
    expect(Clearance::of($user)->entries()['comment']['isNew'])->toBeTrue();

    $this->travel(15)->days();
    expect(Clearance::of($user)->entries()['comment']['isNew'])->toBeFalse();
});

/*
| Levels
*/
test('each level needs its number of entries, and the last one needs the bear to have approved of something', function () {
    $user = User::factory()->create(); // Two-factor log-in: 1.
    foreach (array_keys(Reaction::TYPES) as $type) {
        Post::factory()->create()->reactions()->create(['user_id' => $user->id, 'type' => $type]); // 2
    }
    foreach (['post', 'game', 'anime'] as $type) {
        $user->favourites()->make()->forceFill(['favouritable_type' => $type, 'favouritable_id' => 1])->save(); // 3
    }
    $levels = [Clearance::of($user)->level];

    foreach (Clearance::DISCOVERIES as $name) {
        $user->discoveries()->create(['name' => $name]); // 4 to 9
        $levels[] = Clearance::of($user)->level;
    }
    note($user); // 10
    comment($user); // 11
    $levels[] = Clearance::of($user)->level;
    comment($user);
    comment($user); // 12
    $clearance = Clearance::of($user);

    expect($levels)->toBe([2, 2, 2, 3, 3, 3, 4, 4])
        ->and($clearance->level)->toBe(5)
        ->and($clearance->untilNext())->toBeNull();
});

test('the levels can all be reached', function () {
    $total = Clearance::of(newcomer())->entries()->count();

    // One entry is a present from the owner, and one takes months.
    expect(max(array_column(Clearance::LEVELS, 0)))->toBeLessThanOrEqual($total - 2)
        ->and(array_column(Clearance::LEVELS, 0))->toBe(collect(Clearance::LEVELS)->pluck(0)->sort()->values()->all());
});

test('a clue does not send anyone to something that is switched off', function () {
    $user = newcomer();
    note($user);
    Setting::putMany(['comments.enabled' => false, 'guestbook.enabled' => false]);
    $entries = Clearance::of($user)->entries();

    expect($entries['comment']['clue'])->toBe('This one is closed at the moment.')
        ->and($entries['hibernation']['clue'])->toBe('This one is closed at the moment.')
        ->and($entries['tip']['clue'])->toContain('The bear takes tips')
        ->and($entries['note']['name'])->toBe('Paw print');

    Setting::put('comments.enabled', true);
    expect(Clearance::of($user)->entries()['hibernation']['clue'])->toContain('Go quiet for a season');
});

/*
| Where it shows
*/
test('your file shows your level, what is on file and what comes next', function () {
    $user = newcomer();
    comment($user);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Walk-in')
        ->assertSee('For the record')
        ->assertSee('1 of 15 entries on file')
        ->assertSee('2 more entries for level 2')
        ->assertSee('Subject is a bear.');
});

test('what is still classified never reaches the page', function () {
    $user = newcomer();
    comment($user);
    $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

    foreach (['Handler', 'There was never a handler', 'say &quot;honey&quot;', 'Paw print', 'Not in the sudoers file', 'Bolts left over', 'You fed the bear'] as $secret) {
        expect($html)->not->toContain($secret);
    }
});

test('a level is never shown to anyone else', function () {
    $user = newcomer(['name' => 'Busy Visitor']);
    $post = Post::factory()->create();
    comment($user, $post);
    note($user);
    foreach (Clearance::DISCOVERIES as $name) {
        $user->discoveries()->create(['name' => $name]);
    }
    $level = Clearance::of($user)->name();

    foreach ([null, newcomer(), siteOwner()] as $reader) {
        $reader && $this->actingAs($reader);

        foreach ([route('blog.show', $post), route('guestbook'), ...($reader?->isOwner() ? [route('admin.users')] : [])] as $page) {
            $this->get($page)->assertOk()->assertSee('Busy Visitor')->assertDontSee($level)->assertDontSee('Clearance');
        }
    }
});

test('the owner can look at a file of their own', function () {
    $owner = siteOwner();

    $this->actingAs($owner)->get(route('dashboard'))->assertRedirect(route('admin.overview'));
    $this->get(route('dashboard', ['own' => 1]))->assertOk()->assertSee('the file on the bear');
    $this->get(route('admin.overview'))->assertSee(route('dashboard', ['own' => 1]));
    expect(json_encode($this->get(route('search'))->json(), JSON_UNESCAPED_SLASHES))->toContain('/dashboard?own=1');
});

test('the data download has the level and the entries, and the privacy notice explains them', function () {
    $user = newcomer();
    comment($user);
    $user->discoveries()->create(['name' => 'cable']);
    $clearance = json_decode(json_encode(DataExportController::for($user)), true)['clearance'];

    expect($clearance['level'])->toBe(1)
        ->and(array_column($clearance['entries'], 'name'))->toEqualCanonicalizing(['For the record', 'Loose cable']);

    $this->get(route('privacy'))->assertSee('Your clearance')->assertSee('when you press the button');
});

/*
| Discoveries
*/
test('a discovery goes on file once, and only then says what it is called', function () {
    $user = newcomer();
    $this->actingAs($user);
    $this->get(route('about'))->assertSee('Put it on file')->assertDontSee('Loose cable');

    foreach (range(1, 2) as $i) {
        $this->postJson(route('discoveries.store', 'cable'))->assertOk()->assertExactJson([
            'name' => 'Loose cable',
            'text' => 'You shook the signal. It was like that when you got here.',
            'raised' => null,
        ]);
    }

    expect($user->discoveries()->count())->toBe(1);
    $this->get(route('about'))->assertSee('data-on-file="cable"', escape: false);
});

test('a discovery that raises the level says so', function () {
    $this->actingAs($user = newcomer());
    $this->postJson(route('discoveries.store', 'cable'));
    $this->postJson(route('discoveries.store', 'root'));

    $this->postJson(route('discoveries.store', 'gate'))->assertJson(['raised' => 'Clearance raised to level 2: Known associate.']);
});

test('only known discoveries by confirmed visitors go on file', function () {
    $this->postJson(route('discoveries.store', 'cable'))->assertUnauthorized();
    $this->actingAs($unconfirmed = User::factory()->unverified()->create())->postJson(route('discoveries.store', 'cable'))->assertForbidden();
    $this->actingAs($user = newcomer())->postJson('/discoveries/moon-landing')->assertNotFound();

    expect($unconfirmed->discoveries()->count() + $user->discoveries()->count())->toBe(0);
});

test('discoveries can be shredded, without touching those of others', function () {
    [$user, $other] = [newcomer(), newcomer()];
    $user->discoveries()->create(['name' => 'cable']);
    $other->discoveries()->create(['name' => 'cable']);

    $this->actingAs($user)->get(route('dashboard'))->assertSee('Shred what I found');
    $this->delete(route('discoveries.destroy'))->assertRedirect();

    expect($user->discoveries()->count())->toBe(0)
        ->and($other->discoveries()->count())->toBe(1);
    $this->get(route('dashboard'))->assertDontSee('Shred what I found');
});

test('discoveries go with the account', function () {
    $user = newcomer();
    $user->discoveries()->create(['name' => 'cable']);
    $user->delete();

    $this->assertDatabaseEmpty('discoveries');
});

test('logged-out visitors are only invited, and the slip holds nothing about them', function () {
    $this->get(route('about'))->assertSee('you are not on file')->assertSee(route('register'))->assertDontSee('Put it on file')->assertDontSee('data-on-file');

    Setting::put('registration.enabled', false);
    $this->get(route('about'))->assertSee('you are not on file')->assertDontSee(route('register'));

    $this->actingAs(User::factory()->unverified()->create())->get(route('about'))->assertSee(route('verification.notice'))->assertDontSee('Put it on file');
});

/*
| The owner's mark
*/
test('the owner is marked on comments and notes, and a namesake is not', function () {
    $owner = siteOwner(['name' => 'Test Owner']);
    $namesake = newcomer(['name' => 'Test Owner']);
    $post = Post::factory()->create();

    comment($namesake, $post);
    note($namesake);
    $this->get(route('blog.show', $post))->assertSee('Test Owner')->assertDontSee('Site owner');
    $this->get(route('guestbook'))->assertSee('Test Owner')->assertDontSee('Site owner');

    comment($owner, $post);
    note($owner);
    $this->get(route('blog.show', $post))->assertSeeInOrder(['Test Owner', 'Site owner', 'The bear']);
    $this->get(route('guestbook'))->assertSeeInOrder(['Test Owner', 'Site owner', 'The bear']);
});
