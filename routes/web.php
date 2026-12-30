<?php

use App\Actions\Sync\SiteSync;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin\IntegrationsController;
use App\Http\Controllers\AnimeController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataExportController;
use App\Http\Controllers\DebriefController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\FavouriteController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\GamesController;
use App\Http\Controllers\GarageController;
use App\Http\Controllers\GymController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ProjectsController;
use App\Http\Controllers\SearchIndexController;
use App\Http\Controllers\SecurityTxtController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SpotifyController;
use App\Http\Controllers\StationController;
use App\Http\Controllers\UsesController;
use App\Services\Clearance;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

/*
| Public pages. Read-only ones are cached for logged-out visitors (page-cache); pages with
| forms or Livewire components (a blog post's comments, contact, guestbook) are always built
| fresh, as their security tokens are per visitor.
*/
Route::middleware('page-cache')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('about', AboutController::class)->name('about');
    Route::get('projects', ProjectsController::class)->name('projects');
    Route::get('games', GamesController::class)->name('games');
    Route::get('anime', AnimeController::class)->name('anime');
    Route::get('spotify', [SpotifyController::class, 'show'])->name('spotify');
    Route::get('garage', GarageController::class)->name('garage');
    Route::get('uses', UsesController::class)->name('uses');
    Route::get('station', StationController::class)->name('station');
    Route::get('privacy', PrivacyController::class)->name('privacy');
    Route::get('debrief/{year?}', DebriefController::class)->where('year', '20\d{2}')->name('debrief');

    Route::get('feed', FeedController::class)->name('feed');
    Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
    Route::get('search.json', SearchIndexController::class)->name('search');
});

// Lists split into numbered pages (?page=2), each stored on its own.
Route::middleware('page-cache:paginated')->group(function () {
    Route::get('gym', GymController::class)->name('gym');
    Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('blog/tag/{tag}', [BlogController::class, 'tag'])->name('blog.tag');
});

Route::redirect('now', '/about#now')->name('now');
Route::get('blog/{post}', [BlogController::class, 'show'])->name('blog.show');

Volt::route('contact', 'pages.contact')->name('contact');
Volt::route('guestbook', 'pages.guestbook')->name('guestbook');

// Standard addresses: where to report a security problem, and where password managers send people
// to change their password or add a passkey.
Route::get('.well-known/security.txt', SecurityTxtController::class)->name('security.txt');
Route::redirect('.well-known/change-password', '/settings/password');
Route::get('.well-known/passkey-endpoints', fn () => response()->json(array_fill_keys(['enroll', 'manage'], route('passkeys.edit'))));

/*
| Logged-in visitors
*/
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Volt::route('recommend', 'pages.recommend')->name('recommend');

    Route::post('favourites/{type}/{id}', FavouriteController::class)
        ->whereIn('type', ['post', 'project', 'game', 'anime'])
        ->whereNumber('id')
        ->middleware('throttle:community')
        ->name('favourites.toggle');

    Route::post('discoveries/{name}', [DiscoveryController::class, 'store'])
        ->whereIn('name', Clearance::DISCOVERIES)
        ->middleware('throttle:20,1,discoveries')
        ->name('discoveries.store');
    Route::delete('discoveries', [DiscoveryController::class, 'destroy'])->name('discoveries.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');
    Volt::route('settings/data', 'settings.data')->name('data.edit');
    Route::get('settings/data/download', DataExportController::class)->middleware('throttle:6,1')->name('data.export');

    Volt::route('settings/devices', 'settings.devices')->name('devices.edit');
    Volt::route('settings/passkeys', 'settings.passkeys')->middleware('password.confirm')->name('passkeys.edit');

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

/*
| Owner-only
*/
Route::middleware(['auth', 'verified', 'can:site-owner'])->prefix('spotify')->name('spotify.')->group(function () {
    Route::get('connect', [SpotifyController::class, 'connect'])->name('connect');
    Route::get('callback', [SpotifyController::class, 'callback'])->name('callback');
    Route::post('disconnect', [SpotifyController::class, 'disconnect'])->name('disconnect');
});

Route::middleware(['auth', 'verified', 'can:site-owner'])->prefix('admin')->name('admin.')->group(function () {
    Volt::route('/', 'admin.overview')->name('overview');

    Volt::route('posts', 'admin.posts.index')->name('posts.index');
    Volt::route('posts/create', 'admin.posts.edit')->name('posts.create');
    Volt::route('posts/{post}/edit', 'admin.posts.edit')->name('posts.edit');

    Volt::route('moderation', 'admin.moderation')->name('moderation');
    Volt::route('recommendations', 'admin.recommendations')->name('recommendations');
    Volt::route('messages', 'admin.messages')->name('messages');
    Volt::route('users', 'admin.users')->name('users');

    Volt::route('curation', 'admin.curation')->name('curation');
    Volt::route('gym', 'admin.gym')->name('gym');
    Volt::route('garage', 'admin.garage')->name('garage');
    Volt::route('uses', 'admin.uses')->name('uses');
    Volt::route('settings', 'admin.settings')->name('settings');

    Route::get('integrations', [IntegrationsController::class, 'show'])->name('integrations');
    Route::post('integrations/sync/{provider}', [IntegrationsController::class, 'sync'])
        ->whereIn('provider', SiteSync::providers())
        ->name('integrations.sync');
});
