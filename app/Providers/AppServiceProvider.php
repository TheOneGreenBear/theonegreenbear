<?php

namespace App\Providers;

use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\Post;
use App\Models\SteamGame;
use App\Models\User;
use App\Services\GitHub\GitHubClient;
use App\Services\MyAnimeList\MyAnimeListClient;
use App\Services\Spotify\SpotifyClient;
use App\Services\Steam\SteamClient;
use App\Support\PageCache;
use App\Support\VisitorNetwork;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Resolved per use so config changes (e.g. in tests) are picked up.
        $this->app->bind(SteamClient::class, fn () => SteamClient::fromConfig());
        $this->app->bind(MyAnimeListClient::class, fn () => MyAnimeListClient::fromConfig());
        $this->app->bind(SpotifyClient::class, fn () => SpotifyClient::fromConfig());
        $this->app->bind(GitHubClient::class, fn () => GitHubClient::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Live passwords must be 10+ characters and not in a known breach (checked against
        // Have I Been Pwned by k-anonymity: only 5 characters of the hash ever leave the server).
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->uncompromised()
            : Password::min(8));

        // The site owner (SITE_OWNER_EMAIL) can use owner-only actions such as connecting Spotify.
        // The address must be verified: anyone can type it into the sign-up form, but only the
        // owner can open the email sent to it.
        Gate::define('site-owner', function (User $user): bool {
            $owner = config('site.owner_email');

            return filled($owner) && strcasecmp($user->email, $owner) === 0 && $user->hasVerifiedEmail();
        });

        // Short names in the database for things visitors can favourite, react to or comment on,
        // so renaming a class never orphans those rows.
        Relation::morphMap([
            'post' => Post::class,
            'project' => GithubRepo::class,
            'game' => SteamGame::class,
            'anime' => AnimeEntry::class,
        ]);

        // Emails show values such as a visitor's name as they are, never as links or images.
        Markdown::withSecuredEncoding();

        // Any saved or deleted content clears the cached public pages (see PageCache).
        Event::listen(['eloquent.saved: *', 'eloquent.deleted: *'], fn (string $event, array $models) => PageCache::flushFor($models[0]));

        RateLimiter::for('community', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: VisitorNetwork::key($request)));
    }
}
