<?php

use App\Models\Post;
use App\Models\Recommendation;
use App\Models\User;

test('guests are sent to log in', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('the owner is sent to the admin area', function () {
    $this->actingAs(siteOwner())->get(route('dashboard'))->assertRedirect(route('admin.overview'));
});

test('visitors see their favourites, recommendations and comments', function () {
    $user = User::factory()->create(['name' => 'Test Visitor']);
    $post = Post::factory()->create(['title' => 'Saved post']);
    $post->favourites()->create(['user_id' => $user->id]);
    $post->comments()->create(['user_id' => $user->id, 'body' => 'My comment text']);
    Recommendation::create(['user_id' => $user->id, 'category' => 'music', 'title' => 'Test Album', 'status' => 'done', 'reply' => 'Loved it']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Test Visitor')
        ->assertSee('Saved post')
        ->assertSee('My comment text')
        ->assertSee('Test Album')
        ->assertSee('Checked out')
        ->assertSee('Loved it');
});

test("a visitor never sees someone else's things", function () {
    $other = User::factory()->create();
    Recommendation::create(['user_id' => $other->id, 'category' => 'game', 'title' => 'Not yours', 'status' => 'pending']);

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee('Not yours');
});
