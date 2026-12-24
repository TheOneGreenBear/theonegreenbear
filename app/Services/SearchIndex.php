<?php

namespace App\Services;

use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\Post;
use App\Models\SteamGame;
use App\Models\User;
use App\Models\UsesItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Everything quick search can find (the box itself is in resources/js/QuickSearch.js): the site's
 * pages, live posts and what the public lists show. A result leads to the item's own card on the
 * site. Drafts and hidden items are left out, and so are games that aren't on the Games page.
 */
class SearchIndex
{
    /** Public pages: route => name and what's there. */
    public const PAGES = [
        'home' => ['Home', 'Back to the start'],
        'about' => ['About', 'Who I am and what I\'m up to now'],
        'projects' => ['Projects', 'Things I\'ve built'],
        'blog.index' => ['Blog', 'Notes, write-ups and the odd rant'],
        'games' => ['Games', 'What I\'ve been playing'],
        'anime' => ['Anime', 'What I\'m watching and what I\'ve watched'],
        'spotify' => ['Spotify', 'What I\'m listening to'],
        'gym' => ['Gym', 'Sessions, lifts and personal bests'],
        'debrief' => ['Debrief', 'The year in review'],
        'uses' => ['Uses', 'Hardware, software and desk kit'],
        'guestbook' => ['Guestbook', 'Leave a note'],
        'contact' => ['Contact', 'Send me a message'],
        'privacy' => ['Privacy', 'What this site knows about you'],
    ];

    private const ACCOUNT_PAGES = [
        'dashboard' => ['Your file', 'Favourites, comments and recommendations'],
        'recommend' => ['Recommend', 'Something I should watch, play or listen to'],
        'profile.edit' => ['Account settings', 'Name, email, password and your data'],
    ];

    private const ADMIN_PAGES = [
        'admin.overview' => ['Overview', null],
        'admin.posts.create' => ['Write a post', null],
        'admin.posts.index' => ['Manage posts', null],
        'admin.gym' => ['Log a workout', null],
        'admin.moderation' => ['Moderation', 'Comments and guestbook entries'],
        'admin.messages' => ['Messages', 'The contact form inbox'],
        'admin.recommendations' => ['Recommendations', null],
        'admin.users' => ['Users', null],
        'admin.curation' => ['Curation', 'Hide, pin and annotate synced items'],
        'admin.uses' => ['Edit the Uses page', null],
        'admin.settings' => ['Site settings', null],
        'admin.integrations' => ['Integrations', 'Syncs and their history'],
    ];

    /**
     * The groups of results in the order they're shown. "start" marks the ones listed before
     * anything has been typed.
     *
     * @return list<array{name: string, start: bool, items: list<array{title: string, detail: ?string, url: string}>}>
     */
    public function groupsFor(?User $user): array
    {
        $groups = [
            $this->group(__('Pages'), $this->pages(self::PAGES + ($user ? self::ACCOUNT_PAGES : [])), start: true),
            $this->group(__('Admin'), $this->pages($user?->can('site-owner') ? self::ADMIN_PAGES : []), start: true),
            $this->group(__('Posts'), $this->posts()),
            $this->group(__('Projects'), $this->projects()),
            $this->group(__('Games'), $this->games()),
            $this->group(__('Anime'), $this->anime()),
            $this->group(__('Uses'), $this->uses()),
        ];

        return array_values(array_filter($groups, fn (array $group) => $group['items'] !== []));
    }

    private function group(string $name, Collection $items, bool $start = false): array
    {
        return ['name' => $name, 'start' => $start, 'items' => $items->values()->all()];
    }

    private function item(string $title, array $details, string $url): array
    {
        return ['title' => $title, 'detail' => implode(' · ', array_filter($details)) ?: null, 'url' => $url];
    }

    /** @param  array<string, array{string, ?string}>  $pages */
    private function pages(array $pages): Collection
    {
        return collect($pages)->map(fn (array $page, string $route) => $this->item(__($page[0]), [__($page[1])], route($route, absolute: false)));
    }

    private function posts(): Collection
    {
        return Post::published()->with('tags')->latest('published_at')->get()->map(fn (Post $post) => $this->item(
            $post->title,
            [$post->published_at->format('j M Y'), $post->tags->pluck('name')->implode(', ')],
            route('blog.show', $post, absolute: false),
        ));
    }

    private function projects(): Collection
    {
        return GithubRepo::visible()->orderByDesc('is_pinned')->orderByDesc('pushed_at')->get()->map(fn (GithubRepo $repo) => $this->item(
            $repo->displayName(),
            [$repo->language, Str::limit((string) $repo->description, 80)],
            route('projects', absolute: false)."#project-{$repo->id}",
        ));
    }

    private function games(): Collection
    {
        // The same three lists as the Games page.
        return SteamGame::visible()->pinned()->get()
            ->merge(SteamGame::visible()->recentlyPlayed()->get())
            ->merge(SteamGame::visible()->mostPlayed()->get())
            ->map(fn (SteamGame $game) => $this->item(
                $game->name,
                [__(':hours h played', ['hours' => SteamGame::hours($game->playtime_forever)])],
                route('games', absolute: false)."#game-{$game->id}",
            ));
    }

    private function anime(): Collection
    {
        return AnimeEntry::visible()->whereIn('status', array_keys(AnimeEntry::STATUSES))
            ->orderByDesc('is_pinned')->orderByDesc('score')->orderBy('title')
            ->get()
            ->map(fn (AnimeEntry $entry) => $this->item(
                $entry->title,
                [__(AnimeEntry::STATUSES[$entry->status]), $entry->score ? "★ {$entry->score}" : null],
                route('anime', ['status' => $entry->status], absolute: false)."#anime-{$entry->id}",
            ));
    }

    private function uses(): Collection
    {
        return UsesItem::orderBy('category')->orderBy('sort_order')->orderBy('name')->get()->map(fn (UsesItem $item) => $this->item(
            $item->name,
            [$item->category, Str::limit((string) $item->description, 80)],
            route('uses', absolute: false).'#uses-'.Str::slug($item->category),
        ));
    }
}
