<?php

use App\Actions\Sync\SiteSync;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\AnimeController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FavouriteController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\GamesController;
use App\Http\Controllers\GymController;
use App\Http\Controllers\ProjectsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SpotifyController;
use App\Http\Controllers\UsesController;
use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\ProviderSnapshot;
use App\Models\SteamGame;
use App\Services\Spotify\Listening;
use App\Services\Spotify\SpotifyClient;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return view('welcome', [
        'lastPlayed' => SteamGame::whereNotNull('last_played_at')->latest('last_played_at')->first(),
        'nowWatching' => AnimeEntry::where('status', 'watching')->latest('list_updated_at')->first(),
        'listening' => Listening::current(ProviderSnapshot::for(SpotifyClient::PROVIDER)),
        'latestProject' => GithubRepo::latest('pushed_at')->first(),
    ]);
})->name('home');

Route::get('about', AboutController::class)->name('about');
Route::redirect('now', '/about#now')->name('now');
Route::get('projects', ProjectsController::class)->name('projects');
Route::get('games', GamesController::class)->name('games');
Route::get('anime', AnimeController::class)->name('anime');
Route::get('spotify', [SpotifyController::class, 'show'])->name('spotify');
Route::get('gym', GymController::class)->name('gym');
Route::get('uses', UsesController::class)->name('uses');

Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('blog/tag/{tag}', [BlogController::class, 'tag'])->name('blog.tag');
Route::get('blog/{post}', [BlogController::class, 'show'])->name('blog.show');
Route::get('feed', FeedController::class)->name('feed');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

Volt::route('guestbook', 'pages.guestbook')->name('guestbook');

Route::middleware(['auth', 'can:site-owner'])->prefix('spotify')->name('spotify.')->group(function () {
    Route::get('connect', [SpotifyController::class, 'connect'])->name('connect');
    Route::get('callback', [SpotifyController::class, 'callback'])->name('callback');
    Route::post('disconnect', [SpotifyController::class, 'disconnect'])->name('disconnect');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'show'])->name('dashboard');

    Route::post('dashboard/sync/{provider}', [DashboardController::class, 'sync'])
        ->middleware('can:site-owner')
        ->whereIn('provider', SiteSync::providers())
        ->name('dashboard.sync');

    Volt::route('recommend', 'pages.recommend')->name('recommend');

    Route::post('favourites/{type}/{id}', FavouriteController::class)
        ->whereIn('type', ['post', 'project', 'game', 'anime'])
        ->whereNumber('id')
        ->middleware('throttle:community')
        ->name('favourites.toggle');
});

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');

    Volt::route('settings/two-factor', 'settings.two-factor')
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');
});
