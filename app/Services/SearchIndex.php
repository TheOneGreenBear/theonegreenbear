<?php

namespace App\Services;

use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\LogbookEntry;
use App\Models\Post;
use App\Models\SteamGame;
use App\Models\User;
use App\Models\UsesItem;
use App\Support\SitePages;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Everything quick search can find (the box itself is in resources/js/QuickSearch.js): the site's
 * pages, live posts and what the public lists show. A result leads to the item's own card on the
 * site. Drafts and hidden items are left out, and so are games that aren't on the Games page.
 */
class SearchIndex
{
    private const ACCOUNT_PAGES = [
        'dashboard' => ['Your file', 'Your clearance, favourites and comments'],
        'recommend' => ['Recommend', 'Something I should watch, play or listen to'],
        'profile.edit' => ['Account settings', 'Name, email, password and your data'],
    ];

    private const ADMIN_PAGES = [
        'admin.overview' => ['Overview', null],
        'admin.posts.create' => ['Write a post', null],
        'admin.posts.index' => ['Manage posts', null],
        'admin.gym' => ['Log a workout', null],
        'admin.garage' => ['Car logbook', 'Log work on the car, and when the MOT and insurance run out'],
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
        $isOwner = $user?->can('site-owner') ?? false;
        $groups = [
            $this->group(__('Pages'), $this->pages(SitePages::all() + ($user ? self::ACCOUNT_PAGES : []), $isOwner), start: true),
            $this->group(__('Admin'), $this->pages($isOwner ? self::ADMIN_PAGES : []), start: true),
            $this->group(__('Posts'), $this->posts()),
            $this->group(__('Projects'), $this->projects()),
            $this->group(__('Games'), $this->games()),
            $this->group(__('Anime'), $this->anime()),
            $this->group(__('Uses'), $this->uses()),
            $this->group(__('Car logbook'), $this->logbook()),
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
    private function pages(array $pages, bool $forOwner = false): Collection
    {
        // The owner has to ask for their own file: without that, they end up in the admin area.
        $extra = fn (string $route) => $forOwner && $route === 'dashboard' ? ['own' => 1] : [];

        return collect($pages)->map(fn (array $page, string $route) => $this->item(__($page[0]), [__($page[1])], route($route, $extra($route), absolute: false)));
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

    private function logbook(): Collection
    {
        return LogbookEntry::newestFirst()->get()->map(fn (LogbookEntry $entry) => $this->item(
            $entry->title,
            [$entry->done_on->format('j M Y'), $entry->kindLabel()],
            route('garage', absolute: false)."#log-{$entry->id}",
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
